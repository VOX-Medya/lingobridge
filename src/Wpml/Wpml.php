<?php
/**
 * The only place that talks to WPML.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- These are WPML's own public hooks.

/**
 * WPML compatibility layer. Uses WPML's public hooks; the few reads that need WPML's
 * translation table are kept here so they can be adapted to new WPML versions in one place.
 */
final class Wpml {

	/**
	 * True while this plugin saves a translation.
	 *
	 * @var bool
	 */
	public static $writing = false;

	/**
	 * Tell WPML that a translation is kept up to date outside its own translation editor.
	 *
	 * WPML's page builder integration (active with String Translation) otherwise rebuilds the
	 * Elementor data of a translation from the original and its own string translations whenever
	 * the original is saved or links are adjusted. Those string translations are empty, so the
	 * original text would come back. Translations marked this way are left alone by WPML, the same
	 * as translations edited with the WordPress editor.
	 *
	 * @param int $post_id Translated post id.
	 */
	public static function keep_as_written( int $post_id ): void {
		$mark = array( 'WPML_PB_Last_Translation_Edit_Mode', 'set_native_editor' );
		if ( is_callable( $mark ) ) {
			call_user_func( $mark, $post_id );
		}
	}

	/**
	 * While this plugin saves a translation, WPML records it as edited with the WordPress editor.
	 *
	 * @param mixed $is_native Value from WPML.
	 * @return bool
	 */
	public static function native_while_writing( $is_native ): bool {
		return self::$writing || (bool) $is_native;
	}

	/**
	 * Whether WPML Multilingual CMS is active and configured.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		return defined( 'ICL_SITEPRESS_VERSION' ) && has_filter( 'wpml_active_languages' );
	}

	/**
	 * Whether WPML's own setup wizard was finished.
	 *
	 * @return bool
	 */
	public static function is_set_up(): bool {
		return false !== apply_filters( 'wpml_setting', true, 'setup_complete' ) && '' !== self::default_language();
	}

	/**
	 * WPML version or empty.
	 *
	 * @return string
	 */
	public static function version(): string {
		return defined( 'ICL_SITEPRESS_VERSION' ) ? (string) ICL_SITEPRESS_VERSION : '';
	}

	/**
	 * Active languages.
	 *
	 * @return array<string,array{code:string,english_name:string,native_name:string,locale:string}>
	 */
	public static function languages(): array {
		$raw = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		$out = array();
		foreach ( (array) $raw as $code => $lang ) {
			if ( ! is_array( $lang ) ) {
				continue;
			}
			$code         = (string) ( $lang['code'] ?? $lang['language_code'] ?? $code );
			$out[ $code ] = array(
				'code'         => $code,
				'english_name' => (string) ( $lang['english_name'] ?? $lang['translated_name'] ?? $code ),
				'native_name'  => (string) ( $lang['native_name'] ?? $code ),
				'locale'       => (string) ( $lang['default_locale'] ?? '' ),
			);
		}
		return $out;
	}

	/**
	 * Default language code.
	 *
	 * @return string
	 */
	public static function default_language(): string {
		return (string) apply_filters( 'wpml_default_language', '' );
	}

	/**
	 * English name of a language.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function language_name( string $code ): string {
		// wpml_active_languages returns names in the language of the site ("İngilizce").
		global $sitepress;
		if ( is_object( $sitepress ) && method_exists( $sitepress, 'get_language_details' ) ) {
			$details = $sitepress->get_language_details( $code );
			if ( is_array( $details ) && ! empty( $details['english_name'] ) ) {
				return (string) $details['english_name'];
			}
		}
		$langs = self::languages();
		return $langs[ $code ]['english_name'] ?? $code;
	}

	/**
	 * WPML element type of a post.
	 *
	 * @param string $post_type Post type.
	 * @return string
	 */
	public static function post_element_type( string $post_type ): string {
		return 'post_' . $post_type;
	}

	/**
	 * WPML element type of a taxonomy term.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	public static function term_element_type( string $taxonomy ): string {
		return 'tax_' . $taxonomy;
	}

	/**
	 * Language of a post.
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public static function post_language( int $post_id ): string {
		$details = apply_filters( 'wpml_post_language_details', null, $post_id );
		if ( is_array( $details ) && ! empty( $details['language_code'] ) ) {
			return (string) $details['language_code'];
		}
		return self::default_language();
	}

	/**
	 * The original of a post when the given post is itself a translation.
	 *
	 * @param int $post_id Post id.
	 * @return int Original post id (the same id for originals).
	 */
	public static function original_post( int $post_id ): int {
		$type    = (string) get_post_type( $post_id );
		$details = apply_filters(
			'wpml_element_language_details',
			null,
			array(
				'element_id'   => $post_id,
				'element_type' => $type,
			)
		);
		if ( is_object( $details ) && ! empty( $details->source_language_code ) ) {
			$original = (int) apply_filters( 'wpml_object_id', $post_id, $type, true, (string) $details->source_language_code );
			return $original > 0 ? $original : $post_id;
		}
		return $post_id;
	}

	/**
	 * Translation of an object in a language, or 0.
	 *
	 * @param int    $id   Object id (post id or term id).
	 * @param string $type Post type or taxonomy.
	 * @param string $lang Language.
	 * @return int
	 */
	public static function translation_id( int $id, string $type, string $lang ): int {
		$found = apply_filters( 'wpml_object_id', $id, $type, false, $lang );
		$found = (int) $found;
		return ( $found > 0 && $found !== $id ) ? $found : 0;
	}

	/**
	 * Translation group id.
	 *
	 * @param int    $element_id   Post id, or term_taxonomy_id for terms.
	 * @param string $element_type Element type (post_page, tax_category...).
	 * @return int
	 */
	public static function trid( int $element_id, string $element_type ): int {
		return (int) apply_filters( 'wpml_element_trid', null, $element_id, $element_type );
	}

	/**
	 * Attach an element to a translation group in a language.
	 *
	 * @param int    $element_id   Post id or term_taxonomy_id.
	 * @param string $element_type Element type.
	 * @param int    $trid         Group id of the source.
	 * @param string $lang         Target language.
	 * @param string $source_lang  Source language.
	 */
	public static function set_language( int $element_id, string $element_type, int $trid, string $lang, string $source_lang ): void {
		do_action(
			'wpml_set_element_language_details',
			array(
				'element_id'           => $element_id,
				'element_type'         => $element_type,
				'trid'                 => $trid ? $trid : false,
				'language_code'        => $lang,
				'source_language_code' => $source_lang,
			)
		);
	}

	/**
	 * Post types that WPML translates.
	 *
	 * @return string[]
	 */
	public static function translatable_post_types(): array {
		$types = array();
		foreach ( get_post_types( array(), 'names' ) as $type ) {
			if ( in_array( $type, array( 'attachment', 'product_variation', 'revision', 'nav_menu_item', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_global_styles', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_font_family', 'wp_font_face' ), true ) ) {
				continue;
			}
			if ( apply_filters( 'wpml_is_translated_post_type', false, $type ) ) {
				$types[] = $type;
			}
		}
		return $types;
	}

	/**
	 * Taxonomies that WPML translates.
	 *
	 * @return string[]
	 */
	public static function translatable_taxonomies(): array {
		$taxes = array();
		foreach ( get_taxonomies( array(), 'names' ) as $tax ) {
			if ( in_array( $tax, array( 'nav_menu', 'link_category', 'post_format', 'wp_theme', 'wp_template_part_area', 'translation_priority' ), true ) ) {
				continue;
			}
			if ( apply_filters( 'wpml_is_translated_taxonomy', false, $tax ) ) {
				$taxes[] = $tax;
			}
		}
		return $taxes;
	}

	/**
	 * WPML preference for a custom field: 0 do not translate, 1 copy, 2 translate, 3 copy once, null not configured.
	 *
	 * @param string $meta_key Meta key.
	 * @return int|null
	 */
	public static function custom_field_mode( string $meta_key ): ?int {
		static $map = null;
		if ( null === $map ) {
			$tm  = apply_filters( 'wpml_setting', array(), 'translation-management' );
			$map = is_array( $tm ) && isset( $tm['custom_fields_translation'] ) && is_array( $tm['custom_fields_translation'] ) ? $tm['custom_fields_translation'] : array();
		}
		return array_key_exists( $meta_key, $map ) ? (int) $map[ $meta_key ] : null;
	}

	/**
	 * Translations table, or empty when not available.
	 *
	 * @return string
	 */
	private static function table(): string {
		global $wpdb;
		static $exists = null;
		$table         = $wpdb->prefix . 'icl_translations';
		if ( null === $exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table );
		}
		return $exists ? $table : '';
	}

	/**
	 * Original posts (not translations) of the given types in a language.
	 *
	 * @param string[] $post_types Post types.
	 * @param string[] $statuses   Post statuses.
	 * @param string   $lang       Source language.
	 * @return array<int,array{id:int,parent:int,type:string}>
	 */
	public static function source_posts( array $post_types, array $statuses, string $lang ): array {
		global $wpdb;
		$table = self::table();
		if ( '' === $table || empty( $post_types ) || empty( $statuses ) ) {
			return array();
		}
		$types_in  = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		$status_in = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$elements  = array_map( array( self::class, 'post_element_type' ), $post_types );
		$elem_in   = implode( ',', array_fill( 0, count( $elements ), '%s' ) );
		$args      = array_merge( $post_types, $statuses, $elements, array( $lang ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery -- Table names come from $wpdb; all values are placeholders.
		// Element types are compared with literals only: WPML's table may use another collation than core tables.
		$sql  = "SELECT p.ID, p.post_parent, p.post_type, t.element_type FROM {$wpdb->posts} p
			INNER JOIN {$table} t ON t.element_id = p.ID
			WHERE p.post_type IN ({$types_in}) AND p.post_status IN ({$status_in}) AND t.element_type IN ({$elem_in})
			AND t.language_code = %s AND t.source_language_code IS NULL
			ORDER BY p.menu_order ASC, p.ID ASC";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( 'post_' . $row['post_type'] !== $row['element_type'] ) {
				continue;
			}
			$out[] = array(
				'id'     => (int) $row['ID'],
				'parent' => (int) $row['post_parent'],
				'type'   => (string) $row['post_type'],
			);
		}
		return $out;
	}

	/**
	 * Original terms of the given taxonomies in a language.
	 *
	 * @param string[] $taxonomies Taxonomies.
	 * @param string   $lang       Source language.
	 * @return array<int,array{id:int,parent:int,taxonomy:string}>
	 */
	public static function source_terms( array $taxonomies, string $lang ): array {
		global $wpdb;
		$table = self::table();
		if ( '' === $table || empty( $taxonomies ) ) {
			return array();
		}
		$tax_in   = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );
		$elements = array_map( array( self::class, 'term_element_type' ), $taxonomies );
		$elem_in  = implode( ',', array_fill( 0, count( $elements ), '%s' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery -- Table names come from $wpdb; all values are placeholders.
		$sql  = "SELECT tt.term_id, tt.parent, tt.taxonomy, t.element_type FROM {$wpdb->term_taxonomy} tt
			INNER JOIN {$table} t ON t.element_id = tt.term_taxonomy_id
			WHERE tt.taxonomy IN ({$tax_in}) AND t.element_type IN ({$elem_in}) AND t.language_code = %s AND t.source_language_code IS NULL
			ORDER BY tt.term_id ASC";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $taxonomies, $elements, array( $lang ) ) ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( 'tax_' . $row['taxonomy'] !== $row['element_type'] ) {
				continue;
			}
			$out[] = array(
				'id'       => (int) $row['term_id'],
				'parent'   => (int) $row['parent'],
				'taxonomy' => (string) $row['taxonomy'],
			);
		}
		return $out;
	}

	/**
	 * Run a callback with WPML switched to a language, then switch back.
	 *
	 * @param string   $lang     Language.
	 * @param callable $callback Callback.
	 * @return mixed
	 */
	public static function in_language( string $lang, callable $callback ) {
		$current = apply_filters( 'wpml_current_language', null );
		do_action( 'wpml_switch_language', $lang );
		try {
			return $callback();
		} finally {
			do_action( 'wpml_switch_language', $current );
		}
	}

	/**
	 * Whether a plugin integration WPML needs is present.
	 *
	 * @return array<string,bool>
	 */
	public static function addons(): array {
		return array(
			'string_translation' => defined( 'WPML_ST_VERSION' ),
			'media_translation'  => defined( 'WPML_MEDIA_VERSION' ),
			'yoast_multilingual' => defined( 'WPSEOML_VERSION' ) || class_exists( 'WPML\\WPSEO\\Loaders' ) || function_exists( 'wpml_wpseo_loader' ),
		);
	}
}
