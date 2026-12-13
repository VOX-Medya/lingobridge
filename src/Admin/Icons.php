<?php
/**
 * Icons for the plugin's screens (MX Icons, MIT).
 *
 * @package Lingobridge
 */

namespace Lingobridge\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Prints icons from the local sprite in views/icons.php. Nothing is loaded from another server.
 */
final class Icons {

	/**
	 * Print an icon. It is decoration: the text next to it carries the meaning.
	 *
	 * @param string $name Icon name, see views/icons.php.
	 */
	public static function render( string $name ): void {
		printf( '<svg class="lb-icon" aria-hidden="true" focusable="false"><use href="#lingobridge-i-%s"></use></svg>', esc_attr( $name ) );
	}

	/**
	 * Print an icon on a pastel tile.
	 *
	 * @param string $name Icon name.
	 * @param string $tone sky | mint | peach | butter | rose | lilac | iris | aqua.
	 */
	public static function tile( string $name, string $tone ): void {
		printf( '<span class="lb-tile lb-tone-%s">', esc_attr( $tone ) );
		self::render( $name );
		echo '</span>';
	}

	/**
	 * Print the sprite once per page.
	 */
	public static function sprite(): void {
		require LINGOBRIDGE_DIR . 'views/icons.php';
	}
}
