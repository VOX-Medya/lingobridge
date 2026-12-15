<?php
/**
 * Admin menus, screens and assets.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Admin;

use Lingobridge\Installer;
use Lingobridge\Providers\Registry;
use Lingobridge\Secrets;
use Lingobridge\Settings;
use Lingobridge\Translation\Memory;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Lingobridge screens.
 */
final class Admin {

	const SLUG = 'lingobridge';

	/**
	 * Hook in.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LINGOBRIDGE_FILE ), array( self::class, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( self::class, 'row_meta' ), 10, 2 );
		add_action( 'admin_post_lingobridge_clear_memory', array( self::class, 'clear_memory' ) );
	}

	/**
	 * Capability required for the screens.
	 *
	 * @return string
	 */
	public static function cap(): string {
		return current_user_can( Installer::CAPABILITY ) ? Installer::CAPABILITY : 'manage_options';
	}

	/**
	 * Menus.
	 */
	public static function menu(): void {
		add_menu_page( __( 'Lingobridge', 'lingobridge' ), __( 'Lingobridge', 'lingobridge' ), self::cap(), self::SLUG, array( self::class, 'page_wizard' ), self::menu_icon(), 81 );
		add_submenu_page( self::SLUG, __( 'Translate site', 'lingobridge' ), __( 'Translate site', 'lingobridge' ), self::cap(), self::SLUG, array( self::class, 'page_wizard' ) );
		add_submenu_page( self::SLUG, __( 'Translation jobs', 'lingobridge' ), __( 'Jobs & reports', 'lingobridge' ), self::cap(), self::SLUG . '-jobs', array( self::class, 'page_jobs' ) );
		add_submenu_page( self::SLUG, __( 'Translation memory', 'lingobridge' ), __( 'Translation memory', 'lingobridge' ), 'manage_options', self::SLUG . '-memory', array( self::class, 'page_memory' ) );
		add_submenu_page( self::SLUG, __( 'Lingobridge settings', 'lingobridge' ), __( 'Settings', 'lingobridge' ), 'manage_options', self::SLUG . '-settings', array( self::class, 'page_settings' ) );
	}

	/**
	 * Menu icon as a data URI; WordPress recolors it with the admin color scheme.
	 *
	 * @return string
	 */
	private static function menu_icon(): string {
		// MX Icons, "translate" (MIT).
		$svg = file_get_contents( LINGOBRIDGE_DIR . 'assets/menu-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file of this plugin.
		return $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-translation'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Format add_menu_page() asks for.
	}

	/**
	 * Settings registration.
	 */
	public static function register_settings(): void {
		register_setting(
			'lingobridge',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Scripts and styles on our screens only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( string $hook ): void {
		if ( false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		add_action( 'admin_footer', array( Icons::class, 'sprite' ) );
		add_filter( 'admin_body_class', static fn( $classes ) => $classes . ' lingobridge-screen' );
		add_filter( 'admin_footer_text', array( Donation::class, 'footer_text' ) );
		wp_enqueue_style( 'lingobridge-admin', LINGOBRIDGE_URL . 'assets/css/admin.css', array(), LINGOBRIDGE_VERSION );
		wp_enqueue_script( 'lingobridge-admin', LINGOBRIDGE_URL . 'assets/js/admin.js', array( 'wp-api-fetch', 'wp-i18n', 'wp-dom-ready' ), LINGOBRIDGE_VERSION, true );
		wp_set_script_translations( 'lingobridge-admin', 'lingobridge', LINGOBRIDGE_DIR . 'languages' );
		if ( false !== strpos( $hook, '-memory' ) ) {
			wp_enqueue_script( 'lingobridge-memory', LINGOBRIDGE_URL . 'assets/js/memory.js', array( 'wp-api-fetch', 'wp-i18n', 'wp-dom-ready' ), LINGOBRIDGE_VERSION, true );
			wp_set_script_translations( 'lingobridge-memory', 'lingobridge', LINGOBRIDGE_DIR . 'languages' );
		}
		$settings = Settings::all();
		wp_localize_script(
			'lingobridge-admin',
			'lingobridgeAdmin',
			array(
				'jobsUrl'     => admin_url( 'admin.php?page=' . self::SLUG . '-jobs' ),
				'wizardUrl'   => admin_url( 'admin.php?page=' . self::SLUG ),
				'settingsUrl' => admin_url( 'admin.php?page=' . self::SLUG . '-settings' ),
				'defaults'    => array(
					'post_status' => $settings['post_status'],
					'existing'    => $settings['existing'],
					'slug_mode'   => $settings['slug_mode'],
				),
				'donate'      => Donation::payload( get_current_user_id() ),
			)
		);
	}

	/**
	 * Plugins screen action link.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Translate site', 'lingobridge' ) . '</a>' );
		return $links;
	}

	/**
	 * Plugins screen meta row: author link opens in a new tab and follows LINGOBRIDGE_AUTHOR_URL, donation link.
	 *
	 * @param string[] $meta Meta links.
	 * @param string   $file Plugin file.
	 * @return string[]
	 */
	public static function row_meta( array $meta, string $file ): array {
		if ( plugin_basename( LINGOBRIDGE_FILE ) !== $file ) {
			return $meta;
		}
		$author = Donation::author_url();
		foreach ( $meta as $index => $item ) {
			if ( '' !== $author ) {
				$item = (string) preg_replace( '/<a ([^>]*)href="[^"]*"([^>]*)>Mehmet Aksoy<\/a>/', '<a $1href="' . esc_url( $author ) . '"$2>Mehmet Aksoy</a>', (string) $item );
			}
			// WordPress prints the author link without a target.
			$meta[ $index ] = preg_replace( '/<a (?![^>]*\btarget=)(?![^>]*\bclass="[^"]*thickbox)([^>]*\bhref="https?:\/\/[^"]*")/', '<a target="_blank" rel="noopener noreferrer" $1', $item );
		}
		if ( '' !== Donation::url() ) {
			$meta[] = '<a href="' . esc_url( Donation::url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support the project', 'lingobridge' ) . ' ♥</a>';
		}
		return $meta;
	}

	/**
	 * Title, introduction and navigation shared by all screens.
	 *
	 * @param string $current Slug of the current screen.
	 * @param string $title   Title.
	 * @param string $lead    Introduction.
	 */
	public static function header( string $current, string $title, string $lead ): void {
		$tabs = array(
			self::SLUG               => array( 'rocket', __( 'Translate site', 'lingobridge' ) ),
			self::SLUG . '-jobs'     => array( 'jobs', __( 'Jobs & reports', 'lingobridge' ) ),
			self::SLUG . '-memory'   => array( 'memory', __( 'Memory', 'lingobridge' ) ),
			self::SLUG . '-settings' => array( 'settings', __( 'Settings', 'lingobridge' ) ),
		);
		if ( ! current_user_can( 'manage_options' ) ) {
			unset( $tabs[ self::SLUG . '-settings' ], $tabs[ self::SLUG . '-memory' ] );
		}
		?>
		<header class="lb-header">
			<div class="lb-header__title">
				<?php Icons::tile( 'brand', 'iris' ); ?>
				<div>
					<h1><?php echo esc_html( $title ); ?></h1>
					<p class="lb-lead"><?php echo esc_html( $lead ); ?></p>
				</div>
			</div>
			<nav class="lb-tabs" aria-label="<?php esc_attr_e( 'Lingobridge', 'lingobridge' ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<a class="lb-tab" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>>
						<?php Icons::render( $tab[0] ); ?>
						<span><?php echo esc_html( $tab[1] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
		</header>
		<hr class="wp-header-end" />
		<?php
	}

	/**
	 * Wizard screen.
	 */
	public static function page_wizard(): void {
		?>
		<div class="wrap lingobridge-wrap"<?php echo \Lingobridge\I18n::wrap_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>>
			<?php self::header( self::SLUG, __( 'Translate your site', 'lingobridge' ), __( 'Choose languages, try one page, then let the whole site translate in the background.', 'lingobridge' ) ); ?>
			<div id="lingobridge-wizard" class="lingobridge-app"><?php self::loading(); ?></div>
			<noscript><p><?php esc_html_e( 'This screen needs JavaScript.', 'lingobridge' ); ?></p></noscript>
		</div>
		<?php
	}

	/**
	 * Jobs screen.
	 */
	public static function page_jobs(): void {
		?>
		<div class="wrap lingobridge-wrap"<?php echo \Lingobridge\I18n::wrap_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>>
			<?php self::header( self::SLUG . '-jobs', __( 'Translation jobs', 'lingobridge' ), __( 'Follow running translations, check every item and publish finished drafts.', 'lingobridge' ) ); ?>
			<div id="lingobridge-jobs" class="lingobridge-app"><?php self::loading(); ?></div>
			<?php Donation::render(); ?>
		</div>
		<?php
	}

	/**
	 * Translation memory screen.
	 */
	public static function page_memory(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap lingobridge-wrap"<?php echo \Lingobridge\I18n::wrap_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>>
			<?php self::header( self::SLUG . '-memory', __( 'Translation memory', 'lingobridge' ), __( 'Every text the translation service returned is kept here and reused. Fix a wording once and later translations use it.', 'lingobridge' ) ); ?>
			<div id="lingobridge-memory" class="lingobridge-app"><?php self::loading(); ?></div>
			<noscript><p><?php esc_html_e( 'This screen needs JavaScript.', 'lingobridge' ); ?></p></noscript>
		</div>
		<?php
	}

	/**
	 * Placeholder shown until the script has drawn the screen.
	 */
	private static function loading(): void {
		?>
		<div class="lb-card lb-loading" role="status">
			<span class="lb-skeleton"></span><span class="lb-skeleton"></span><span class="lb-skeleton"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Loading…', 'lingobridge' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Settings screen.
	 */
	public static function page_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = Settings::all();
		$defs = Registry::definitions();
		$name = Settings::OPTION;
		require LINGOBRIDGE_DIR . 'views/settings.php';
	}

	/**
	 * Empty the translation memory.
	 */
	public static function clear_memory(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'lingobridge' ), 403 );
		}
		check_admin_referer( 'lingobridge_clear_memory' );
		Memory::clear();
		wp_safe_redirect( add_query_arg( 'lingobridge_cleared', '1', admin_url( 'admin.php?page=' . self::SLUG . '-settings' ) ) );
		exit;
	}

	/**
	 * Key field description for a provider.
	 *
	 * @param string $provider Provider id.
	 * @return string
	 */
	public static function key_status( string $provider ): string {
		if ( Secrets::from_constant( $provider ) ) {
			return __( 'Set in wp-config.php', 'lingobridge' );
		}
		$hint = Secrets::hint( $provider );
		/* translators: %s: last characters of the key */
		return '' !== $hint ? sprintf( __( 'Saved (%s). Leave empty to keep it.', 'lingobridge' ), $hint ) : __( 'Not set', 'lingobridge' );
	}
}
