<?php
/**
 * Wires everything together.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Boot on plugins_loaded.
	 */
	public static function boot(): void {
		I18n::init();
		load_plugin_textdomain( 'lingobridge', false, dirname( plugin_basename( LINGOBRIDGE_FILE ) ) . '/languages' );

		Installer::maybe_upgrade();
		Jobs\Scheduler::init();
		add_filter( 'wpml_sync_custom_field_copied_value', array( self::class, 'map_copied_primary_term' ), 10, 4 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		add_filter( 'wpml_pb_is_editing_translation_with_native_editor', array( Wpml\Wpml::class, 'native_while_writing' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML hook.
		add_action( 'rest_api_init', array( Rest\Controller::class, 'register' ) );

		if ( is_admin() ) {
			Admin\Admin::init();
			add_action( 'admin_notices', array( self::class, 'wpml_notice' ) );
		}

		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'lingobridge', Cli\Command::class );
		}

		// New sites in a network get the tables too.
		add_action(
			'wp_initialize_site',
			static function ( $site ) {
				if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
					require_once ABSPATH . 'wp-admin/includes/plugin.php';
				}
				if ( is_plugin_active_for_network( plugin_basename( LINGOBRIDGE_FILE ) ) ) {
					switch_to_blog( (int) $site->blog_id );
					Installer::install();
					restore_current_blog();
				}
			},
			20
		);
	}

	/**
	 * WPML copies "copy" fields from the original on every save. The primary category of Yoast SEO
	 * and Rank Math is such a field, but it holds a term id, which differs per language.
	 *
	 * @param mixed $value     Value WPML is about to copy.
	 * @param mixed $from_post Original post id.
	 * @param mixed $to_post   Translated post id.
	 * @param mixed $meta_key  Meta key.
	 * @return mixed
	 */
	public static function map_copied_primary_term( $value, $from_post, $to_post, $meta_key ) {
		if ( ! is_numeric( $value ) || ! preg_match( '/^(?:_yoast_wpseo|rank_math)_primary_(.+)$/', (string) $meta_key, $m ) || ! taxonomy_exists( $m[1] ) ) {
			return $value;
		}
		$mapped = Wpml\Wpml::translation_id( (int) $value, $m[1], Wpml\Wpml::post_language( (int) $to_post ) );
		return $mapped ? (string) $mapped : $value;
	}

	/**
	 * Notice on our screens when WPML is missing.
	 */
	public static function wpml_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'lingobridge' ) || Wpml\Wpml::is_active() ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Lingobridge needs WPML Multilingual CMS. Install and set up WPML, then come back here.', 'lingobridge' ) . '</p></div>';
	}
}
