<?php
/**
 * Copies non-translated custom fields to the translation.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

/**
 * Copies post meta that adapters do not handle, respecting WPML's "do not translate" setting.
 */
final class MetaCopier {

	/**
	 * Keys never copied.
	 *
	 * @return string[]
	 */
	public static function denylist(): array {
		$keys = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_encloseme', '_pingme', '_thumbnail_id', '_icl_lang_duplicate_of', '_wpml_media_duplicate', '_wpml_media_featured', '_wpml_word_count', '_wpml_location_migration_done', '_last_translation_edit_mode' );
		/**
		 * Filters meta keys that are never copied to translations.
		 *
		 * @param string[] $keys Keys.
		 */
		return (array) apply_filters( 'lingobridge_meta_denylist', $keys );
	}

	/**
	 * Copy meta.
	 *
	 * @param int      $source_id Source post.
	 * @param int      $target_id Target post.
	 * @param string[] $owned     Keys handled by adapters.
	 */
	public static function copy( int $source_id, int $target_id, array $owned ): void {
		$deny = array_flip( array_merge( self::denylist(), $owned ) );
		foreach ( (array) get_post_meta( $source_id ) as $key => $values ) {
			$key = (string) $key;
			if ( isset( $deny[ $key ] ) || 0 === strpos( $key, '_lingobridge_' ) || 0 === strpos( $key, '_wp_translation' ) ) {
				continue;
			}
			$mode = Wpml::custom_field_mode( $key );
			if ( 0 === $mode ) {
				continue; // WPML: do not translate, do not copy.
			}
			if ( 3 === $mode && metadata_exists( 'post', $target_id, $key ) ) {
				continue; // WPML: copy once.
			}
			delete_post_meta( $target_id, $key );
			foreach ( (array) $values as $value ) {
				add_post_meta( $target_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
	}
}
