<?php
/**
 * Interface language choice.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\I18n;
use Lingobridge\Settings;

/**
 * Tests for the plugin language setting.
 */
class I18nTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Temporary language pack files created by this test.
	 *
	 * @var string[]
	 */
	private $pack_files = array();

	protected function tearDown(): void {
		remove_filter( 'lingobridge_interface_languages', array( $this, 'add_test_locale' ) );
		delete_option( Settings::OPTION );
		unload_textdomain( 'lingobridge' );
		foreach ( $this->pack_files as $file ) {
			wp_delete_file( $file );
		}
	}

	/**
	 * Offers a locale that has no bundled translation.
	 *
	 * @param array $languages Installed languages.
	 * @return array
	 */
	public function add_test_locale( array $languages ): array {
		$languages['xx_XX'] = 'Test';
		return $languages;
	}

	/**
	 * Installs a temporary copy of a Turkish translation.
	 *
	 * @param string $locale Destination locale.
	 * @param string $suffix File suffix including the extension.
	 * @return string
	 */
	private function install_pack_file( string $locale, string $suffix ): string {
		$this->assertTrue( wp_mkdir_p( WP_LANG_DIR . '/plugins' ) );
		$file = WP_LANG_DIR . '/plugins/lingobridge-' . $locale . $suffix;
		$this->assertFileDoesNotExist( $file );
		$this->assertTrue( copy( LINGOBRIDGE_DIR . 'languages/lingobridge-tr_TR' . $suffix, $file ) );
		$this->pack_files[] = $file;
		return $file;
	}

	private function choose( string $locale ): void {
		update_option( Settings::OPTION, array_merge( Settings::all(), array( 'ui_language' => $locale ) ) );
		unload_textdomain( 'lingobridge' );
	}

	public function test_every_bundled_language_has_its_files(): void {
		foreach ( array( 'tr_TR', 'de_DE', 'fr_FR', 'es_ES', 'it_IT', 'pt_BR', 'ru_RU', 'ar' ) as $locale ) {
			$base = LINGOBRIDGE_DIR . 'languages/lingobridge-' . $locale;
			$this->assertFileExists( $base . '.po', $locale );
			$this->assertFileExists( $base . '.mo', $locale );
			$this->assertFileExists( $base . '.l10n.php', $locale );
			foreach ( array( 'assets/js/admin.js', 'assets/js/memory.js' ) as $script ) {
				$this->assertFileExists( $base . '-' . md5( $script ) . '.json', $locale . ' ' . $script );
			}
		}
	}

	/**
	 * A filtered locale can load entirely from a site language pack.
	 */
	public function test_chosen_language_loads_from_site_pack(): void {
		$this->install_pack_file( 'xx_XX', '.mo' );
		$this->install_pack_file( 'xx_XX', '.l10n.php' );
		add_filter( 'lingobridge_interface_languages', array( $this, 'add_test_locale' ) );
		$this->choose( 'xx_XX' );
		I18n::load_chosen();
		$this->assertSame( 'Sitenizi çevirin', __( 'Translate your site', 'lingobridge' ) );
	}

	/**
	 * Exercise the pre-filter list with a missing candidate without moving bundled files.
	 */
	public function test_languages_drop_missing_files_and_accept_php_only_packs(): void {
		$method = new ReflectionMethod( I18n::class, 'installed_languages' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}
		$candidates = $this->add_test_locale( I18n::languages() );
		$this->assertArrayNotHasKey( 'xx_XX', $method->invoke( null, $candidates ) );
		$this->install_pack_file( 'xx_XX', '.l10n.php' );
		$this->assertArrayHasKey( 'xx_XX', $method->invoke( null, $candidates ) );
	}

	/**
	 * A language pack from translate.wordpress.org for a language not in the list can be chosen.
	 */
	public function test_installed_pack_of_another_language_can_be_chosen(): void {
		$this->install_pack_file( 'nl_NL', '.l10n.php' );
		$this->assertArrayHasKey( 'nl_NL', I18n::languages() );
		$this->assertSame( 'nl_NL', Settings::sanitize( array( 'ui_language' => 'nl_NL' ) )['ui_language'] );
	}

	public function test_sanitize_keeps_only_known_languages(): void {
		$this->assertSame( 'de_DE', Settings::sanitize( array( 'ui_language' => 'de_DE' ) )['ui_language'] );
		$this->assertSame( '', Settings::sanitize( array( 'ui_language' => 'xx_YY' ) )['ui_language'] );
		$this->assertSame( '', Settings::sanitize( array( 'ui_language' => '' ) )['ui_language'] );
		$this->assertSame( '', Settings::defaults()['ui_language'] );
	}

	public function test_chosen_language_is_loaded_on_an_english_site(): void {
		$this->choose( 'tr_TR' );
		I18n::load_chosen();
		$this->assertSame( 'Sitenizi çevirin', __( 'Translate your site', 'lingobridge' ) );
	}

	public function test_requested_file_is_replaced_by_the_chosen_language(): void {
		$this->choose( 'de_DE' );
		load_textdomain( 'lingobridge', WP_LANG_DIR . '/plugins/lingobridge-tr_TR.mo', 'tr_TR' );
		$this->assertNotSame( 'Translate your site', __( 'Translate your site', 'lingobridge' ) );
		$this->assertNotSame( 'Sitenizi çevirin', __( 'Translate your site', 'lingobridge' ) );
	}

	public function test_english_shows_the_original_strings(): void {
		$this->choose( 'en_US' );
		$this->assertTrue( I18n::override_load( false, 'lingobridge', LINGOBRIDGE_DIR . 'languages/lingobridge-tr_TR.mo', 'tr_TR' ) );
		I18n::load_chosen();
		$this->assertSame( 'Translate your site', __( 'Translate your site', 'lingobridge' ) );
	}

	public function test_other_domains_are_left_alone(): void {
		$this->choose( 'tr_TR' );
		$this->assertFalse( I18n::override_load( false, 'default', 'x.mo', 'tr_TR' ) );
		$this->assertSame( 'x.json', I18n::script_file( 'x.json', 'other', 'other' ) );
	}

	public function test_following_wordpress_changes_nothing(): void {
		$this->choose( '' );
		$pack = $this->install_pack_file( 'xx_XX', '.mo' );
		$this->assertFalse( I18n::override_load( false, 'lingobridge', $pack, 'tr_TR' ) );
		$this->assertSame( '', I18n::wrap_attributes() );
		$file = WP_LANG_DIR . '/plugins/lingobridge-tr_TR-' . md5( 'assets/js/admin.js' ) . '.json';
		$this->assertSame( $file, I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );
	}

	/**
	 * A missing pack falls back to the requested bundled locale.
	 */
	public function test_follow_wordpress_loads_bundled_translation_for_missing_pack(): void {
		$this->choose( '' );
		$missing = WP_LANG_DIR . '/plugins/lingobridge-missing-tr_TR.mo';
		$this->assertTrue( I18n::override_load( false, 'lingobridge', $missing, 'tr_TR' ) );
		$this->assertSame( 'Sitenizi çevirin', __( 'Translate your site', 'lingobridge' ) );
	}

	/**
	 * Site JSON takes precedence; a chosen language without a JSON file gets no other language's strings.
	 */
	public function test_script_prefers_pack_and_preserves_original_on_miss(): void {
		$this->choose( 'tr_TR' );
		$suffix = '-' . md5( 'assets/js/admin.js' ) . '.json';
		$pack   = $this->install_pack_file( 'tr_TR', $suffix );
		$file   = LINGOBRIDGE_DIR . 'languages/lingobridge-de_DE' . $suffix;
		$this->assertSame( $pack, I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );

		add_filter( 'lingobridge_interface_languages', array( $this, 'add_test_locale' ) );
		$this->choose( 'xx_XX' );
		$this->assertFalse( I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );
		$this->assertFalse( I18n::script_file( $file . $suffix, 'lingobridge-admin', 'lingobridge' ) );
	}

	/**
	 * Following WordPress on a site without a language pack: the plugin's own file is loaded on init.
	 */
	public function test_follow_wordpress_loads_bundled_translation_on_init(): void {
		$this->choose( '' );
		$switch = static fn() => 'tr_TR';
		add_filter( 'pre_determine_locale', $switch );
		try {
			I18n::load_chosen();
		} finally {
			remove_filter( 'pre_determine_locale', $switch );
		}
		$this->assertSame( 'Sitenizi çevirin', __( 'Translate your site', 'lingobridge' ) );
	}

	public function test_script_translations_follow_the_choice(): void {
		$this->choose( 'ar' );
		$md5  = md5( 'assets/js/admin.js' );
		$file = WP_LANG_DIR . '/plugins/lingobridge-en_US-' . $md5 . '.json';
		$this->assertSame( LINGOBRIDGE_DIR . 'languages/lingobridge-ar-' . $md5 . '.json', I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );
		$this->assertFalse( I18n::script_file( LINGOBRIDGE_DIR . 'languages/lingobridge-en_US-lingobridge-admin.json', 'lingobridge-admin', 'lingobridge' ) );

		$this->choose( 'en_US' );
		$this->assertFalse( I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );
	}

	public function test_right_to_left_languages_get_dir_rtl(): void {
		$this->choose( 'ar' );
		$this->assertSame( ' lang="ar" dir="rtl"', I18n::wrap_attributes() );
		$this->choose( 'pt_BR' );
		$this->assertSame( ' lang="pt-BR" dir="ltr"', I18n::wrap_attributes() );
	}

	public function test_settings_screen_offers_the_languages(): void {
		$this->choose( 'fr_FR' );
		ob_start();
		$s    = Settings::all();
		$defs = \Lingobridge\Providers\Registry::definitions();
		$name = Settings::OPTION;
		include LINGOBRIDGE_DIR . 'views/settings.php';
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'id="lingobridge-ui-language"', $html );
		$this->assertMatchesRegularExpression( '/<option value="fr_FR" lang="fr-FR"\s+selected/', $html );
		$this->assertStringContainsString( 'العربية', $html );
		$this->assertStringContainsString( 'lang="fr-FR" dir="ltr"', $html );
	}
}
