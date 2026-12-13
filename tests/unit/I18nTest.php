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

	protected function tearDown(): void {
		delete_option( Settings::OPTION );
		unload_textdomain( 'lingobridge' );
	}

	private function choose( string $locale ): void {
		update_option( Settings::OPTION, array_merge( Settings::all(), array( 'ui_language' => $locale ) ) );
		unload_textdomain( 'lingobridge' );
	}

	public function test_every_bundled_language_has_its_files(): void {
		foreach ( array_keys( I18n::languages() ) as $locale ) {
			if ( 'en_US' === $locale ) {
				continue;
			}
			$base = LINGOBRIDGE_DIR . 'languages/lingobridge-' . $locale;
			$this->assertFileExists( $base . '.po', $locale );
			$this->assertFileExists( $base . '.mo', $locale );
			$this->assertFileExists( $base . '.l10n.php', $locale );
			foreach ( array( 'assets/js/admin.js', 'assets/js/memory.js' ) as $script ) {
				$this->assertFileExists( $base . '-' . md5( $script ) . '.json', $locale . ' ' . $script );
			}
		}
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
		$this->assertFalse( I18n::override_load( false, 'lingobridge', 'x.mo', 'tr_TR' ) );
		$this->assertSame( '', I18n::wrap_attributes() );
		$file = WP_LANG_DIR . '/plugins/lingobridge-tr_TR-' . md5( 'assets/js/admin.js' ) . '.json';
		$this->assertSame( $file, I18n::script_file( $file, 'lingobridge-admin', 'lingobridge' ) );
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
