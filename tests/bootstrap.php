<?php
/**
 * Test bootstrap: loads a real WordPress install (path in LINGOBRIDGE_WP_DIR) with the WPML test double.
 *
 * @package Lingobridge\Tests
 */

$wp_dir = getenv( 'LINGOBRIDGE_WP_DIR' ) ?: '/home/user/wpsite';
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['SERVER_NAME'] = 'example.test';
$_SERVER['REQUEST_URI'] = '/';

require $wp_dir . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_plugin_active( 'lingobridge/lingobridge.php' ) ) {
	activate_plugin( 'lingobridge/lingobridge.php' );
	if ( ! class_exists( '\Lingobridge\Plugin' ) ) {
		require WP_PLUGIN_DIR . '/lingobridge/lingobridge.php';
	}
	// plugins_loaded is over when the plugin was activated just now.
	if ( ! has_action( 'rest_api_init', array( \Lingobridge\Rest\Controller::class, 'register' ) ) ) {
		\Lingobridge\Plugin::boot();
	}
}
\Lingobridge\Installer::install();
require __DIR__ . '/fixtures/FakeProvider.php';
add_filter( 'lingobridge_make_provider', static fn() => new Lingobridge_Fake_Provider() );
wp_set_current_user( 1 );
