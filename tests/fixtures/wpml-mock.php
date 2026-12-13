<?php
/**
 * Test double for WPML: implements the public hooks Lingobridge uses, backed by a table with the
 * same layout as WPML's icl_translations. Used only in integration tests; never shipped.
 *
 * @package Lingobridge\Tests
 */

define( 'ICL_SITEPRESS_VERSION', '4.7.0-mock' );
define( 'WPML_ST_VERSION', '3.3.0-mock' );

/**
 * Mock state.
 */
final class Lingobridge_WPML_Mock {

	/**
	 * Current language.
	 *
	 * @var string
	 */
	public static $current = 'tr';

	/**
	 * Custom field settings.
	 *
	 * @var array<string,int>
	 */
	public static $cf = array( 'translated_note' => 2, 'ignored_field' => 0 );

	/**
	 * Languages.
	 *
	 * @return array
	 */
	public static function languages(): array {
		return array(
			'tr' => array( 'code' => 'tr', 'english_name' => 'Turkish', 'native_name' => 'Türkçe', 'default_locale' => 'tr_TR' ),
			'en' => array( 'code' => 'en', 'english_name' => 'English', 'native_name' => 'English', 'default_locale' => 'en_US' ),
			'de' => array( 'code' => 'de', 'english_name' => 'German', 'native_name' => 'Deutsch', 'default_locale' => 'de_DE' ),
		);
	}

	/**
	 * Table.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'icl_translations';
	}

	/**
	 * Create table.
	 */
	public static function install(): void {
		global $wpdb;
		$t = self::table();
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$t} ( translation_id bigint(20) NOT NULL AUTO_INCREMENT, element_type varchar(60) NOT NULL DEFAULT 'post_post', element_id bigint(20) DEFAULT NULL, trid bigint(20) NOT NULL, language_code varchar(7) NOT NULL, source_language_code varchar(7) DEFAULT NULL, PRIMARY KEY (translation_id), UNIQUE KEY el_type_id (element_type,element_id) )" );
	}

	/**
	 * Row of an element.
	 *
	 * @param int    $id   Element id.
	 * @param string $type Element type.
	 * @return array|null
	 */
	public static function row( int $id, string $type ): ?array {
		global $wpdb;
		$t = self::table();
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE element_id = %d AND element_type = %s", $id, $type ), ARRAY_A );
		return $r ? $r : null;
	}

	/**
	 * Set details.
	 *
	 * @param array $args Args.
	 */
	public static function set( array $args ): void {
		global $wpdb;
		$t    = self::table();
		$trid = $args['trid'];
		if ( ! $trid ) {
			$trid = (int) $wpdb->get_var( "SELECT COALESCE(MAX(trid),0)+1 FROM {$t}" );
		}
		$wpdb->delete( $t, array( 'element_id' => $args['element_id'], 'element_type' => $args['element_type'] ) );
		// One element per language per trid, like WPML.
		$wpdb->delete( $t, array( 'trid' => $trid, 'language_code' => $args['language_code'] ) );
		$wpdb->insert(
			$t,
			array(
				'element_type'         => $args['element_type'],
				'element_id'           => $args['element_id'],
				'trid'                 => $trid,
				'language_code'        => $args['language_code'],
				'source_language_code' => $args['source_language_code'] ?: null,
			)
		);
	}

	/**
	 * Element type and id for wpml_object_id.
	 *
	 * @param int    $id   Object id.
	 * @param string $type Post type or taxonomy.
	 * @return array{0:int,1:string}
	 */
	public static function element( int $id, string $type ): array {
		if ( taxonomy_exists( $type ) ) {
			$term = get_term( $id, $type );
			return array( $term instanceof WP_Term ? (int) $term->term_taxonomy_id : 0, 'tax_' . $type );
		}
		return array( $id, 'post_' . $type );
	}

	/**
	 * Object id of an element translation.
	 *
	 * @param int    $id   Object id.
	 * @param string $type Type.
	 * @param bool   $orig Return original.
	 * @param string $lang Lang.
	 * @return int|null
	 */
	public static function object_id( $id, $type, $orig, $lang ) {
		global $wpdb;
		list( $el, $etype ) = self::element( (int) $id, (string) $type );
		$row                 = self::row( $el, $etype );
		if ( ! $row ) {
			return $orig ? $id : null;
		}
		$t  = self::table();
		$tr = $wpdb->get_var( $wpdb->prepare( "SELECT element_id FROM {$t} WHERE trid = %d AND language_code = %s AND element_type = %s", $row['trid'], $lang, $etype ) );
		if ( ! $tr ) {
			return $orig ? $id : null;
		}
		if ( 0 === strpos( $etype, 'tax_' ) ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id = %d", $tr ) );
		}
		return (int) $tr;
	}
}

Lingobridge_WPML_Mock::install();

add_filter( 'wpml_active_languages', static fn() => Lingobridge_WPML_Mock::languages() );
add_filter( 'wpml_default_language', static fn() => 'tr' );
add_filter( 'wpml_current_language', static fn() => Lingobridge_WPML_Mock::$current );
add_action( 'wpml_switch_language', static function ( $lang ) { Lingobridge_WPML_Mock::$current = $lang ? $lang : 'tr'; } );
add_filter( 'wpml_is_translated_post_type', static fn( $v, $type ) => in_array( $type, array( 'post', 'page', 'elementor_library' ), true ), 10, 2 );
add_filter( 'wpml_is_translated_taxonomy', static fn( $v, $tax ) => in_array( $tax, array( 'category', 'post_tag' ), true ), 10, 2 );
add_filter(
	'wpml_setting',
	static function ( $v, $key ) {
		return 'translation-management' === $key ? array( 'custom_fields_translation' => Lingobridge_WPML_Mock::$cf ) : $v;
	},
	10,
	2
);
add_filter( 'wpml_object_id', array( 'Lingobridge_WPML_Mock', 'object_id' ), 10, 4 );
add_filter(
	'wpml_element_trid',
	static function ( $v, $id, $type ) {
		$row = Lingobridge_WPML_Mock::row( (int) $id, (string) $type );
		return $row ? (int) $row['trid'] : null;
	},
	10,
	3
);
add_action( 'wpml_set_element_language_details', array( 'Lingobridge_WPML_Mock', 'set' ) );
add_filter(
	'wpml_post_language_details',
	static function ( $v, $id ) {
		$type = get_post_type( $id );
		$row  = Lingobridge_WPML_Mock::row( (int) $id, 'post_' . $type );
		return $row ? array( 'language_code' => $row['language_code'] ) : null;
	},
	10,
	2
);
add_filter( 'wpml_permalink', static fn( $url, $lang ) => add_query_arg( 'lang', $lang, $url ), 10, 2 );

// Like WPML: new elements get the current language and a fresh group.
add_action(
	'wp_insert_post',
	static function ( $id, $post ) {
		if ( in_array( $post->post_type, array( 'post', 'page', 'elementor_library', 'nav_menu_item' ), true ) && ! Lingobridge_WPML_Mock::row( (int) $id, 'post_' . $post->post_type ) ) {
			Lingobridge_WPML_Mock::set( array( 'element_id' => $id, 'element_type' => 'post_' . $post->post_type, 'trid' => 0, 'language_code' => Lingobridge_WPML_Mock::$current, 'source_language_code' => null ) );
		}
	},
	10,
	2
);
add_action(
	'created_term',
	static function ( $term_id, $tt_id, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'category', 'post_tag', 'nav_menu' ), true ) && ! Lingobridge_WPML_Mock::row( (int) $tt_id, 'tax_' . $taxonomy ) ) {
			Lingobridge_WPML_Mock::set( array( 'element_id' => $tt_id, 'element_type' => 'tax_' . $taxonomy, 'trid' => 0, 'language_code' => Lingobridge_WPML_Mock::$current, 'source_language_code' => null ) );
		}
	},
	10,
	3
);
add_action(
	'deleted_post',
	static function ( $id, $post ) {
		global $wpdb;
		if ( $post ) {
			$wpdb->delete( Lingobridge_WPML_Mock::table(), array( 'element_id' => $id, 'element_type' => 'post_' . $post->post_type ) );
		}
	},
	10,
	2
);
add_filter(
	'wpml_element_language_details',
	static function ( $v, $args ) {
		$row = Lingobridge_WPML_Mock::row( (int) $args['element_id'], 'post_' . $args['element_type'] );
		return $row ? (object) $row : null;
	},
	10,
	2
);
