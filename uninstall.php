<?php
/**
 * Uninstall: remove plugin data only when the site owner asked for it.
 * Translated posts, terms and menus are never deleted.
 *
 * @package Lingobridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove data of the current site.
 */
function lingobridge_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'lingobridge_settings', array() );
	if ( empty( $settings['delete_data'] ) ) {
		return;
	}

	foreach ( array( 'lingobridge_jobs', 'lingobridge_job_items', 'lingobridge_tm' ) as $table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $wpdb->prefix . $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
	}
	foreach ( array( 'lingobridge_settings', 'lingobridge_secrets', 'lingobridge_db_version', 'lingobridge_completed_jobs', 'lingobridge_runner_lock', 'lingobridge_string_records' ) as $option ) {
		delete_option( $option );
	}
	delete_metadata( 'user', 0, 'lingobridge_donation_dismissed', '', true );
	foreach ( array( '_lingobridge_source_hash', '_lingobridge_target_hash', '_lingobridge_translated_at', '_lingobridge_hash_version', '_lingobridge_kept_fields', '_lingobridge_trial', '_lingobridge_links' ) as $key ) {
		delete_metadata( 'post', 0, $key, '', true );
	}
	delete_metadata( 'term', 0, '_lingobridge_source_hash', '', true );
	wp_clear_scheduled_hook( 'lingobridge_run_jobs' );

	$role = get_role( 'administrator' );
	if ( $role ) {
		$role->remove_cap( 'lingobridge_translate' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $lingobridge_site_id ) {
		switch_to_blog( (int) $lingobridge_site_id );
		lingobridge_uninstall_site();
		restore_current_blog();
	}
} else {
	lingobridge_uninstall_site();
}
