<?php
/**
 * Escaping for services that read and answer XML or HTML.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * DeepL, Google and LibreTranslate parse the text as markup so the <x1/> placeholders survive.
 * Everything else must therefore be escaped once on the way out and unescaped once on the way back.
 */
final class XmlText {

	/**
	 * Escape everything except placeholders.
	 *
	 * @param string $text Masked text.
	 * @return string
	 */
	public static function encode( string $text ): string {
		$parts = preg_split( '/(<x\d+\/>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$out   = '';
		foreach ( is_array( $parts ) ? $parts : array( $text ) as $i => $part ) {
			$out .= 1 === $i % 2 ? $part : htmlspecialchars( $part, ENT_NOQUOTES, 'UTF-8' );
		}
		return $out;
	}

	/**
	 * Undo encode() on an answer. Services may escape quotes as well.
	 *
	 * @param string $text Answer.
	 * @return string
	 */
	public static function decode( string $text ): string {
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
