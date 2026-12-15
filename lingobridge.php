<?php
/**
 * Plugin Name:       Lingobridge – AI Translator for WPML
 * Description:       Translate a finished WordPress site into new languages in one go: content, Elementor, Gutenberg, ACF, Yoast SEO and All in One SEO fields, slugs, categories and menus. Uses your own WPML installation and your own translation API keys.
 * Version:           2.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Mehmet Aksoy
 * Author URI:        https://mehmetaksoy.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lingobridge
 * Domain Path:       /languages
 *
 * @package Lingobridge
 */

defined( 'ABSPATH' ) || exit;

define( 'LINGOBRIDGE_VERSION', '2.0.0' );
define( 'LINGOBRIDGE_DB_VERSION', 1 );
define( 'LINGOBRIDGE_FILE', __FILE__ );
define( 'LINGOBRIDGE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LINGOBRIDGE_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'LINGOBRIDGE_AUTHOR_URL' ) ) {
	/**
	 * Where the author's name links to: the project's page on mehmetaksoy.dev.
	 */
	define( 'LINGOBRIDGE_AUTHOR_URL', 'https://mehmetaksoy.dev/open-source/#lingobridge' );
}

if ( ! defined( 'LINGOBRIDGE_DONATE_URL' ) ) {
	/**
	 * Support page linked from the plugin's own screens. Site owners can set it to an empty
	 * string in wp-config.php to hide every support link and the support banner.
	 */
	define( 'LINGOBRIDGE_DONATE_URL', 'https://buymeacoffee.com/mehmetaksoy' );
}

require_once LINGOBRIDGE_DIR . 'src/Autoloader.php';
\Lingobridge\Autoloader::register( 'Lingobridge\\', LINGOBRIDGE_DIR . 'src/' );

register_activation_hook( __FILE__, array( \Lingobridge\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Lingobridge\Installer::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \Lingobridge\Plugin::class, 'boot' ) );
