<?php
/**
 * Regular expressions for HTML shared by the masker, the chunker and the attribute finder.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

/**
 * HTML patterns. Attribute values may contain ">" (Alpine, Vue, Elementor settings), so tags
 * are matched with their quotes; a simpler pattern catches tags with unbalanced quotes.
 */
final class Markup {

	/**
	 * A complete tag, quote-aware.
	 */
	const TAG = '/<\/?[a-zA-Z](?:[^<>"\']++|"[^"]*+"|\'[^\']*+\')*+>/u';

	/**
	 * Fallback for tags whose quotes do not match up.
	 */
	const LOOSE_TAG = '/<\/?[a-zA-Z][^<>]*>/u';

	/**
	 * Blocks whose content is never translated. Verse and preformatted blocks are prose, code blocks are not.
	 */
	const OPAQUE = '#<(script|style|code|svg|textarea|pre(?![^>]*\bwp-block-(?:verse|preformatted)\b))\b[^>]*>.*?</\1\s*>#isu';

	/**
	 * HTML comments, including Gutenberg block comments.
	 */
	const COMMENT = '/<!--.*?-->/su';

	/**
	 * Byte ranges that must never be cut: opaque blocks, comments and tags.
	 *
	 * @param string $html HTML.
	 * @return array<int,array{0:int,1:int}> Start and end offsets, sorted, not overlapping.
	 */
	public static function solid_ranges( string $html ): array {
		$ranges = array();
		foreach ( array( self::OPAQUE, self::COMMENT, self::TAG ) as $pattern ) {
			if ( preg_match_all( $pattern, $html, $m, PREG_OFFSET_CAPTURE ) ) {
				foreach ( $m[0] as $hit ) {
					$ranges[] = array( (int) $hit[1], (int) $hit[1] + strlen( $hit[0] ) );
				}
			}
		}
		sort( $ranges );
		$out = array();
		foreach ( $ranges as $range ) {
			$last = count( $out ) - 1;
			if ( $last >= 0 && $range[0] < $out[ $last ][1] ) {
				$out[ $last ][1] = max( $out[ $last ][1], $range[1] );
			} else {
				$out[] = $range;
			}
		}
		return $out;
	}

	/**
	 * Tags, comments and shortcodes in a translation that were not in the text sent to the service.
	 * Everything that was markup in the source is a placeholder at this point, so anything found
	 * here was made up by the service and could run in the visitor's browser.
	 *
	 * @param string $translated Translated text with placeholders.
	 * @param string $sent       Text that was sent.
	 * @return string[]
	 */
	public static function invented( string $translated, string $sent ): array {
		$extra = array();
		$left  = array_count_values( self::tokens( $sent ) );
		foreach ( self::tokens( $translated ) as $token ) {
			if ( empty( $left[ $token ] ) ) {
				$extra[] = $token;
			} else {
				--$left[ $token ];
			}
		}
		return $extra;
	}

	/**
	 * Markup tokens of a string, placeholders left out.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function tokens( string $text ): array {
		$text = preg_replace( '/<x\d+\/>/', ' ', $text ) ?? $text;
		// An unfinished tag counts too: the next ">" in the page would complete it.
		preg_match_all( '/<!--|<[\/!?]?[a-zA-Z][^<>]*>|<[\/!?]?[a-zA-Z][^\s<>]*/', $text, $tags );
		$out = $tags[0];
		if ( function_exists( 'shortcode_exists' ) && preg_match_all( '/\[([a-zA-Z][\w\-]*)/', $text, $codes ) ) {
			foreach ( $codes[1] as $name ) {
				if ( shortcode_exists( $name ) ) {
					$out[] = '[' . $name;
				}
			}
		}
		return $out;
	}
}
