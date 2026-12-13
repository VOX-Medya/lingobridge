<?php
/**
 * Minimal PSR-4 autoloader.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Loads classes of one namespace prefix from one folder.
 */
final class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @param string $prefix Namespace prefix with trailing backslash.
	 * @param string $dir    Base directory with trailing slash.
	 */
	public static function register( string $prefix, string $dir ): void {
		spl_autoload_register(
			static function ( string $class_name ) use ( $prefix, $dir ): void {
				if ( 0 !== strpos( $class_name, $prefix ) ) {
					return;
				}
				$relative = substr( $class_name, strlen( $prefix ) );
				$file     = $dir . str_replace( '\\', '/', $relative ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		);
	}
}
