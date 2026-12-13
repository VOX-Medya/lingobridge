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
// AIOSEO's table must exist before any test runs: the adapter checks for it once per request,
// so creating it later (in SiteTranslationTest) fails on a fresh database.
$GLOBALS['wpdb']->query( "CREATE TABLE IF NOT EXISTS {$GLOBALS['wpdb']->prefix}aioseo_posts ( id bigint(20) unsigned NOT NULL AUTO_INCREMENT, post_id bigint(20) unsigned NOT NULL, title text, description text, keyphrases longtext, og_title text, og_description text, twitter_title text, twitter_description text, canonical_url text, seo_score int(11) NOT NULL DEFAULT 0, page_analysis longtext, created datetime NOT NULL, updated datetime NOT NULL, PRIMARY KEY (id), KEY post_id (post_id) )" );
require __DIR__ . '/fixtures/FakeProvider.php';
add_filter( 'lingobridge_make_provider', static fn() => new Lingobridge_Fake_Provider() );
wp_set_current_user( 1 );
