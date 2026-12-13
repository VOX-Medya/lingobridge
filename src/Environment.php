<?php
/**
 * Pre-flight checks shown in the wizard.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

use Lingobridge\Jobs\Scheduler;
use Lingobridge\Providers\Registry;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

/**
 * Checks that the site is ready for a full translation.
 */
final class Environment {

	/**
	 * Run checks.
	 *
	 * @return array<int,array{id:string,status:string,label:string,detail:string}>
	 */
	public static function checks(): array {
		$out = array();

		if ( Wpml::is_active() ) {
			$out[]  = Wpml::is_set_up()
				? self::row( 'wpml', 'ok', __( 'WPML is active', 'lingobridge' ), sprintf( /* translators: %s: version */ __( 'Version %s', 'lingobridge' ), Wpml::version() ) )
				: self::row( 'wpml', 'error', __( 'WPML is not set up yet', 'lingobridge' ), __( 'Finish WPML’s own setup wizard first, then come back here.', 'lingobridge' ) );
			$langs  = Wpml::languages();
			$others = array_diff( array_keys( $langs ), array( Wpml::default_language() ) );
			$out[]  = $others
				? self::row( 'languages', 'ok', __( 'Languages are set up', 'lingobridge' ), implode( ', ', array_map( static fn( $c ) => $langs[ $c ]['native_name'], $others ) ) )
				: self::row( 'languages', 'error', __( 'No second language yet', 'lingobridge' ), __( 'Add the languages you want in WPML → Languages first.', 'lingobridge' ) );
		} else {
			$out[] = self::row( 'wpml', 'error', __( 'WPML is not active', 'lingobridge' ), __( 'Install and set up WPML Multilingual CMS; this plugin uses it to store the translations.', 'lingobridge' ) );
		}

		$addons = Wpml::addons();
		$out[]  = $addons['string_translation']
			? self::row( 'wpml_st', 'ok', __( 'WPML String Translation is active', 'lingobridge' ), '' )
			: self::row( 'wpml_st', 'warning', __( 'WPML String Translation is not active', 'lingobridge' ), __( 'Needed for site texts: SEO title templates, breadcrumbs, field labels, widget titles and the tagline. Pages, posts, SEO, categories and menus work without it.', 'lingobridge' ) );

		if ( defined( 'WPSEO_VERSION' ) ) {
			$out[] = $addons['yoast_multilingual']
				? self::row( 'yoast', 'ok', __( 'Yoast SEO and Yoast SEO Multilingual are active', 'lingobridge' ), '' )
				: self::row( 'yoast', 'warning', __( 'Yoast SEO Multilingual is missing', 'lingobridge' ), __( 'WPML needs this free add-on so Yoast sitemaps, canonical links and hreflang work per language.', 'lingobridge' ) );
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			$out[] = self::row( 'aioseo', 'ok', __( 'All in One SEO detected', 'lingobridge' ), __( 'SEO titles, descriptions, keyphrases and social texts will be translated.', 'lingobridge' ) );
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$out[] = self::row( 'rankmath', 'ok', __( 'Rank Math detected', 'lingobridge' ), __( 'SEO titles, descriptions, keywords and social texts will be translated.', 'lingobridge' ) );
		}
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			$out[] = self::row( 'elementor', 'ok', __( 'Elementor detected', 'lingobridge' ), __( 'Widget texts and templates will be translated; page settings are copied.', 'lingobridge' ) );
		}

		$settings = Settings::all();
		$defs     = Registry::definitions();
		$provider = (string) $settings['provider'];
		$label    = $defs[ $provider ]['label'] ?? $provider;
		if ( ! empty( $defs[ $provider ]['needs_key'] ) && ! Secrets::has( $provider ) ) {
			$out[] = self::row( 'provider', 'error', sprintf( /* translators: %s: provider */ __( '%s has no API key', 'lingobridge' ), $label ), __( 'Add your key on the Settings page.', 'lingobridge' ) );
		} else {
			$model = ! empty( $defs[ $provider ]['has_model'] ) ? ' · ' . ( $settings['models'][ $provider ] ?? '' ) : '';
			$out[] = self::row( 'provider', 'ok', sprintf( /* translators: %s: provider */ __( 'Translating with %s', 'lingobridge' ), $label ), ltrim( $model, ' ·' ) );
		}

		$mechanism = Scheduler::mechanism();
		if ( 'none' === $mechanism ) {
			$out[] = self::row( 'cron', 'warning', __( 'WP-Cron is turned off', 'lingobridge' ), __( 'Translation runs while the progress screen is open, or when your server cron calls wp-cron.php.', 'lingobridge' ) );
		} else {
			$out[] = self::row( 'cron', 'ok', __( 'Background processing is available', 'lingobridge' ), 'action-scheduler' === $mechanism ? 'Action Scheduler' : 'WP-Cron' );
		}

		return $out;
	}

	/**
	 * Whether a job can start.
	 *
	 * @return bool
	 */
	public static function ready(): bool {
		foreach ( self::checks() as $check ) {
			if ( 'error' === $check['status'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Build a row.
	 *
	 * @param string $id     Id.
	 * @param string $status ok | warning | error.
	 * @param string $label  Label.
	 * @param string $detail Detail.
	 * @return array{id:string,status:string,label:string,detail:string}
	 */
	private static function row( string $id, string $status, string $label, string $detail ): array {
		return array(
			'id'     => $id,
			'status' => $status,
			'label'  => $label,
			'detail' => $detail,
		);
	}
}
