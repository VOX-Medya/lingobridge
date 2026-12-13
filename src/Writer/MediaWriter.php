<?php
/**
 * Writes translated image texts to WPML Media Translation.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\Media;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Translates the title, alternative text, caption and description of the images the translated
 * content uses. WPML keeps one attachment per language that shares the file; this writer asks WPML
 * for that copy and writes the texts to it, so translated pages can point at it.
 */
final class MediaWriter {

	/** Texts of an image, all hashed for a translation so a field added later doesn't look like a hand edit. */
	const FIELDS = array( 'title', 'alt', 'caption', 'description' );

	/** Version of the fingerprint formula. */
	const HASH_VERSION = '2';

	/**
	 * Fields of a WPML copy that held a text written by hand when the plugin first wrote to it.
	 */
	const KEPT_META = '_lingobridge_kept_fields';


	/**
	 * Translation pipeline.
	 *
	 * @var Pipeline
	 */
	private Pipeline $pipeline;

	/**
	 * Constructor.
	 *
	 * @param Pipeline $pipeline Pipeline.
	 */
	public function __construct( Pipeline $pipeline ) {
		$this->pipeline = $pipeline;
	}

	/**
	 * Whether WPML Media Translation is active.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return defined( 'WPML_MEDIA_VERSION' ) && class_exists( '\WPML_Media_Attachments_Duplication' ) && function_exists( '\WPML\Container\make' );
	}

	/**
	 * Attachments in the source language that the given posts use and that have text to translate.
	 *
	 * @param int[]  $post_ids Source posts.
	 * @param string $source   Source language.
	 * @return int[]
	 */
	public static function attachments( array $post_ids, string $source ): array {
		$ids = array();
		foreach ( $post_ids as $post_id ) {
			foreach ( Media::references( (int) $post_id ) as $id ) {
				$ids[ $id ] = true;
			}
		}
		$out = array();
		foreach ( array_keys( $ids ) as $id ) {
			if ( Wpml::post_language( $id ) === $source && Wpml::original_post( $id ) === $id && self::texts( $id ) ) {
				$out[] = $id;
			}
		}
		sort( $out );
		return $out;
	}

	/**
	 * Texts of an attachment worth translating. A title made from the file name is left out.
	 *
	 * @param int $id Attachment id.
	 * @return array<string,string>
	 */
	public static function texts( int $id ): array {
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}
		$texts = array(
			'title'       => (string) $post->post_title,
			'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption'     => (string) $post->post_excerpt,
			'description' => (string) $post->post_content,
		);
		if ( self::is_file_name( $texts['title'], (string) get_attached_file( $id ) ) ) {
			unset( $texts['title'] );
		}
		return array_filter( $texts, array( Segment::class, 'is_translatable' ) );
	}

	/**
	 * Whether a title is just the file name, as WordPress sets it on upload, or a camera name.
	 *
	 * @param string $title Title.
	 * @param string $file  File path.
	 * @return bool
	 */
	public static function is_file_name( string $title, string $file ): bool {
		$title = trim( $title );
		$name  = pathinfo( $file, PATHINFO_FILENAME );
		$names = array_filter( array_unique( array( sanitize_title( $name ), sanitize_title( (string) preg_replace( '/-(?:scaled|rotated|\d+x\d+)$/', '', $name ) ) ) ) );
		return '' === $title
			|| in_array( sanitize_title( $title ), $names, true )
			|| 1 === preg_match( '/^(?:img|dsc|dscn|dcim|pxl|image|photo|screenshot|whatsapp image)[\s_-]*[\d\s_.-]*$/i', $title )
			|| 1 === preg_match( '/\.(?:jpe?g|png|gif|webp|avif|svg|heic)$/i', $title );
	}

	/**
	 * Characters of an attachment's texts.
	 *
	 * @param int $id Attachment id.
	 * @return int
	 */
	public static function chars( int $id ): int {
		return (int) array_sum( array_map( 'mb_strlen', self::texts( $id ) ) );
	}

	/**
	 * Translate one attachment into one language.
	 *
	 * @param int     $id      Source attachment.
	 * @param Context $ctx     Context.
	 * @param Request $request Request.
	 * @return WriteResult
	 * @throws UnitFailed When the attachment cannot be translated.
	 */
	public function translate( int $id, Context $ctx, Request $request ): WriteResult {
		if ( ! self::available() ) {
			throw new UnitFailed( __( 'WPML Media Translation is not active.', 'lingobridge' ) );
		}
		$source = get_post( $id );
		if ( ! $source instanceof \WP_Post || 'attachment' !== $source->post_type ) {
			throw new UnitFailed( __( 'The source item no longer exists.', 'lingobridge' ) );
		}
		if ( Wpml::post_language( $id ) !== $ctx->source || Wpml::original_post( $id ) !== $id ) {
			throw new UnitFailed( __( 'This item is itself a translation. Translate its original instead.', 'lingobridge' ) );
		}
		$texts = self::texts( $id );
		if ( ! $texts ) {
			return new WriteResult( WriteResult::SKIPPED, 0, __( 'This image has no text to translate.', 'lingobridge' ) );
		}

		$existing = Wpml::translation_id( $id, 'attachment', $ctx->target );
		$mode     = (string) $ctx->option( 'existing', 'skip' );
		if ( $existing && ! current_user_can( 'edit_post', $existing ) ) {
			throw new UnitFailed( __( 'You are not allowed to edit this item.', 'lingobridge' ) );
		}
		$all    = $texts;
		$before = $existing ? self::texts_of_copy( $existing, self::FIELDS ) : null;
		$kept   = array();
		if ( $existing && 'overwrite' !== $mode ) {
			$stored = (string) get_post_meta( $existing, '_lingobridge_source_hash', true );
			if ( '' === $stored ) {
				// A plain copy WPML made holds the source texts, or nothing where the source got a text
				// later. Only a field with a different text of its own was translated by hand: keep it.
				$kept  = self::hand_written( $texts, self::texts_of_copy( $existing, array_keys( $texts ) ) );
				$texts = array_diff_key( $texts, $kept );
				if ( ! $texts ) {
					return new WriteResult( WriteResult::SKIPPED, $existing, __( 'This image already has translated texts. They were kept.', 'lingobridge' ) );
				}
			} elseif ( 'skip' === $mode ) {
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'This image is already translated.', 'lingobridge' ) );
			} elseif ( self::hash( $texts ) === $stored ) {
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'This image is up to date.', 'lingobridge' ) );
			} elseif ( ! self::target_matches( $existing, array_keys( $texts ) ) ) {
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'The translated texts of this image were edited by hand. They were kept.', 'lingobridge' ) );
			} else {
				// Fields found written by hand on the WPML copy stay the owner's on later runs too.
				$kept  = array_intersect_key( $texts, array_flip( (array) get_post_meta( $existing, self::KEPT_META, true ) ) );
				$texts = array_diff_key( $texts, $kept );
				if ( ! $texts ) {
					return new WriteResult( WriteResult::SKIPPED, $existing, __( 'This image already has translated texts. They were kept.', 'lingobridge' ) );
				}
			}
		}

		$segments = array();
		$notes    = array(
			'title'       => 'image title',
			'alt'         => 'image alternative text for screen readers and search engines',
			'caption'     => 'image caption',
			'description' => 'image description',
		);
		foreach ( $texts as $field => $text ) {
			$format     = in_array( $field, array( 'title', 'alt' ), true ) ? Segment::FORMAT_PLAIN : HtmlField::guess_format( $text );
			$segments[] = new Segment( 'media:' . $field, $text, $format, $notes[ $field ] );
		}
		$result = $this->pipeline->translate( $segments, $request );
		if ( ! $result->ok() ) {
			throw new UnitFailed( $result->error_summary( array( 'media' => __( 'Image', 'lingobridge' ) ) ) );
		}

		// An existing copy is used as it is: WPML's duplication would copy the source texts into its empty fields.
		$copy = $existing && get_post( $existing ) ? $existing : self::copy( $id, (int) $source->post_parent, $ctx );
		if ( ! $copy ) {
			throw new UnitFailed( __( 'WPML could not create the copy of this image for the language.', 'lingobridge' ) );
		}
		if ( ! current_user_can( 'edit_post', $copy ) ) {
			throw new UnitFailed( __( 'You are not allowed to edit this item.', 'lingobridge' ) );
		}
		// Somebody may have edited the texts while the service was working: keep their edit.
		if ( null !== $before && 'overwrite' !== $mode && ( $copy !== $existing || self::texts_of_copy( $copy, self::FIELDS ) !== $before ) ) {
			return new WriteResult( WriteResult::SKIPPED, $copy, __( 'The translated texts of this image were edited by hand. They were kept.', 'lingobridge' ) );
		}

		$t       = $result->translations;
		$postarr = array( 'ID' => $copy );
		foreach ( array(
			'title'       => 'post_title',
			'caption'     => 'post_excerpt',
			'description' => 'post_content',
		) as $field => $column ) {
			if ( isset( $texts[ $field ], $t[ 'media:' . $field ] ) ) {
				$postarr[ $column ] = $t[ 'media:' . $field ];
			}
		}
		if ( count( $postarr ) > 1 ) {
			$saved = wp_update_post( wp_slash( $postarr ), true );
			if ( is_wp_error( $saved ) ) {
				throw new UnitFailed( $saved->get_error_message() );
			}
		}
		if ( isset( $texts['alt'], $t['media:alt'] ) ) {
			update_post_meta( $copy, '_wp_attachment_image_alt', wp_slash( $t['media:alt'] ) );
		}
		clean_post_cache( $copy );
		update_post_meta( $copy, '_lingobridge_source_hash', self::hash( $all ) );
		update_post_meta( $copy, '_lingobridge_target_hash', self::hash( self::texts_of_copy( $copy, self::FIELDS ) ) );
		update_post_meta( $copy, '_lingobridge_hash_version', self::HASH_VERSION );
		if ( $kept ) {
			update_post_meta( $copy, self::KEPT_META, array_keys( $kept ) );
		} else {
			delete_post_meta( $copy, self::KEPT_META );
		}
		update_post_meta( $copy, '_lingobridge_translated_at', time() );

		if ( $kept ) {
			return new WriteResult( WriteResult::DONE, $copy, __( 'Texts that were already translated by hand were kept.', 'lingobridge' ) );
		}
		return new WriteResult( WriteResult::DONE, $copy, '' );
	}

	/**
	 * The attachment of the target language, made by WPML if it does not exist yet.
	 *
	 * @param int     $id     Source attachment.
	 * @param int     $parent_id Source parent post.
	 * @param Context $ctx    Context.
	 * @return int
	 */
	private static function copy( int $id, int $parent_id, Context $ctx ): int {
		$service = \WPML\Container\make( \WPML_Media_Attachments_Duplication::class );
		return (int) $service->create_duplicate_attachment( $id, $parent_id, $ctx->target );
	}

	/**
	 * Current texts of a translated attachment, for the fields the source has.
	 *
	 * @param int      $id     Attachment id.
	 * @param string[] $fields Fields.
	 * @return array<string,string>
	 */
	private static function texts_of_copy( int $id, array $fields ): array {
		$fields = array_values( $fields );
		$post   = get_post( $id );
		$all    = array(
			'title'       => $post ? (string) $post->post_title : '',
			'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption'     => $post ? (string) $post->post_excerpt : '',
			'description' => $post ? (string) $post->post_content : '',
		);
		return array_intersect_key( $all, array_flip( $fields ) );
	}

	/**
	 * Fields of a WPML copy that hold a text of their own, different from the source: translated by hand.
	 *
	 * @param array<string,string> $source Texts of the source.
	 * @param array<string,string> $copy   Texts of the copy.
	 * @return array<string,string> The hand-written fields of the copy.
	 */
	public static function hand_written( array $source, array $copy ): array {
		$out = array();
		foreach ( $copy as $field => $value ) {
			if ( '' !== trim( $value ) && isset( $source[ $field ] ) && $value !== $source[ $field ] ) {
				$out[ $field ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Whether the texts of a copy are still as this plugin wrote them.
	 *
	 * @param int      $copy   Copy.
	 * @param string[] $fields Fields the source has now (used by hashes written before the version marker).
	 * @return bool
	 */
	private static function target_matches( int $copy, array $fields ): bool {
		$written = (string) get_post_meta( $copy, '_lingobridge_target_hash', true );
		if ( self::hash( self::texts_of_copy( $copy, self::FIELDS ) ) === $written ) {
			return true;
		}
		if ( self::HASH_VERSION === (string) get_post_meta( $copy, '_lingobridge_hash_version', true ) ) {
			return false;
		}
		// alpha.5 hashed only the fields the source had at that time, which may differ from today's:
		// try the fields asked for first, then every other set of fields (there are 15).
		if ( self::hash( self::texts_of_copy( $copy, $fields ) ) === $written ) {
			return true;
		}
		$count = count( self::FIELDS );
		for ( $mask = 1; $mask < ( 1 << $count ); $mask++ ) {
			$subset = array();
			foreach ( self::FIELDS as $i => $field ) {
				if ( $mask & ( 1 << $i ) ) {
					$subset[] = $field;
				}
			}
			if ( self::hash( self::texts_of_copy( $copy, $subset ) ) === $written ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Hash of texts.
	 *
	 * @param array<string,string> $texts Texts.
	 * @return string
	 */
	private static function hash( array $texts ): string {
		ksort( $texts );
		return md5( (string) wp_json_encode( $texts ) );
	}
}
