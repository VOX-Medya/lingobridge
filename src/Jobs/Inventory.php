<?php
/**
 * Lists what a site translation will cover.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Jobs;

use Lingobridge\Wpml\Wpml;
use Lingobridge\Writer\MediaWriter;
use Lingobridge\Writer\StringWriter;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the list of units (terms, posts, menus, site texts) for a job and estimates its size.
 */
final class Inventory {

	/**
	 * Units for a scope.
	 *
	 * @param string              $source Source language.
	 * @param array<string,mixed> $scope  post_types, taxonomies, menus (bool), strings (bool), media (bool), statuses.
	 * @return array<int,array{type:string,id:int,sub:string,phase:int,sort:int}>
	 */
	public static function units( string $source, array $scope ): array {
		$units      = array();
		$post_types = array_values( array_intersect( (array) ( $scope['post_types'] ?? array() ), Wpml::translatable_post_types() ) );
		$taxonomies = array_values( array_intersect( (array) ( $scope['taxonomies'] ?? array() ), Wpml::translatable_taxonomies() ) );
		$statuses   = (array) ( $scope['statuses'] ?? array( 'publish' ) );

		// Terms, parents first.
		$terms = Wpml::source_terms( $taxonomies, $source );
		$depth = self::depths( $terms );
		foreach ( $terms as $i => $term ) {
			$units[] = array(
				'type'  => 'term',
				'id'    => $term['id'],
				'sub'   => $term['taxonomy'],
				'phase' => JobRepository::PHASE_TERMS,
				'sort'  => $depth[ $term['id'] ] * 100000 + $i,
			);
		}

		// Posts, parents first.
		$posts = array_values( array_filter( Wpml::source_posts( $post_types, $statuses, $source ), static fn( array $p ): bool => 'elementor_library' !== $p['type'] || self::is_content( $p['id'] ) ) );
		$depth = self::depths( $posts );
		foreach ( $posts as $i => $post ) {
			$units[] = array(
				'type'  => 'post',
				'id'    => $post['id'],
				'sub'   => $post['type'],
				'phase' => JobRepository::PHASE_POSTS,
				'sort'  => $depth[ $post['id'] ] * 100000 + $i,
			);
		}

		// Images the pages use, before the pages, so translated pages can point at their translated copies.
		if ( ! empty( $scope['media'] ) && MediaWriter::available() ) {
			foreach ( MediaWriter::attachments( array_column( $posts, 'id' ), $source ) as $i => $attachment ) {
				$units[] = array(
					'type'  => 'media',
					'id'    => $attachment,
					'sub'   => 'attachment',
					'phase' => JobRepository::PHASE_TERMS,
					'sort'  => 900000000 + $i,
				);
			}
		}

		// Menus last: their items point to translated pages and categories.
		if ( ! empty( $scope['menus'] ) ) {
			foreach ( Wpml::source_terms( array( 'nav_menu' ), $source ) as $i => $menu ) {
				$units[] = array(
					'type'  => 'menu',
					'id'    => $menu['id'],
					'sub'   => 'nav_menu',
					'phase' => JobRepository::PHASE_MENUS,
					'sort'  => $i,
				);
			}
		}

		// Site texts of WPML String Translation: SEO templates, field labels, widget titles, tagline.
		if ( ! empty( $scope['strings'] ) ) {
			foreach ( StringWriter::groups( $source ) as $i => $group ) {
				$units[] = array(
					'type'  => 'strings',
					'id'    => $group['id'],
					'sub'   => substr( $group['group'], 0, 64 ),
					'phase' => JobRepository::PHASE_STRINGS,
					'sort'  => $i,
				);
			}
		}

		/**
		 * Filters the units of a new job.
		 *
		 * @param array  $units  Units.
		 * @param string $source Source language.
		 * @param array  $scope  Scope.
		 */
		return (array) apply_filters( 'lingobridge_job_units', $units, $source, $scope );
	}

	/**
	 * Whether a post is content. Elementor keeps the site's global colours and fonts in a
	 * template post of type "kit"; a second kit per language would detach the translations from them.
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public static function is_content( int $post_id ): bool {
		return 'kit' !== get_post_meta( $post_id, '_elementor_template_type', true );
	}

	/**
	 * Hierarchy depth per id.
	 *
	 * @param array<int,array{id:int,parent:int}> $rows Rows.
	 * @return array<int,int>
	 */
	private static function depths( array $rows ): array {
		$parent = array();
		foreach ( $rows as $row ) {
			$parent[ $row['id'] ] = $row['parent'];
		}
		$depth = array();
		foreach ( array_keys( $parent ) as $id ) {
			$d    = 0;
			$seen = array();
			$cur  = $id;
			while ( ! empty( $parent[ $cur ] ) && isset( $parent[ $parent[ $cur ] ] ) && ! isset( $seen[ $cur ] ) && $d < 50 ) {
				$seen[ $cur ] = true;
				$cur          = $parent[ $cur ];
				++$d;
			}
			$depth[ $id ] = $d;
		}
		return $depth;
	}

	/**
	 * Summary for the wizard: counts per kind and an estimate of characters per language.
	 *
	 * @param array<int,array{type:string,id:int,sub:string,phase:int,sort:int}> $units Units.
	 * @return array{posts:int,terms:int,menus:int,strings:int,media:int,by_type:array<string,int>,chars:int}
	 */
	public static function summary( array $units ): array {
		global $wpdb;
		$out          = array(
			'posts'   => 0,
			'terms'   => 0,
			'menus'   => 0,
			'strings' => 0,
			'media'   => 0,
			'by_type' => array(),
			'chars'   => 0,
		);
		$post_ids     = array();
		$string_units = array();
		foreach ( $units as $unit ) {
			if ( 'post' === $unit['type'] ) {
				++$out['posts'];
				$out['by_type'][ $unit['sub'] ] = ( $out['by_type'][ $unit['sub'] ] ?? 0 ) + 1;
				$post_ids[]                     = (int) $unit['id'];
			} elseif ( 'term' === $unit['type'] ) {
				++$out['terms'];
				$out['chars'] += 40;
			} elseif ( 'strings' === $unit['type'] ) {
				$string_units[] = (int) $unit['id'];
			} elseif ( 'media' === $unit['type'] ) {
				++$out['media'];
				$out['chars'] += MediaWriter::chars( (int) $unit['id'] );
			} else {
				++$out['menus'];
				$out['chars'] += 300;
			}
		}
		if ( $string_units ) {
			foreach ( StringWriter::groups( Wpml::default_language() ) as $group ) {
				if ( in_array( $group['id'], $string_units, true ) ) {
					$out['strings'] += $group['count'];
					$out['chars']   += $group['chars'];
				}
			}
		}
		foreach ( array_chunk( $post_ids, 500 ) as $chunk ) {
			$in = implode( ',', array_map( 'intval', $chunk ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
			$content  = (int) $wpdb->get_var( "SELECT SUM(CHAR_LENGTH(post_title) + CHAR_LENGTH(post_content) + CHAR_LENGTH(post_excerpt)) FROM {$wpdb->posts} WHERE ID IN ({$in})" );
			$builder  = (int) $wpdb->get_var( "SELECT SUM(CHAR_LENGTH(meta_value)) FROM {$wpdb->postmeta} WHERE post_id IN ({$in}) AND meta_key = '_elementor_data'" );
			$seo_meta = (int) $wpdb->get_var( "SELECT SUM(CHAR_LENGTH(meta_value)) FROM {$wpdb->postmeta} WHERE post_id IN ({$in}) AND meta_key IN ('_yoast_wpseo_title','_yoast_wpseo_metadesc','rank_math_title','rank_math_description','_aioseo_title','_aioseo_description')" );
			// phpcs:enable
			// Markup is not sent as text; roughly 45% of HTML and 20% of builder JSON is translatable text.
			$out['chars'] += (int) round( $content * 0.45 + $builder * 0.2 + $seo_meta );
		}
		return $out;
	}
}
