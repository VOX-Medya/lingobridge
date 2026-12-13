<?php
/**
 * Interface language of the plugin's own screens.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Lets the site choose the language of Lingobridge's screens independently of the WordPress
 * language. With no choice the plugin follows WordPress (the user's profile language), as usual.
 */
final class I18n {

	const DOMAIN = 'lingobridge';

	/**
	 * Locales of right-to-left languages among the bundled ones and common others.
	 */
	const RTL = array( 'ar', 'he_IL', 'fa_IR', 'ur', 'ckb', 'ug_CN' );

	/**
	 * Guard against our own load_textdomain() call.
	 *
	 * @var bool
	 */
	private static $loading = false;

	/**
	 * Bundled interface languages, locale => name in that language. Names are not translated on purpose:
	 * people look for their own language written in their own language.
	 *
	 * @return array<string,string>
	 */
	public static function languages(): array {
		$languages = array(
			'en_US' => 'English',
			'tr_TR' => 'Türkçe',
			'de_DE' => 'Deutsch',
			'fr_FR' => 'Français',
			'es_ES' => 'Español',
			'it_IT' => 'Italiano',
			'pt_BR' => 'Português (Brasil)',
			'ru_RU' => 'Русский',
			'ar'    => 'العربية',
		);

		/**
		 * Filters the interface languages offered on the settings screen.
		 * A locale added here needs languages/lingobridge-{locale}.mo (or .l10n.php) and its JSON files.
		 *
		 * @param array<string,string> $languages Locale => name in that language.
		 */
		$filtered = apply_filters( 'lingobridge_interface_languages', $languages );
		return is_array( $filtered ) ? $filtered : $languages;
	}

	/**
	 * Hooks. Runs before any of our strings are translated.
	 */
	public static function init(): void {
		add_filter( 'override_load_textdomain', array( self::class, 'override_load' ), 10, 4 );
		add_filter( 'load_script_translation_file', array( self::class, 'script_file' ), 10, 3 );
		// WordPress loads a plugin's strings only when a file for the WordPress language exists. A chosen
		// language must load even when there is none, for example German screens on an English site.
		add_action( 'init', array( self::class, 'load_chosen' ), 1 );
	}

	/**
	 * Loads the chosen language once WordPress is ready, unless it is loaded already.
	 */
	public static function load_chosen(): void {
		$choice = self::choice();
		if ( '' === $choice || 'en_US' === $choice || is_textdomain_loaded( self::DOMAIN ) ) {
			return;
		}
		self::$loading = true;
		load_textdomain( self::DOMAIN, LINGOBRIDGE_DIR . 'languages/' . self::DOMAIN . '-' . $choice . '.mo', $choice );
		self::$loading = false;
	}

	/**
	 * The saved choice, or '' to follow WordPress.
	 */
	public static function choice(): string {
		$saved = get_option( Settings::OPTION, array() );
		$code  = is_array( $saved ) && isset( $saved['ui_language'] ) ? (string) $saved['ui_language'] : '';
		return isset( self::languages()[ $code ] ) ? $code : '';
	}

	/**
	 * Locale the plugin's screens are shown in.
	 */
	public static function locale(): string {
		$choice = self::choice();
		return '' !== $choice ? $choice : determine_locale();
	}

	/**
	 * Whether a locale is written right to left.
	 *
	 * @param string $locale Locale.
	 */
	public static function is_rtl_locale( string $locale ): bool {
		return in_array( $locale, self::RTL, true ) || in_array( strtok( $locale, '_' ), self::RTL, true );
	}

	/**
	 * Attributes for the outer element of our screens: lang and dir of the chosen language. Empty when the
	 * plugin follows WordPress, because WordPress already sets both on the page.
	 */
	public static function wrap_attributes(): string {
		$choice = self::choice();
		if ( '' === $choice ) {
			return '';
		}
		return sprintf(
			' lang="%s" dir="%s"',
			esc_attr( str_replace( '_', '-', $choice ) ),
			self::is_rtl_locale( $choice ) ? 'rtl' : 'ltr'
		);
	}

	/**
	 * Loads our own translation file of the chosen language in place of the one WordPress asked for.
	 *
	 * @param bool        $override Whether another filter already handled it.
	 * @param string      $domain   Text domain.
	 * @param string      $mofile   File WordPress wants to load.
	 * @param string|null $locale   Locale WordPress wants to load.
	 * @return bool True when we handled the domain.
	 */
	public static function override_load( $override, $domain, $mofile, $locale = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Filter signature.
		if ( self::DOMAIN !== $domain || self::$loading ) {
			return $override;
		}
		$choice = self::choice();
		if ( '' === $choice ) {
			return $override;
		}
		if ( 'en_US' !== $choice ) {
			self::$loading = true;
			load_textdomain( self::DOMAIN, LINGOBRIDGE_DIR . 'languages/' . self::DOMAIN . '-' . $choice . '.mo', $choice );
			self::$loading = false;
		}
		// English is the source language: nothing to load, the original strings are shown.
		return true;
	}

	/**
	 * Points the JavaScript translations at the chosen language.
	 *
	 * @param string|false $file   Translation file WordPress wants to read.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public static function script_file( $file, $handle, $domain ) {
		if ( self::DOMAIN !== $domain || ! is_string( $file ) || 0 !== strpos( (string) $handle, 'lingobridge' ) ) {
			return $file;
		}
		$choice = self::choice();
		if ( '' === $choice ) {
			return $file;
		}
		if ( 'en_US' === $choice || ! preg_match( '/-([0-9a-f]{32})\.json$/', $file, $m ) ) {
			return false;
		}
		return LINGOBRIDGE_DIR . 'languages/' . self::DOMAIN . '-' . $choice . '-' . $m[1] . '.json';
	}
}
