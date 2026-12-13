<?php
/**
 * Creates or updates the translation of a taxonomy term.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\Adapters\YoastAdapter;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Text\SlugMaker;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Translates term name, slug, description, hierarchy and SEO data.
 */
final class TermWriter {

	/**
	 * Yoast term fields stored in the wpseo_taxonomy_meta option.
	 *
	 * @var array<string,array{0:string,1:int,2:string}>
	 */
	private const YOAST = array(
		'wpseo_title'                 => array( 'SEO title', 60, Segment::FORMAT_PLAIN ),
		'wpseo_desc'                  => array( 'SEO meta description', 155, Segment::FORMAT_PLAIN ),
		'wpseo_focuskw'               => array( 'SEO focus keyphrase', 0, Segment::FORMAT_KEYWORD ),
		'wpseo_opengraph-title'       => array( 'Facebook / Open Graph title', 90, Segment::FORMAT_PLAIN ),
		'wpseo_opengraph-description' => array( 'Facebook / Open Graph description', 200, Segment::FORMAT_PLAIN ),
		'wpseo_twitter-title'         => array( 'X (Twitter) title', 70, Segment::FORMAT_PLAIN ),
		'wpseo_twitter-description'   => array( 'X (Twitter) description', 200, Segment::FORMAT_PLAIN ),
		'wpseo_bctitle'               => array( 'breadcrumb title', 0, Segment::FORMAT_PLAIN ),
	);

	/**
	 * Rank Math term meta.
	 *
	 * @var array<string,array{0:string,1:int,2:string}>
	 */
	private const RANK_MATH = array(
		'rank_math_title'         => array( 'SEO title', 60, Segment::FORMAT_PLAIN ),
		'rank_math_description'   => array( 'SEO meta description', 160, Segment::FORMAT_PLAIN ),
		'rank_math_focus_keyword' => array( 'SEO focus keywords', 0, Segment::FORMAT_KEYWORD ),
	);

	/**
	 * Pipeline.
	 *
	 * @var Pipeline
	 */
	private $pipeline;

	/**
	 * Constructor.
	 *
	 * @param Pipeline $pipeline Pipeline.
	 */
	public function __construct( Pipeline $pipeline ) {
		$this->pipeline = $pipeline;
	}

	/**
	 * Whether the current user may create and change terms of a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	public static function can_edit( string $taxonomy ): bool {
		$object = get_taxonomy( $taxonomy );
		return $object && current_user_can( $object->cap->edit_terms );
	}

	/**
	 * Slug for a new translation of a term.
	 *
	 * @param \WP_Term $term Source term.
	 * @param string   $name Translated name.
	 * @param Context  $ctx  Context.
	 * @return string
	 */
	private function slug( \WP_Term $term, string $name, Context $ctx ): string {
		$mode = (string) $ctx->option( 'slug_mode', SlugMaker::MODE_TRANSLATE );
		if ( SlugMaker::MODE_ENGLISH !== $mode ) {
			return SlugMaker::make( $name, $term->slug, $mode );
		}
		$english = SlugMaker::english_language( $ctx->source, $ctx->target );
		if ( $english === $ctx->target ) {
			return SlugMaker::make( $name, $term->slug, SlugMaker::MODE_TRANSLATE );
		}
		if ( $english === $ctx->source ) {
			return SlugMaker::make( $term->name, $term->slug, SlugMaker::MODE_TRANSLATE );
		}
		$translation = Wpml::translation_id( $term->term_id, $term->taxonomy, $english );
		$other       = $translation ? Wpml::in_language( $english, static fn() => get_term( $translation, $term->taxonomy ) ) : null;
		if ( $other instanceof \WP_Term && '' !== $other->slug && ! SlugMaker::is_copy_of( $other->slug, $term->slug ) ) {
			// The same slug can't be used twice in one taxonomy; wp_insert_term() adds the language below.
			return $other->slug;
		}
		try {
			$english_name = $this->pipeline->translate_one( $term->name, $ctx->source, $english );
		} catch ( \Lingobridge\Providers\ProviderError $e ) {
			$english_name = '';
		}
		$base = '' !== trim( $english_name ) && $english_name !== $term->name ? $english_name : $name;
		return SlugMaker::make( $base, $term->slug, SlugMaker::MODE_TRANSLITERATE );
	}

	/**
	 * Translate a term.
	 *
	 * @param int     $term_id  Source term id.
	 * @param string  $taxonomy Taxonomy.
	 * @param Context $ctx      Context.
	 * @param Request $request  Request.
	 * @return WriteResult
	 * @throws UnitFailed When translation is incomplete.
	 */
	public function translate( int $term_id, string $taxonomy, Context $ctx, Request $request ): WriteResult {
		$term = get_term( $term_id, $taxonomy );
		if ( ! $term instanceof \WP_Term ) {
			throw new UnitFailed( __( 'The source term no longer exists.', 'lingobridge' ) );
		}

		$existing = Wpml::translation_id( $term_id, $taxonomy, $ctx->target );
		$mode     = (string) $ctx->option( 'existing', 'skip' );
		if ( $existing && 'overwrite' !== $mode ) {
			if ( 'outdated' !== $mode || '' === (string) get_term_meta( $existing, '_lingobridge_source_hash', true ) || self::hash( $term ) === (string) get_term_meta( $existing, '_lingobridge_source_hash', true ) ) {
				return new WriteResult( WriteResult::SKIPPED, $existing, __( 'A translation already exists.', 'lingobridge' ) );
			}
		}

		$segments = array( new Segment( 'term:name', $term->name, Segment::FORMAT_PLAIN, 'name of a ' . $taxonomy . ' (category/tag), short' ) );
		if ( '' !== trim( $term->description ) ) {
			$segments[] = new Segment( 'term:description', $term->description, HtmlField::guess_format( $term->description ), 'category description' );
		}
		$yoast = self::yoast_meta( $taxonomy, $term_id );
		foreach ( self::YOAST as $key => $def ) {
			if ( ! empty( $yoast[ $key ] ) && is_string( $yoast[ $key ] ) ) {
				$segments[] = new Segment( 'yoast:' . $key, $yoast[ $key ], $def[2], $def[0], $def[1], array( YoastAdapter::VARS ) );
			}
		}
		foreach ( self::RANK_MATH as $key => $def ) {
			$value = (string) get_term_meta( $term_id, $key, true );
			if ( '' !== $value ) {
				$segments[] = new Segment( 'rankmath:' . $key, $value, $def[2], $def[0], $def[1], array( '/%[a-zA-Z0-9_]+(?:\([^)]*\))?%/u' ) );
			}
		}

		$result = $this->pipeline->translate( $segments, $request );
		if ( ! $result->ok() ) {
			throw new UnitFailed( $result->error_summary( array( 'term' => __( 'Term', 'lingobridge' ) ) ) );
		}
		$t = $result->translations;

		$name = $t['term:name'] ?? $term->name;
		$args = array(
			'description' => $t['term:description'] ?? $term->description,
			'parent'      => $term->parent ? $ctx->map_term( (int) $term->parent, $taxonomy ) : 0,
		);
		// An existing translation keeps its slug, so its address keeps working (category archives are
		// public, and the same slug in two languages may be on purpose).
		$current = $existing ? Wpml::in_language( $ctx->target, static fn() => get_term( $existing, $taxonomy ) ) : null;
		if ( ! $current instanceof \WP_Term || '' === $current->slug ) {
			$args['slug'] = $this->slug( $term, $name, $ctx );
		}

		if ( $existing ) {
			$args['name'] = $name;
			// In the source language WPML's get_term() returns the original term, and wp_update_term()
			// would fill the fields not given (the kept slug) from it.
			$res = Wpml::in_language( $ctx->target, static fn() => wp_update_term( $existing, $taxonomy, wp_slash( $args ) ) );
		} else {
			$res = Wpml::in_language(
				$ctx->target,
				static function () use ( $name, $taxonomy, $args ) {
					$r = wp_insert_term( wp_slash( $name ), $taxonomy, wp_slash( $args ) );
					if ( is_wp_error( $r ) && in_array( $r->get_error_code(), array( 'term_exists', 'duplicate_term_slug' ), true ) ) {
						// Same slug exists in another language: make it unique for this language.
						$args['slug'] = $args['slug'] . '-' . sanitize_key( (string) apply_filters( 'wpml_current_language', '' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.

						$r = wp_insert_term( wp_slash( $name ), $taxonomy, wp_slash( $args ) );
					}
					return $r;
				}
			);
		}
		if ( is_wp_error( $res ) ) {
			throw new UnitFailed( $res->get_error_message() );
		}
		$new_id = (int) $res['term_id'];
		$new_tt = (int) $res['term_taxonomy_id'];

		$element = Wpml::term_element_type( $taxonomy );
		$src_tt  = (int) $term->term_taxonomy_id;
		Wpml::set_language( $new_tt, $element, Wpml::trid( $src_tt, $element ), $ctx->target, $ctx->source );

		// Term meta: copy, then translated SEO values.
		foreach ( (array) get_term_meta( $term_id ) as $key => $values ) {
			$key = (string) $key;
			if ( 0 === strpos( $key, '_lingobridge_' ) || isset( self::RANK_MATH[ $key ] ) ) {
				continue;
			}
			delete_term_meta( $new_id, $key );
			foreach ( (array) $values as $value ) {
				add_term_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		foreach ( array_keys( self::RANK_MATH ) as $key ) {
			if ( isset( $t[ 'rankmath:' . $key ] ) ) {
				update_term_meta( $new_id, $key, wp_slash( $t[ 'rankmath:' . $key ] ) );
			}
		}
		if ( $yoast ) {
			foreach ( array_keys( self::YOAST ) as $key ) {
				if ( isset( $t[ 'yoast:' . $key ] ) ) {
					$yoast[ $key ] = $t[ 'yoast:' . $key ];
				}
			}
			unset( $yoast['wpseo_canonical'], $yoast['wpseo_linkdex'], $yoast['wpseo_content_score'] );
			$all                         = get_option( 'wpseo_taxonomy_meta', array() );
			$all                         = is_array( $all ) ? $all : array();
			$all[ $taxonomy ][ $new_id ] = $yoast;
			update_option( 'wpseo_taxonomy_meta', $all );
			// Let Yoast rebuild its index entry for the term (in the term's language, see above).
			Wpml::in_language( $ctx->target, static fn() => wp_update_term( $new_id, $taxonomy, array() ) );
		}

		update_term_meta( $new_id, '_lingobridge_source_hash', self::hash( $term ) );
		clean_term_cache( $new_id, $taxonomy );

		return new WriteResult( WriteResult::DONE, $new_id );
	}

	/**
	 * Yoast meta of a term.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param int    $term_id  Term id.
	 * @return array<string,mixed>
	 */
	private static function yoast_meta( string $taxonomy, int $term_id ): array {
		$all = get_option( 'wpseo_taxonomy_meta', array() );
		return ( is_array( $all ) && isset( $all[ $taxonomy ][ $term_id ] ) && is_array( $all[ $taxonomy ][ $term_id ] ) ) ? $all[ $taxonomy ][ $term_id ] : array();
	}

	/**
	 * Fingerprint of a term.
	 *
	 * @param \WP_Term $term Term.
	 * @return string
	 */
	private static function hash( \WP_Term $term ): string {
		return md5( $term->name . "\x1f" . $term->description . "\x1f" . wp_json_encode( self::yoast_meta( $term->taxonomy, (int) $term->term_id ) ) );
	}
}
