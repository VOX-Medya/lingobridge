<?php
/**
 * Creates or updates the translation of one post.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Content\Adapters\AcfAdapter;
use Lingobridge\Content\Adapters\AioseoAdapter;
use Lingobridge\Content\Adapters\Cf7Adapter;
use Lingobridge\Content\Adapters\CustomFieldsAdapter;
use Lingobridge\Content\Adapters\ElementorAdapter;
use Lingobridge\Content\Adapters\RankMathAdapter;
use Lingobridge\Content\Adapters\WooAdapter;
use Lingobridge\Content\Adapters\YoastAdapter;
use Lingobridge\Content\BlockAttributes;
use Lingobridge\Content\Context;
use Lingobridge\Content\Links;
use Lingobridge\Content\Media;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Text\SlugMaker;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Translates a post with all its builder, SEO and custom field data and links it in WPML.
 * All segments must translate successfully before anything is written.
 */
final class PostWriter {

	/** Version of the fingerprint formula; translations without it were hashed by an older version. */
	const HASH_VERSION = '2';

	/** Meta key WPML sets on a duplicate of the original. */
	const DUPLICATE_META = '_icl_lang_duplicate_of';


	/**
	 * Pipeline.
	 *
	 * @var Pipeline
	 */
	private $pipeline;

	/**
	 * Term writer for terms that were not translated yet.
	 *
	 * @var TermWriter
	 */
	private $terms;

	/**
	 * Constructor.
	 *
	 * @param Pipeline $pipeline Pipeline.
	 */
	public function __construct( Pipeline $pipeline ) {
		$this->pipeline = $pipeline;
		$this->terms    = new TermWriter( $pipeline );
	}

	/**
	 * Registered adapters.
	 *
	 * @return PostAdapter[]
	 */
	public static function adapters(): array {
		$adapters = array(
			new ElementorAdapter(),
			new AcfAdapter(),
			new YoastAdapter(),
			new RankMathAdapter(),
			new AioseoAdapter(),
			new WooAdapter(),
			new Cf7Adapter(),
		);
		/**
		 * Filters the post adapters. Add your own PostAdapter implementations here.
		 *
		 * @param PostAdapter[] $adapters Adapters.
		 */
		$adapters = (array) apply_filters( 'lingobridge_post_adapters', $adapters );
		// Generic custom fields always run last so they skip keys other adapters own.
		$adapters[] = new CustomFieldsAdapter();
		return array_values( array_filter( $adapters, static fn( $a ): bool => $a instanceof PostAdapter ) );
	}

	/**
	 * Translate a post.
	 *
	 * @param int     $source_id Source post id.
	 * @param Context $ctx       Context.
	 * @param Request $request   Provider request.
	 * @return WriteResult
	 * @throws UnitFailed When translation is incomplete.
	 * @throws \Lingobridge\Providers\ProviderError On provider failure.
	 */
	public function translate( int $source_id, Context $ctx, Request $request ): WriteResult {
		$was           = Wpml::$writing;
		Wpml::$writing = true;
		try {
			return $this->write( $source_id, $ctx, $request );
		} finally {
			Wpml::$writing = $was;
		}
	}

	/**
	 * Translate one post and save the translation.
	 *
	 * @param int     $source_id Source post id.
	 * @param Context $ctx       Context.
	 * @param Request $request   Request.
	 * @return WriteResult
	 * @throws UnitFailed When the item cannot be translated.
	 * @throws \Lingobridge\Providers\ProviderError On provider failure.
	 */
	private function write( int $source_id, Context $ctx, Request $request ): WriteResult {
		$source = get_post( $source_id );
		if ( ! $source instanceof \WP_Post ) {
			throw new UnitFailed( __( 'The source item no longer exists.', 'lingobridge' ) );
		}

		if ( Wpml::post_language( $source->ID ) !== $ctx->source || Wpml::original_post( $source->ID ) !== $source->ID ) {
			throw new UnitFailed( __( 'This item is itself a translation. Translate its original instead.', 'lingobridge' ) );
		}

		$existing = Wpml::translation_id( $source->ID, $source->post_type, $ctx->target );
		$decision = $this->existing_decision( $source, $existing, (string) $ctx->option( 'existing', 'skip' ), $ctx );
		if ( null !== $decision ) {
			return $decision;
		}

		if ( $existing && ! current_user_can( 'edit_post', $existing ) ) {
			throw new UnitFailed( __( 'You are not allowed to edit this item.', 'lingobridge' ) );
		}

		// Collect segments.
		$adapters = array_values( array_filter( self::adapters(), static fn( PostAdapter $a ): bool => $a->applies( $source ) ) );
		$owned    = array();
		foreach ( $adapters as $adapter ) {
			$owned = array_merge( $owned, $adapter->owned_meta_keys( $source ) );
		}
		$ctx->options['owned_meta'] = $owned;

		$segments = array();
		if ( '' !== trim( $source->post_title ) ) {
			$segments[] = new Segment( 'core:title', $source->post_title, Segment::FORMAT_PLAIN, 'page title (also used as the URL slug)', 0 );
		}
		if ( '' !== trim( $source->post_excerpt ) ) {
			$segments[] = new Segment( 'core:excerpt', $source->post_excerpt, HtmlField::guess_format( $source->post_excerpt ), 'excerpt' );
		}
		// Contact Form 7 keeps a search copy of the form in the content and rebuilds it itself.
		if ( '' !== trim( $source->post_content ) && 'wpcf7_contact_form' !== $source->post_type ) {
			foreach ( BlockAttributes::segments( $source->post_content ) as $s ) {
				$segments[] = $s;
			}
			foreach ( HtmlField::segments( 'core:content', $source->post_content, 'page content' ) as $s ) {
				$segments[] = $s;
			}
		}
		$labels = array(
			'core'  => __( 'Content', 'lingobridge' ),
			'block' => __( 'Block settings', 'lingobridge' ),
		);
		foreach ( $adapters as $adapter ) {
			$labels[ $adapter->key() ] = $adapter->label();
			foreach ( $adapter->extract( $source, $ctx ) as $s ) {
				$segments[] = $s;
			}
		}

		/**
		 * Filters the segments of a post before translation.
		 *
		 * @param Segment[] $segments Segments.
		 * @param \WP_Post  $source   Source post.
		 * @param Context   $ctx      Context.
		 */
		$segments = (array) apply_filters( 'lingobridge_post_segments', $segments, $source, $ctx );

		$result = $this->pipeline->translate( $segments, $request );
		if ( ! $result->ok() ) {
			throw new UnitFailed( $result->error_summary( $labels ) );
		}
		$t = $result->translations;

		// Core fields.
		$title   = $t['core:title'] ?? $source->post_title;
		$content = $source->post_content;
		$joined  = HtmlField::join( 'core:content', $t, $source->post_content );
		if ( null !== $joined ) {
			$content = $joined;
		}
		$content = Media::map_content( BlockAttributes::apply( $content, $t ), $ctx );
		$excerpt = $t['core:excerpt'] ?? $source->post_excerpt;

		$slug_mode = (string) $ctx->option( 'slug_mode', SlugMaker::MODE_TRANSLATE );
		$postarr   = array(
			'post_type'      => $source->post_type,
			'post_title'     => $title,
			'post_content'   => $content,
			'post_excerpt'   => $excerpt,
			'post_name'      => $this->slug( $source, $existing, $title, $slug_mode, $ctx ),
			'post_author'    => (int) $source->post_author,
			'post_parent'    => $source->post_parent ? $ctx->map_post( (int) $source->post_parent ) : 0,
			'menu_order'     => (int) $source->menu_order,
			'comment_status' => $source->comment_status,
			'ping_status'    => $source->ping_status,
			'post_password'  => $source->post_password,
			'post_mime_type' => $source->post_mime_type,
		);
		if ( $source->post_parent && ! $postarr['post_parent'] ) {
			$ctx->notes[] = __( 'The parent page has no translation yet, so this translation was created without a parent.', 'lingobridge' );
		}
		if ( 'post' === $source->post_type || 'publish' === $source->post_status ) {
			$postarr['post_date']     = $source->post_date;
			$postarr['post_date_gmt'] = $source->post_date_gmt;
		}

		$final_status = $this->final_status( $source, $existing, (string) $ctx->option( 'post_status', 'draft' ) );
		if ( ! self::may_publish( $source->post_type, $final_status, $existing ) ) {
			$final_status = 'draft';
			$ctx->notes[] = __( 'Saved as a draft because your account may not publish this content type.', 'lingobridge' );
		}

		if ( $existing ) {
			$postarr['ID'] = $existing;
			// WordPress refuses to save a post whose builder template is not registered right now; the template is restored below.
			$postarr['page_template'] = 'default';
		} else {
			$postarr['post_status'] = 'draft';
		}
		// Save while WPML is switched to the target language, so it assigns the language and
		// checks slug uniqueness within that language from the start.
		$target_id = Wpml::in_language(
			$ctx->target,
			static function () use ( $postarr ) {
				return isset( $postarr['ID'] ) ? wp_update_post( wp_slash( $postarr ), true ) : wp_insert_post( wp_slash( $postarr ), true );
			}
		);
		if ( is_wp_error( $target_id ) ) {
			throw new UnitFailed( $target_id->get_error_message() );
		}
		$target_id = (int) $target_id;
		Wpml::keep_as_written( $target_id );

		// Link in WPML right away so later hooks see the correct language.
		$element = Wpml::post_element_type( $source->post_type );
		Wpml::set_language( $target_id, $element, Wpml::trid( $source->ID, $element ), $ctx->target, $ctx->source );

		// Featured image.
		$thumb = (int) get_post_thumbnail_id( $source->ID );
		if ( $thumb ) {
			set_post_thumbnail( $target_id, $ctx->map_attachment( $thumb ) );
		}

		$this->assign_terms( $source, $target_id, $ctx, $request );

		MetaCopier::copy( $source->ID, $target_id, $owned );
		foreach ( $adapters as $adapter ) {
			$adapter->apply( $source, $target_id, $t, $ctx );
		}
		Links::map_post_meta( $target_id, $ctx );
		if ( $ctx->open_links ) {
			update_post_meta( $target_id, Links::META, '0' );
		} else {
			delete_post_meta( $target_id, Links::META );
		}

		// Second save after all meta is in place, so SEO plugins and caches index the final data.
		Wpml::in_language(
			$ctx->target,
			static function () use ( $target_id, $final_status, $source ) {
				self::set_post_status( $target_id, $final_status, (string) get_post_meta( $source->ID, '_wp_page_template', true ) );
			}
		);

		if ( ! function_exists( 'get_field_objects' ) && self::acf_names( $source->ID ) ) {
			$ctx->notes[] = __( 'This item has ACF fields, but ACF is not active, so their texts were copied without translation.', 'lingobridge' );
		}

		self::store_hashes( $source->ID, $target_id );
		update_post_meta( $target_id, '_lingobridge_translated_at', time() );
		// A WPML duplicate is copied from the original again whenever the original is saved; now it is a translation of its own.
		delete_post_meta( $target_id, self::DUPLICATE_META );
		Wpml::keep_as_written( $target_id );
		clean_post_cache( $target_id );

		/**
		 * Fires after a post translation was written.
		 *
		 * @param int     $target_id Translated post id.
		 * @param int     $source_id Source post id.
		 * @param Context $ctx       Context.
		 */
		do_action( 'lingobridge_post_translated', $target_id, $source->ID, $ctx );

		return new WriteResult( WriteResult::DONE, $target_id, implode( ' ', array_unique( $ctx->notes ) ) );
	}

	/**
	 * Change the status of a post and keep its page template. wp_update_post() checks the template
	 * against the theme of the current request and replaces builder templates it does not know with the default.
	 *
	 * @param int         $post_id  Post id.
	 * @param string      $status   New status.
	 * @param string|null $template Template to keep; null reads it from the post.
	 */
	public static function set_post_status( int $post_id, string $status, ?string $template = null ): void {
		$template = $template ?? (string) get_post_meta( $post_id, '_wp_page_template', true );
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $status,
			)
		);
		if ( '' !== $template ) {
			update_post_meta( $post_id, '_wp_page_template', $template );
		}
	}

	/**
	 * Whether the current user may give a translation this status.
	 *
	 * @param string $post_type Post type.
	 * @param string $status    Status.
	 * @param int    $existing  Existing translation id or 0.
	 * @return bool
	 */
	private static function may_publish( string $post_type, string $status, int $existing ): bool {
		if ( ! in_array( $status, array( 'publish', 'private', 'future' ), true ) ) {
			return true;
		}
		if ( $existing && get_post_status( $existing ) === $status ) {
			return true; // It stays as it is.
		}
		$type = get_post_type_object( $post_type );
		return $type && current_user_can( $type->cap->publish_posts );
	}

	/**
	 * Names of the values saved by ACF ("_name" holds the field key next to "name").
	 *
	 * @param int $post_id Post id.
	 * @return string[]
	 */
	private static function acf_names( int $post_id ): array {
		$out = array();
		foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
			$key = (string) $key;
			if ( '_' === substr( $key, 0, 1 ) && 0 === strpos( (string) ( $values[0] ?? '' ), 'field_' ) ) {
				$out[] = substr( $key, 1 );
			}
		}
		return $out;
	}

	/**
	 * Decide what to do when a translation already exists.
	 *
	 * @param \WP_Post $source   Source.
	 * @param int      $existing Existing translation id or 0.
	 * @param string   $mode     skip | outdated | overwrite.
	 * @return WriteResult|null Null to continue translating.
	 */
	private function existing_decision( \WP_Post $source, int $existing, string $mode, Context $ctx ): ?WriteResult {
		if ( ! $existing ) {
			return null;
		}
		if ( 'overwrite' === $mode ) {
			return null;
		}
		// A WPML duplicate only holds the original text again, so there is no work to keep.
		if ( '' !== (string) get_post_meta( $existing, self::DUPLICATE_META, true ) ) {
			return null;
		}
		if ( 'outdated' === $mode ) {
			$stored = (string) get_post_meta( $existing, '_lingobridge_source_hash', true );
			if ( '' === $stored ) {
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'A translation made outside this plugin already exists.', 'lingobridge' ) );
			}
			// WPML may have put the original text back (see Wpml::keep_as_written()): that is no hand edit.
			if ( self::holds_original_text( $source->ID, $existing ) ) {
				return null;
			}
			// Translations written before the hash version marker used a formula without shop and form fields.
			$legacy   = self::HASH_VERSION !== (string) get_post_meta( $existing, '_lingobridge_hash_version', true );
			$written  = (string) get_post_meta( $existing, '_lingobridge_target_hash', true );
			$may_edit = current_user_can( 'edit_post', $existing );
			if ( self::target_hash( $existing ) !== $written && ! ( $legacy && self::target_hash( $existing, false ) === $written ) ) {
				// Swapping image ids for the copies of the language changes no text, so it is done for hand-edited translations too.
				if ( $may_edit && self::remap_media( $source, $existing, $ctx ) ) {
					return new WriteResult( WriteResult::SKIPPED, $existing, __( 'The translation was edited by hand, so its texts were kept. Its images now point at the images of its language.', 'lingobridge' ) );
				}
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'The translation was edited by hand, so it was kept.', 'lingobridge' ) );
			}
			// The old formula left out shop and form fields, so it can only prove an item without them is current.
			$current = self::source_hash( $source->ID ) === $stored
				|| ( $legacy && self::source_hash( $source->ID, false ) === $stored && self::source_hash( $source->ID, false ) === self::source_hash( $source->ID ) );
			if ( $current ) {
				if ( $may_edit && self::remap_media( $source, $existing, $ctx ) ) {
					self::store_hashes( $source->ID, $existing );
					return new WriteResult( WriteResult::SKIPPED, $existing, __( 'The translation is up to date. Its images now point at the images of its language.', 'lingobridge' ) );
				}
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'The translation is up to date.', 'lingobridge' ) );
			}
			return null;
		}
		return new WriteResult( WriteResult::SKIPPED, $existing, __( 'A translation already exists.', 'lingobridge' ) );
	}

	/**
	 * Status the translation ends up with.
	 *
	 * @param \WP_Post $source   Source.
	 * @param int      $existing Existing translation id.
	 * @param string   $setting  draft | publish | source.
	 * @return string
	 */
	private function final_status( \WP_Post $source, int $existing, string $setting ): string {
		if ( 'publish' === $setting ) {
			return 'private' === $source->post_status ? 'private' : 'publish';
		}
		if ( 'source' === $setting ) {
			return in_array( $source->post_status, array( 'publish', 'private', 'draft', 'pending' ), true ) ? $source->post_status : 'draft';
		}
		if ( $existing ) {
			$current = get_post_status( $existing );
			return $current ? $current : 'draft';
		}
		return 'draft';
	}

	/**
	 * Assign translated taxonomy terms.
	 *
	 * @param \WP_Post $source    Source.
	 * @param int      $target_id Target.
	 * @param Context  $ctx       Context.
	 * @param Request  $request   Request.
	 */
	private function assign_terms( \WP_Post $source, int $target_id, Context $ctx, Request $request ): void {
		$translated = Wpml::translatable_taxonomies();
		foreach ( get_object_taxonomies( $source->post_type ) as $taxonomy ) {
			if ( in_array( $taxonomy, array( 'post_translations', 'translation_priority' ), true ) ) {
				continue;
			}
			$terms = wp_get_object_terms( $source->ID, $taxonomy, array( 'fields' => 'all' ) );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			$ids = array();
			foreach ( $terms as $term ) {
				if ( ! in_array( $taxonomy, $translated, true ) ) {
					$ids[] = (int) $term->term_id;
					continue;
				}
				$mapped = $ctx->map_term( (int) $term->term_id, $taxonomy );
				if ( ! $mapped && ! TermWriter::can_edit( $taxonomy ) ) {
					/* translators: %s: category or tag name */
					$ctx->notes[] = sprintf( __( '"%s" has no translation and your account may not create it, so it was left out.', 'lingobridge' ), $term->name );
					continue;
				}
				if ( ! $mapped ) {
					$res    = $this->terms->translate( (int) $term->term_id, $taxonomy, new Context( $ctx->source, $ctx->target, array_merge( $ctx->options, array( 'existing' => 'skip' ) ) ), $request );
					$mapped = $res->target_id;
				}
				if ( $mapped ) {
					$ids[] = $mapped;
				}
			}
			wp_set_object_terms( $target_id, $ids, $taxonomy );
		}
	}

	/**
	 * Store the fingerprints of a source and its translation, with the version of the formula.
	 *
	 * @param int $source_id Source post.
	 * @param int $target_id Translation.
	 */
	public static function store_hashes( int $source_id, int $target_id ): void {
		update_post_meta( $target_id, '_lingobridge_source_hash', self::source_hash( $source_id ) );
		update_post_meta( $target_id, '_lingobridge_target_hash', self::target_hash( $target_id ) );
		update_post_meta( $target_id, '_lingobridge_hash_version', self::HASH_VERSION );
	}

	/**
	 * Slug of a translation. An existing translation keeps its slug: WordPress keeps no redirect for
	 * changed page slugs, so a new one would break links and search results. Only a slug that was
	 * never translated (the original's, as in a WPML duplicate) is replaced.
	 *
	 * @param \WP_Post $source    Source post.
	 * @param int      $existing  Existing translation, 0 for none.
	 * @param string   $title     Translated title.
	 * @param string   $mode      Slug mode.
	 * @param Context  $ctx       Context.
	 * @return string
	 */
	private function slug( \WP_Post $source, int $existing, string $title, string $mode, Context $ctx ): string {
		if ( $existing ) {
			$current = (string) get_post_field( 'post_name', $existing );
			// A published address is never changed: the same slug in two languages may be on purpose.
			// Only a translation nobody can visit yet, whose slug is still the original's, gets a new one.
			$visible = in_array( get_post_status( $existing ), array( 'publish', 'private', 'future' ), true );
			if ( '' !== $current && ( $visible || ! SlugMaker::is_copy_of( $current, $source->post_name ) ) ) {
				return $current;
			}
		}
		if ( SlugMaker::MODE_ENGLISH === $mode ) {
			return $this->english_slug( $source, $title, $ctx );
		}
		return SlugMaker::make( $title, $source->post_name, $mode );
	}

	/**
	 * English slug: the slug of the English translation when there is one, else the title translated to English.
	 *
	 * @param \WP_Post $source Source post.
	 * @param string   $title  Title translated to the target language.
	 * @param Context  $ctx    Context.
	 * @return string
	 */
	private function english_slug( \WP_Post $source, string $title, Context $ctx ): string {
		$english = SlugMaker::english_language( $ctx->source, $ctx->target );
		if ( '' === $english ) {
			return SlugMaker::make( $title, $source->post_name, SlugMaker::MODE_TRANSLITERATE );
		}
		if ( $english === $ctx->target ) {
			return SlugMaker::make( $title, $source->post_name, SlugMaker::MODE_TRANSLATE );
		}
		if ( $english === $ctx->source ) {
			return SlugMaker::make( $source->post_title, $source->post_name, SlugMaker::MODE_TRANSLATE );
		}
		$translation = Wpml::translation_id( $source->ID, $source->post_type, $english );
		if ( $translation ) {
			$slug = (string) get_post_field( 'post_name', $translation );
			// An English page that still has the original's slug has no English slug to borrow.
			if ( '' !== $slug && ! SlugMaker::is_copy_of( $slug, $source->post_name ) ) {
				return $slug;
			}
		}
		try {
			$english_title = $this->pipeline->translate_one( $source->post_title, $ctx->source, $english );
		} catch ( \Lingobridge\Providers\ProviderError $e ) {
			$english_title = '';
		}
		if ( '' === trim( $english_title ) || $english_title === $source->post_title ) {
			return SlugMaker::make( $title, $source->post_name, SlugMaker::MODE_TRANSLITERATE );
		}
		return SlugMaker::make( $english_title, $source->post_name, SlugMaker::MODE_TRANSLITERATE );
	}

	/**
	 * Point an up-to-date translation at the images of its language: translations written before
	 * the images had copies (or before alpha.5) still show the original images and their texts.
	 * Written straight to the database, without new service calls and without the save hooks
	 * that would let WPML rebuild the translation from the original.
	 *
	 * @param \WP_Post $source    Source post.
	 * @param int      $target_id Translation.
	 * @param Context  $ctx       Context.
	 * @return bool Whether anything changed.
	 */
	private static function remap_media( \WP_Post $source, int $target_id, Context $ctx ): bool {
		global $wpdb;
		$changed = false;
		$target  = get_post( $target_id );
		if ( ! $target instanceof \WP_Post ) {
			return false;
		}
		$content = Media::map_content( $target->post_content, $ctx );
		if ( $content !== $target->post_content ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $target_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Deliberately without save hooks; the cache is cleared below.
			$changed = true;
		}
		$data = json_decode( (string) get_post_meta( $target_id, '_elementor_data', true ), true );
		if ( is_array( $data ) ) {
			$mapped = Media::map_elementor( $data, $ctx );
			if ( $mapped !== $data ) {
				update_post_meta( $target_id, '_elementor_data', wp_slash( (string) wp_json_encode( $mapped ) ) );
				delete_post_meta( $target_id, '_elementor_element_cache' );
				delete_post_meta( $target_id, '_elementor_css' );
				$changed = true;
			}
		}
		$thumb = (int) get_post_thumbnail_id( $source->ID );
		if ( $thumb && (int) get_post_thumbnail_id( $target_id ) === $thumb && $ctx->map_attachment( $thumb ) !== $thumb ) {
			update_post_meta( $target_id, '_thumbnail_id', $ctx->map_attachment( $thumb ) );
			$changed = true;
		}
		$gallery = (string) get_post_meta( $target_id, '_product_image_gallery', true );
		if ( '' !== $gallery ) {
			$mapped = implode( ',', array_map( array( $ctx, 'map_attachment' ), array_filter( array_map( 'intval', explode( ',', $gallery ) ) ) ) );
			if ( $mapped !== $gallery ) {
				update_post_meta( $target_id, '_product_image_gallery', $mapped );
				$changed = true;
			}
		}
		if ( $changed ) {
			clean_post_cache( $target_id );
		}
		return $changed;
	}

	/**
	 * Fingerprint of the source content, used to detect outdated translations.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $all     Include shop and form fields (false: the formula before alpha.5).
	 * @return string
	 */
	public static function source_hash( int $post_id, bool $all = true ): string {
		return md5( implode( "\x1f", self::texts( $post_id, $all ) ) );
	}

	/**
	 * Whether the builder texts of a translation are the texts of the original again.
	 *
	 * @param int $source_id Original post id.
	 * @param int $target_id Translated post id.
	 * @return bool
	 */
	public static function holds_original_text( int $source_id, int $target_id ): bool {
		$texts  = static function ( int $post_id ): array {
			$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
			if ( ! is_array( $data ) ) {
				return array();
			}
			$out = array();
			foreach ( ElementorAdapter::collect( $data ) as $field ) {
				$text = trim( (string) preg_replace( '#https?://\S+#i', '', wp_strip_all_tags( (string) $field['text'] ) ) );
				if ( '' !== $text ) {
					$out[] = $text;
				}
			}
			return $out;
		};
		$source = $texts( $source_id );
		return count( $source ) >= 3 && $source === $texts( $target_id );
	}

	/**
	 * Fingerprint of the translation as written, used to detect manual edits.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $all     Include shop and form fields (false: the formula before alpha.5).
	 * @return string
	 */
	public static function target_hash( int $post_id, bool $all = true ): string {
		// WPML rewrites links inside a translation when it is published. That is not an edit by hand.
		$texts = preg_replace( '#https?:\\\\?/\\\\?/[^\s"\'<>]+#i', '', self::texts( $post_id, $all ) );
		return md5( implode( "\x1f", (array) $texts ) );
	}

	/**
	 * Everything in a post that gets translated, as stored.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $all     Include shop and form fields.
	 * @return string[]
	 */
	private static function texts( int $post_id, bool $all = true ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}
		$keys = array_merge(
			array( '_elementor_data', '_yoast_wpseo_focuskeywords', '_yoast_wpseo_keywordsynonyms', CustomFieldsAdapter::FOOTNOTES ),
			array_keys( YoastAdapter::fields() ),
			array_keys( RankMathAdapter::fields() ),
			array_keys( AioseoAdapter::meta_mirror() ),
			self::acf_names( $post_id )
		);
		foreach ( array_keys( (array) get_post_meta( $post_id ) ) as $key ) {
			if ( 2 === Wpml::custom_field_mode( (string) $key ) ) {
				$keys[] = (string) $key;
			}
		}
		$keys = array_unique( $keys );
		sort( $keys );

		$out = array( $post->post_title, $post->post_content, $post->post_excerpt );
		foreach ( $keys as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			$value = is_string( $value ) ? $value : (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			// Ids, numbers and switches may be synchronised by WPML; only texts count.
			if ( Segment::is_translatable( $value ) ) {
				$out[] = $key . '=' . $value;
			}
		}
		$out = array_merge( $out, AioseoAdapter::texts( $post_id ) );
		return $all ? array_merge( $out, WooAdapter::texts( $post_id ), Cf7Adapter::texts( $post_id ) ) : $out;
	}
}
