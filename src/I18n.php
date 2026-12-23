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
	 * Installed interface languages, locale => name in that language. Names are not translated on purpose:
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

		$languages = self::installed_languages( $languages );

		/**
		 * Filters the interface languages offered on the settings screen.
		 * A locale needs lingobridge-{locale}.mo (or .l10n.php) and its JSON files in
		 * wp-content/languages/plugins/ or the plugin's languages/ folder.
		 *
		 * @param array<string,string> $languages Locale => name in that language.
		 */
		$filtered = apply_filters( 'lingobridge_interface_languages', $languages );
		return is_array( $filtered ) ? $filtered : $languages;
	}

	/**
	 * Keeps English and locales with installed translations.
	 *
	 * @param array<string,string> $languages Candidate languages keyed by locale.
	 * @return array<string,string>
	 */
	private static function installed_languages( array $languages ): array {
		// Language packs from translate.wordpress.org for languages not named above; shown by their locale.
		$packs = array_merge( (array) glob( WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-*.mo' ), (array) glob( WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-*.l10n.php' ) );
		foreach ( $packs as $file ) {
			if ( preg_match( '/^' . self::DOMAIN . '-([a-z]{2,3}(?:_[A-Z]{2})?(?:_[a-z0-9]+)?)\.(?:mo|l10n\.php)$/', wp_basename( $file ), $m ) && ! isset( $languages[ $m[1] ] ) ) {
				$languages[ $m[1] ] = $m[1];
			}
		}
		foreach ( $languages as $locale => $name ) {
			if ( 'en_US' !== $locale && '' === self::translation_file( $locale ) ) {
				unset( $languages[ $locale ] );
			}
		}
		return $languages;
	}

	/**
	 * Checks both formats WordPress can load for an MO path.
	 *
	 * @param string $mofile Requested path.
	 */
	private static function has_translation( string $mofile ): bool {
		return is_file( $mofile ) || ( '.mo' === substr( $mofile, -3 ) && is_file( substr( $mofile, 0, -3 ) . '.l10n.php' ) );
	}

	/**
	 * Returns the MO path for WordPress, preferring an installed language pack.
	 *
	 * @param string $locale Locale to load.
	 * @param bool   $bundled_only Whether WordPress already checked its own path.
	 * @return string Empty when neither translation format is available.
	 */
	private static function translation_file( string $locale, bool $bundled_only = false ): string {
		$name = self::DOMAIN . '-' . $locale . '.mo';
		$pack = WP_LANG_DIR . '/plugins/' . $name;
		if ( ! $bundled_only && self::has_translation( $pack ) ) {
			return $pack;
		}
		$bundled = LINGOBRIDGE_DIR . 'languages/' . $name;
		return self::has_translation( $bundled ) ? $bundled : '';
	}

	/**
	 * Loads a resolved file without intercepting the nested request.
	 *
	 * @param string $mofile Resolved MO path.
	 * @param string $locale Translation locale.
	 */
	private static function load_file( string $mofile, string $locale ): void {
		if ( '' === $mofile ) {
			return;
		}
		self::$loading = true;
		try {
			load_textdomain( self::DOMAIN, $mofile, $locale );
		} finally {
			self::$loading = false;
		}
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
	 * Loads the chosen language once WordPress is ready, unless it is loaded already. With no choice, loads the
	 * plugin's own translation of the WordPress language when the site has no language pack for it.
	 */
	public static function load_chosen(): void {
		$choice = self::choice();
		if ( 'en_US' === $choice || is_textdomain_loaded( self::DOMAIN ) ) {
			return;
		}
		if ( '' === $choice ) {
			// Following WordPress: a language pack in wp-content/languages/plugins is loaded by WordPress just in
			// time. Without one, the translation shipped in the plugin's own languages folder is used, if any.
			$locale = determine_locale();
			if ( 'en_US' === $locale || self::has_translation( WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-' . $locale . '.mo' ) ) {
				return;
			}
			self::load_file( self::translation_file( $locale, true ), $locale );
			return;
		}
		self::load_file( self::translation_file( $choice ), $choice );
	}

	/**
	 * The saved choice, or '' to follow WordPress.
	 */
	public static function choice(): string {
		$saved = get_option( Settings::OPTION, array() );
		$code  = is_array( $saved ) && isset( $saved['ui_language'] ) ? (string) $saved['ui_language'] : '';
		// Following WordPress is the common case: no need to look for language files on every request.
		if ( '' === $code ) {
			return '';
		}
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
	public static function override_load( $override, $domain, $mofile, $locale = null ) {
		if ( self::DOMAIN !== $domain || self::$loading ) {
			return $override;
		}
		$choice = self::choice();
		if ( '' === $choice ) {
			if ( $override || self::has_translation( $mofile ) ) {
				return $override;
			}
			$locale  = $locale ?? determine_locale();
			$bundled = self::translation_file( $locale, true );
			if ( '' === $bundled ) {
				return $override;
			}
			self::load_file( $bundled, $locale );
			return true;
		}
		if ( 'en_US' !== $choice ) {
			self::load_file( self::translation_file( $choice ), $choice );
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
		if ( 'en_US' === $choice ) {
			return false;
		}
		if ( preg_match( '/-([0-9a-f]{32})\.json$/', $file, $m ) ) {
			$name = self::DOMAIN . '-' . $choice . '-' . $m[1] . '.json';
			foreach ( array( WP_LANG_DIR . '/plugins/', LINGOBRIDGE_DIR . 'languages/' ) as $directory ) {
				if ( is_file( $directory . $name ) ) {
					return $directory . $name;
				}
			}
		}
		// No file of the chosen language: English strings, never another language's.
		return false;
	}
}
