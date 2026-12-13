<?php
/**
 * Maps WPML language codes to service codes.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * Language code conversions for machine translation services.
 */
final class LanguageCodes {

	/**
	 * DeepL target code.
	 *
	 * @param string $wpml WPML code, e.g. "pt-br".
	 * @return string
	 */
	public static function deepl_target( string $wpml ): string {
		$wpml = strtolower( $wpml );
		$map  = array(
			'en'      => 'EN-US',
			'en-gb'   => 'EN-GB',
			'en-us'   => 'EN-US',
			'pt-br'   => 'PT-BR',
			'pt-pt'   => 'PT-PT',
			'pt'      => 'PT-PT',
			'zh-hans' => 'ZH-HANS',
			'zh-hant' => 'ZH-HANT',
			'zh'      => 'ZH-HANS',
			'no'      => 'NB',
			'nb'      => 'NB',
			'es-mx'   => 'ES-419',
		);
		/**
		 * Filters the DeepL target code for a WPML language.
		 *
		 * @param string $code DeepL code.
		 * @param string $wpml WPML code.
		 */
		return (string) apply_filters( 'lingobridge_deepl_target_code', $map[ $wpml ] ?? strtoupper( strtok( $wpml, '-' ) ), $wpml );
	}

	/**
	 * DeepL source code (no regional variants).
	 *
	 * @param string $wpml WPML code.
	 * @return string
	 */
	public static function deepl_source( string $wpml ): string {
		$wpml = strtolower( $wpml );
		if ( in_array( $wpml, array( 'no', 'nb' ), true ) ) {
			return 'NB';
		}
		return strtoupper( (string) strtok( $wpml, '-' ) );
	}

	/**
	 * Google Cloud Translation code.
	 *
	 * @param string $wpml WPML code.
	 * @return string
	 */
	public static function google( string $wpml ): string {
		$wpml = strtolower( $wpml );
		$map  = array(
			'zh-hans' => 'zh-CN',
			'zh-hant' => 'zh-TW',
			'pt-br'   => 'pt-BR',
			'pt-pt'   => 'pt-PT',
			'he'      => 'iw',
			'nb'      => 'no',
		);
		return $map[ $wpml ] ?? (string) strtok( $wpml, '-' );
	}

	/**
	 * LibreTranslate code.
	 *
	 * @param string $wpml WPML code.
	 * @return string
	 */
	public static function libre( string $wpml ): string {
		$wpml = strtolower( $wpml );
		if ( 'zh-hant' === $wpml ) {
			return 'zt';
		}
		if ( 'pt-br' === $wpml ) {
			return 'pb';
		}
		return (string) strtok( $wpml, '-' );
	}
}
