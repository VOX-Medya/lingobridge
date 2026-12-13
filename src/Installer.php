<?php
/**
 * Activation, upgrades and database tables.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Creates tables and capabilities.
 */
final class Installer {

	const CAPABILITY = 'lingobridge_translate';

	/**
	 * Activation hook.
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function activate( $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::install();
				restore_current_blog();
			}
			return;
		}
		self::install();
	}

	/**
	 * Deactivation hook.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Jobs\Scheduler::HOOK );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( Jobs\Scheduler::HOOK );
		}
	}

	/**
	 * Run upgrades when the stored schema version is old.
	 */
	public static function maybe_upgrade(): void {
		if ( (int) get_option( 'lingobridge_db_version', 0 ) < LINGOBRIDGE_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Create or update tables and capabilities.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$jobs    = $wpdb->prefix . 'lingobridge_jobs';
		$items   = $wpdb->prefix . 'lingobridge_job_items';
		$tm      = $wpdb->prefix . 'lingobridge_tm';

		dbDelta(
			"CREATE TABLE {$jobs} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				status varchar(20) NOT NULL DEFAULT 'running',
				source_lang varchar(20) NOT NULL DEFAULT '',
				langs varchar(255) NOT NULL DEFAULT '',
				options longtext NULL,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				message text NULL,
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				finished_at datetime NULL,
				PRIMARY KEY  (id),
				KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$items} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				job_id bigint(20) unsigned NOT NULL,
				phase tinyint(3) unsigned NOT NULL DEFAULT 2,
				sort int(11) NOT NULL DEFAULT 0,
				object_type varchar(20) NOT NULL,
				object_id bigint(20) unsigned NOT NULL,
				object_sub varchar(64) NOT NULL DEFAULT '',
				lang varchar(20) NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'pending',
				attempts smallint(5) unsigned NOT NULL DEFAULT 0,
				available_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				lock_token varchar(40) NOT NULL DEFAULT '',
				locked_until datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				result_id bigint(20) unsigned NOT NULL DEFAULT 0,
				message text NULL,
				updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				UNIQUE KEY job_object (job_id,object_type,object_id,lang),
				KEY job_status (job_id,status,phase,sort)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$tm} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				hash char(64) NOT NULL,
				source_lang varchar(20) NOT NULL DEFAULT '',
				target_lang varchar(20) NOT NULL DEFAULT '',
				source_text longtext NOT NULL,
				target_text longtext NOT NULL,
				provider varchar(40) NOT NULL DEFAULT '',
				created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				PRIMARY KEY  (id),
				UNIQUE KEY hash (hash),
				KEY langs (source_lang,target_lang)
			) {$charset};"
		);

		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( self::CAPABILITY ) ) {
			$admin->add_cap( self::CAPABILITY );
		}

		update_option( 'lingobridge_db_version', LINGOBRIDGE_DB_VERSION );
	}
}
