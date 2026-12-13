<?php
/**
 * Yoast SEO post fields.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Translates Yoast titles, descriptions, keyphrases and social texts; copies robots and images;
 * maps canonical URLs and primary terms to the translated site.
 */
final class YoastAdapter implements PostAdapter {

	const VARS = '/%%[a-zA-Z0-9_]+%%/u';

	/**
	 * Text fields with translator context and soft length.
	 *
	 * @return array<string,array{0:string,1:int,2:string}>
	 */
	public static function fields(): array {
		return array(
			'_yoast_wpseo_title'                 => array( 'SEO title', 60, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_metadesc'              => array( 'SEO meta description', 155, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_focuskw'               => array( 'SEO focus keyphrase', 0, Segment::FORMAT_KEYWORD ),
			'_yoast_wpseo_opengraph-title'       => array( 'Facebook / Open Graph title', 90, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_opengraph-description' => array( 'Facebook / Open Graph description', 200, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_twitter-title'         => array( 'X (Twitter) title', 70, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_twitter-description'   => array( 'X (Twitter) description', 200, Segment::FORMAT_PLAIN ),
			'_yoast_wpseo_bctitle'               => array( 'breadcrumb title', 0, Segment::FORMAT_PLAIN ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'yoast';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'Yoast SEO';
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return true;
		}
		foreach ( array_keys( (array) get_post_meta( $source->ID ) ) as $key ) {
			if ( 0 === strpos( (string) $key, '_yoast_wpseo_' ) ) {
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
				$out[] = new Segment( 'yoast:' . $meta, $value, $def[2], $def[0], $def[1], array( self::VARS ) );
			}
		}

		// Additional keyphrases (Premium) and synonyms are JSON.
		$extra = json_decode( (string) get_post_meta( $source->ID, '_yoast_wpseo_focuskeywords', true ), true );
		if ( is_array( $extra ) ) {
			foreach ( $extra as $i => $row ) {
				if ( is_array( $row ) && ! empty( $row['keyword'] ) && is_string( $row['keyword'] ) ) {
					$out[] = new Segment( 'yoast:focuskeywords:' . $i, $row['keyword'], Segment::FORMAT_KEYWORD, 'SEO related keyphrase' );
				}
			}
		}
		$synonyms = json_decode( (string) get_post_meta( $source->ID, '_yoast_wpseo_keywordsynonyms', true ), true );
		if ( is_array( $synonyms ) ) {
			foreach ( $synonyms as $i => $text ) {
				if ( is_string( $text ) && '' !== trim( $text ) ) {
					$out[] = new Segment( 'yoast:synonyms:' . $i, $text, Segment::FORMAT_KEYWORD, 'SEO keyphrase synonyms, comma separated' );
				}
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		foreach ( array_keys( self::fields() ) as $meta ) {
			if ( isset( $translations[ 'yoast:' . $meta ] ) ) {
				update_post_meta( $target_id, $meta, wp_slash( $translations[ 'yoast:' . $meta ] ) );
			}
		}

		$extra = json_decode( (string) get_post_meta( $source->ID, '_yoast_wpseo_focuskeywords', true ), true );
		if ( is_array( $extra ) ) {
			foreach ( $extra as $i => $row ) {
				if ( isset( $translations[ 'yoast:focuskeywords:' . $i ] ) && is_array( $row ) ) {
					$extra[ $i ]['keyword'] = $translations[ 'yoast:focuskeywords:' . $i ];
					unset( $extra[ $i ]['score'] );
				}
			}
			update_post_meta( $target_id, '_yoast_wpseo_focuskeywords', wp_slash( (string) wp_json_encode( array_values( $extra ), JSON_UNESCAPED_UNICODE ) ) );
		}
		$synonyms = json_decode( (string) get_post_meta( $source->ID, '_yoast_wpseo_keywordsynonyms', true ), true );
		if ( is_array( $synonyms ) ) {
			foreach ( $synonyms as $i => $text ) {
				if ( isset( $translations[ 'yoast:synonyms:' . $i ] ) ) {
					$synonyms[ $i ] = $translations[ 'yoast:synonyms:' . $i ];
				}
			}
			update_post_meta( $target_id, '_yoast_wpseo_keywordsynonyms', wp_slash( (string) wp_json_encode( $synonyms, JSON_UNESCAPED_UNICODE ) ) );
		}

		// Canonical: a canonical pointing at the source page would tell Google to ignore the translation.
		$canonical = (string) get_post_meta( $source->ID, '_yoast_wpseo_canonical', true );
		if ( '' !== $canonical ) {
			$own = get_permalink( $source->ID );
			if ( $own && untrailingslashit( $own ) === untrailingslashit( $canonical ) ) {
				delete_post_meta( $target_id, '_yoast_wpseo_canonical' );
			} else {
				update_post_meta( $target_id, '_yoast_wpseo_canonical', esc_url_raw( $ctx->map_url( $canonical ) ) );
			}
		}

		// Primary category and other primary terms.
		foreach ( get_post_meta( $source->ID ) as $key => $values ) {
			if ( 0 === strpos( (string) $key, '_yoast_wpseo_primary_' ) ) {
				$taxonomy = substr( (string) $key, strlen( '_yoast_wpseo_primary_' ) );
				$term_id  = (int) ( $values[0] ?? 0 );
				if ( $term_id && taxonomy_exists( $taxonomy ) ) {
					$mapped = $ctx->map_term( $term_id, $taxonomy, $term_id );
					update_post_meta( $target_id, (string) $key, $mapped );
				}
			}
		}

		// Social images may be attachments with their own translations.
		foreach ( array( '_yoast_wpseo_opengraph-image-id', '_yoast_wpseo_twitter-image-id' ) as $key ) {
			$id = (int) get_post_meta( $source->ID, $key, true );
			if ( $id ) {
				update_post_meta( $target_id, $key, $ctx->map_attachment( $id ) );
			}
		}

		// Scores belong to the source text; Yoast recalculates them when the translation is edited.
		delete_post_meta( $target_id, '_yoast_wpseo_linkdex' );
		delete_post_meta( $target_id, '_yoast_wpseo_content_score' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array_merge(
			array_keys( self::fields() ),
			array( '_yoast_wpseo_focuskeywords', '_yoast_wpseo_keywordsynonyms', '_yoast_wpseo_canonical', '_yoast_wpseo_linkdex', '_yoast_wpseo_content_score' )
		);
	}
}
