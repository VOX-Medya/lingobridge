<?php
/**
 * Rank Math post fields.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Translates Rank Math titles, descriptions, keywords and social texts.
 */
final class RankMathAdapter implements PostAdapter {

	const VARS = '/%[a-zA-Z0-9_]+(?:\([^)]*\))?%/u';

	/**
	 * Text fields.
	 *
	 * @return array<string,array{0:string,1:int,2:string}>
	 */
	public static function fields(): array {
		return array(
			'rank_math_title'                => array( 'SEO title', 60, Segment::FORMAT_PLAIN ),
			'rank_math_description'          => array( 'SEO meta description', 160, Segment::FORMAT_PLAIN ),
			'rank_math_focus_keyword'        => array( 'SEO focus keywords, comma separated', 0, Segment::FORMAT_KEYWORD ),
			'rank_math_facebook_title'       => array( 'Facebook title', 90, Segment::FORMAT_PLAIN ),
			'rank_math_facebook_description' => array( 'Facebook description', 200, Segment::FORMAT_PLAIN ),
			'rank_math_twitter_title'        => array( 'X (Twitter) title', 70, Segment::FORMAT_PLAIN ),
			'rank_math_twitter_description'  => array( 'X (Twitter) description', 200, Segment::FORMAT_PLAIN ),
			'rank_math_breadcrumb_title'     => array( 'breadcrumb title', 0, Segment::FORMAT_PLAIN ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'rankmath';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'Rank Math';
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return true;
		}
		// The plugin may be switched off for now; its texts must not be copied untranslated.
		foreach ( array_keys( self::fields() ) as $key ) {
			if ( metadata_exists( 'post', $source->ID, $key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$out = array();
		foreach ( self::fields() as $meta => $def ) {
			$value = (string) get_post_meta( $source->ID, $meta, true );
			if ( '' !== $value ) {
				$out[] = new Segment( 'rankmath:' . $meta, $value, $def[2], $def[0], $def[1], array( self::VARS ) );
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		foreach ( array_keys( self::fields() ) as $meta ) {
			if ( isset( $translations[ 'rankmath:' . $meta ] ) ) {
				update_post_meta( $target_id, $meta, wp_slash( $translations[ 'rankmath:' . $meta ] ) );
			}
		}
		$canonical = (string) get_post_meta( $source->ID, 'rank_math_canonical_url', true );
		if ( '' !== $canonical ) {
			$own = get_permalink( $source->ID );
			if ( $own && untrailingslashit( $own ) === untrailingslashit( $canonical ) ) {
				delete_post_meta( $target_id, 'rank_math_canonical_url' );
			} else {
				update_post_meta( $target_id, 'rank_math_canonical_url', esc_url_raw( $ctx->map_url( $canonical ) ) );
			}
		}
		$primary = (int) get_post_meta( $source->ID, 'rank_math_primary_category', true );
		if ( $primary ) {
			update_post_meta( $target_id, 'rank_math_primary_category', $ctx->map_term( $primary, 'category', $primary ) );
		}
		delete_post_meta( $target_id, 'rank_math_seo_score' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array_merge( array_keys( self::fields() ), array( 'rank_math_canonical_url', 'rank_math_primary_category', 'rank_math_seo_score' ) );
	}
}
