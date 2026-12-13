<?php
/**
 * Optional debug log.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Writes to the PHP error log only when debug logging is turned on in the settings
 * and WP_DEBUG_LOG is enabled. Never logs content, keys or API answers.
 */
final class Logger {

	/**
	 * Log a line.
	 *
	 * @param string $message Message.
	 */
	public static function log( string $message ): void {
		if ( ! Settings::get( 'debug' ) || ! ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) ) {
			return;
		}
		error_log( '[Lingobridge] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
