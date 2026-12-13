<?php
/**
 * All in One SEO post fields.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * AIOSEO keeps post SEO data in its own {prefix}aioseo_posts table (and mirrors some of it in
 * post meta). The row of the source post is copied to the translation with text columns translated.
 */
final class AioseoAdapter implements PostAdapter {

	/**
	 * AIOSEO smart tags such as #post_title, #separator_sa, #custom_field-name.
	 */
	const TAGS = '/#[a-z_]+(?:-[a-zA-Z0-9_\-]+)?/u';

	/**
	 * Translated columns.
	 *
	 * @return array<string,array{0:string,1:int}>
	 */
	public static function columns(): array {
		return array(
			'title'               => array( 'SEO title', 60 ),
			'description'         => array( 'SEO meta description', 160 ),
			'og_title'            => array( 'Facebook / Open Graph title', 90 ),
			'og_description'      => array( 'Facebook / Open Graph description', 200 ),
			'twitter_title'       => array( 'X (Twitter) title', 70 ),
			'twitter_description' => array( 'X (Twitter) description', 200 ),
		);
	}

	/**
	 * Post meta mirrors written by AIOSEO.
	 *
	 * @return array<string,string> Meta key => column.
	 */
	public static function meta_mirror(): array {
		return array(
			'_aioseo_title'               => 'title',
			'_aioseo_description'         => 'description',
			'_aioseo_og_title'            => 'og_title',
			'_aioseo_og_description'      => 'og_description',
			'_aioseo_twitter_title'       => 'twitter_title',
			'_aioseo_twitter_description' => 'twitter_description',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'aioseo';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'All in One SEO';
	}

	/**
	 * Table name or empty if AIOSEO is not installed.
	 *
	 * @return string
	 */
	private static function table(): string {
		global $wpdb;
		static $exists = null;
		$table         = $wpdb->prefix . 'aioseo_posts';
		if ( null === $exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table );
		}
		return $exists ? $table : '';
	}

	/**
	 * AIOSEO row of a post.
	 *
	 * @param int $post_id Post id.
	 * @return array<string,mixed>|null
	 */
	private static function row( int $post_id ): ?array {
		global $wpdb;
		$table = self::table();
		if ( '' === $table ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d LIMIT 1", $post_id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Translatable texts in AIOSEO's table, for the fingerprint of a post.
	 *
	 * @param int $post_id Post id.
	 * @return string[]
	 */
	public static function texts( int $post_id ): array {
		$row = self::row( $post_id );
		$out = array();
		foreach ( null === $row ? array() : array_merge( array_keys( self::columns() ), array( 'keyphrases' ) ) as $col ) {
			$value = (string) ( $row[ $col ] ?? '' );
			if ( 'keyphrases' === $col ) {
				// AIOSEO stores scores next to the words and updates them by itself.
				$data  = json_decode( $value, true );
				$value = is_array( $data ) ? implode( ',', array_merge( array( (string) ( $data['focus']['keyphrase'] ?? '' ) ), array_map( 'strval', array_column( (array) ( $data['additional'] ?? array() ), 'keyphrase' ) ) ) ) : '';
			}
			if ( '' !== trim( $value, ', ' ) ) {
				$out[] = $col . '=' . $value;
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		return '' !== self::table() && ( null !== self::row( $source->ID ) || '' !== (string) get_post_meta( $source->ID, '_aioseo_title', true ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$out = array();
		$row = self::row( $source->ID );
		if ( null !== $row ) {
			foreach ( self::columns() as $col => $def ) {
				if ( isset( $row[ $col ] ) && is_string( $row[ $col ] ) && '' !== trim( $row[ $col ] ) ) {
					$out[] = new Segment( 'aioseo:' . $col, $row[ $col ], Segment::FORMAT_PLAIN, $def[0], $def[1], array( self::TAGS ) );
				}
			}
			$phrases = json_decode( (string) ( $row['keyphrases'] ?? '' ), true );
			if ( is_array( $phrases ) ) {
				if ( ! empty( $phrases['focus']['keyphrase'] ) && is_string( $phrases['focus']['keyphrase'] ) ) {
					$out[] = new Segment( 'aioseo:kp:focus', $phrases['focus']['keyphrase'], Segment::FORMAT_KEYWORD, 'SEO focus keyphrase' );
				}
				foreach ( (array) ( $phrases['additional'] ?? array() ) as $i => $add ) {
					if ( is_array( $add ) && ! empty( $add['keyphrase'] ) && is_string( $add['keyphrase'] ) ) {
						$out[] = new Segment( 'aioseo:kp:' . $i, $add['keyphrase'], Segment::FORMAT_KEYWORD, 'SEO additional keyphrase' );
					}
				}
			}
		} else {
			foreach ( self::meta_mirror() as $meta => $col ) {
				$value = (string) get_post_meta( $source->ID, $meta, true );
				if ( '' !== trim( $value ) ) {
					$def   = self::columns()[ $col ];
					$out[] = new Segment( 'aioseo:' . $col, $value, Segment::FORMAT_PLAIN, $def[0], $def[1], array( self::TAGS ) );
				}
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		global $wpdb;

		// Meta mirrors.
		foreach ( self::meta_mirror() as $meta => $col ) {
			if ( isset( $translations[ 'aioseo:' . $col ] ) ) {
				update_post_meta( $target_id, $meta, wp_slash( $translations[ 'aioseo:' . $col ] ) );
			}
		}

		$row   = self::row( $source->ID );
		$table = self::table();
		if ( null === $row || '' === $table ) {
			return;
		}

		$data = $row;
		unset( $data['id'] );
		$data['post_id'] = $target_id;
		foreach ( array_keys( self::columns() ) as $col ) {
			if ( isset( $translations[ 'aioseo:' . $col ] ) ) {
				$data[ $col ] = $translations[ 'aioseo:' . $col ];
			}
		}

		$phrases = json_decode( (string) ( $row['keyphrases'] ?? '' ), true );
		if ( is_array( $phrases ) ) {
			if ( isset( $translations['aioseo:kp:focus'] ) ) {
				$phrases['focus']['keyphrase'] = $translations['aioseo:kp:focus'];
				unset( $phrases['focus']['score'], $phrases['focus']['analysis'] );
			}
			foreach ( (array) ( $phrases['additional'] ?? array() ) as $i => $add ) {
				if ( isset( $translations[ 'aioseo:kp:' . $i ] ) ) {
					$phrases['additional'][ $i ]['keyphrase'] = $translations[ 'aioseo:kp:' . $i ];
					unset( $phrases['additional'][ $i ]['score'], $phrases['additional'][ $i ]['analysis'] );
				}
			}
			$data['keyphrases'] = wp_json_encode( $phrases, JSON_UNESCAPED_UNICODE );
		}

		if ( ! empty( $row['canonical_url'] ) ) {
			$own                   = get_permalink( $source->ID );
			$data['canonical_url'] = ( $own && untrailingslashit( $own ) === untrailingslashit( (string) $row['canonical_url'] ) ) ? null : esc_url_raw( $ctx->map_url( (string) $row['canonical_url'] ) );
		}
		if ( ! empty( $row['og_image_custom_url'] ) ) {
			$data['og_image_custom_url'] = $row['og_image_custom_url'];
		}
		// Analysis and scan results belong to the source text; AIOSEO rebuilds them.
		foreach ( array( 'page_analysis', 'images', 'image_scan_date', 'videos', 'video_scan_date', 'video_thumbnail', 'link_scan_date', 'link_suggestions_scan_date' ) as $volatile ) {
			if ( array_key_exists( $volatile, $data ) ) {
				$data[ $volatile ] = null;
			}
		}
		if ( array_key_exists( 'seo_score', $data ) ) {
			$data['seo_score'] = 0;
		}
		$now = current_time( 'mysql', true );
		if ( array_key_exists( 'created', $data ) ) {
			$data['created'] = $now;
		}
		if ( array_key_exists( 'updated', $data ) ) {
			$data['updated'] = $now;
		}

		$existing = self::row( $target_id );
		if ( null !== $existing ) {
			unset( $data['created'] );
			$wpdb->update( $table, $data, array( 'post_id' => $target_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->insert( $table, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		// AIOSEO caches models per request and in its own cache table.
		wp_cache_delete( 'aioseo_post_' . $target_id, 'aioseo' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array_keys( self::meta_mirror() );
	}
}
