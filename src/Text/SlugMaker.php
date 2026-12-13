<?php
/**
 * Builds slugs for translated items.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a translated title into a URL slug.
 */
final class SlugMaker {

	const MODE_TRANSLATE     = 'translate';
	const MODE_TRANSLITERATE = 'transliterate';
	const MODE_KEEP          = 'keep';
	const MODE_ENGLISH       = 'english';

	/**
	 * Make a slug.
	 *
	 * @param string $translated_title Translated title.
	 * @param string $source_slug      Slug of the source item.
	 * @param string $mode             One of the MODE_* constants.
	 * @return string
	 */
	public static function make( string $translated_title, string $source_slug, string $mode ): string {
		if ( self::MODE_KEEP === $mode || '' === trim( $translated_title ) ) {
			return $source_slug;
		}

		$title = $translated_title;
		if ( self::MODE_TRANSLITERATE === $mode ) {
			$title = self::to_latin( $title );
		}

		// sanitize_title() keeps "%50" because it looks like an encoded character; "%50 off" must not end up in the URL like that.
		$title = preg_replace( '/%(?=[0-9a-fA-F]{2})/', ' ', $title ) ?? $title;
		$slug  = sanitize_title( $title );
		return '' !== $slug ? $slug : $source_slug;
	}

	/**
	 * Whether a slug is the original's slug, or the original's slug with a number WordPress added
	 * to make it unique ("about", "about-2"): such a slug was never translated.
	 *
	 * @param string $slug        Slug of the translation.
	 * @param string $source_slug Slug of the original.
	 * @return bool
	 */
	public static function is_copy_of( string $slug, string $source_slug ): bool {
		if ( '' === $source_slug ) {
			return false;
		}
		return $slug === $source_slug || 1 === preg_match( '/^' . preg_quote( $source_slug, '/' ) . '-\d+$/', $slug );
	}

	/**
	 * Code of the English language among the site's languages ("en", "en-gb" ...), preferring the
	 * target and the source themselves; "en" when the site has no English.
	 *
	 * @param string   $source    Source language.
	 * @param string   $target    Target language.
	 * @param string[] $languages Active language codes; null reads them from WPML.
	 * @return string
	 */
	public static function english_language( string $source, string $target, ?array $languages = null ): string {
		foreach ( array( $target, $source ) as $code ) {
			if ( self::is_english( $code ) ) {
				return $code;
			}
		}
		if ( null === $languages ) {
			$languages = array_map( 'strval', array_keys( \Lingobridge\Wpml\Wpml::languages() ) );
		}
		foreach ( $languages as $code ) {
			if ( self::is_english( $code ) ) {
				return $code;
			}
		}
		// The site has no English: the service can still translate the title into English.
		return 'en';
	}

	/**
	 * Whether a language code is English.
	 *
	 * @param string $code Code.
	 * @return bool
	 */
	private static function is_english( string $code ): bool {
		return 1 === preg_match( '/^en(?:$|[-_])/i', $code );
	}

	/**
	 * Convert any script to plain Latin letters when the intl extension is available.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function to_latin( string $text ): string {
		if ( function_exists( 'transliterator_transliterate' ) ) {
			$latin = transliterator_transliterate( 'Any-Latin; Latin-ASCII', $text );
			if ( is_string( $latin ) && '' !== $latin ) {
				return $latin;
			}
		}
		return remove_accents( $text );
	}
}
