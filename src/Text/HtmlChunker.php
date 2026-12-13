<?php
/**
 * Splits long HTML into chunks at block boundaries.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Cuts HTML only between blocks (Gutenberg block comments, closing block-level tags,
 * blank lines), never inside a sentence, so every chunk can be translated on its own
 * and the translated chunks joined back in order.
 */
final class HtmlChunker {

	/**
	 * Split HTML.
	 *
	 * @param string $html      Source HTML.
	 * @param int    $max_chars Target maximum chunk size.
	 * @return string[] Chunks; implode('', $chunks) === $html.
	 */
	public static function split( string $html, int $max_chars = 3500 ): array {
		$length = strlen( $html );
		if ( $length <= $max_chars ) {
			return array( $html );
		}

		$cuts = self::boundaries( $html );
		$cuts = array_values( array_unique( array_filter( $cuts, static fn( int $p ): bool => $p > 0 && $p < $length ) ) );
		sort( $cuts );
		$cuts = self::outside( $cuts, Markup::solid_ranges( $html ) );

		$chunks = array();
		$start  = 0;
		$last   = 0;
		foreach ( $cuts as $cut ) {
			if ( $cut - $start > $max_chars && $last > $start ) {
				$chunks[] = substr( $html, $start, $last - $start );
				$start    = $last;
			}
			$last = $cut;
		}
		if ( $length - $start > $max_chars && $last > $start ) {
			$chunks[] = substr( $html, $start, $last - $start );
			$start    = $last;
		}
		$chunks[] = substr( $html, $start );

		// A single block larger than the limit stays whole; split it by sentences only if it has no markup boundary.
		$result = array();
		foreach ( $chunks as $chunk ) {
			if ( strlen( $chunk ) > $max_chars * 2 ) {
				foreach ( self::split_sentences( $chunk, $max_chars ) as $piece ) {
					$result[] = $piece;
				}
			} else {
				$result[] = $chunk;
			}
		}
		return array_values( array_filter( $result, static fn( string $c ): bool => '' !== $c ) );
	}

	/**
	 * Drop cuts that fall inside a script, a comment or a tag.
	 *
	 * @param int[]                         $cuts   Sorted offsets.
	 * @param array<int,array{0:int,1:int}> $ranges Sorted ranges that must stay in one piece.
	 * @return int[]
	 */
	private static function outside( array $cuts, array $ranges ): array {
		$out = array();
		$i   = 0;
		foreach ( $cuts as $cut ) {
			while ( isset( $ranges[ $i ] ) && $ranges[ $i ][1] <= $cut ) {
				++$i;
			}
			if ( ! isset( $ranges[ $i ] ) || $cut <= $ranges[ $i ][0] ) {
				$out[] = $cut;
			}
		}
		return $out;
	}

	/**
	 * Byte offsets where a cut is possible.
	 *
	 * @param string $html HTML.
	 * @return int[]
	 */
	private static function boundaries( string $html ): array {
		$cuts = array();
		$re   = '#<!--\s*/?wp:[^>]*-->|</(?:p|div|li|ul|ol|h[1-6]|section|article|blockquote|table|tr|figure|header|footer|aside|nav|dl|dd|details)\s*>|<br\s*/?>|\n\s*\n#i';
		if ( preg_match_all( $re, $html, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $match ) {
				$token = $match[0];
				$pos   = (int) $match[1];
				if ( 0 === strpos( ltrim( $token ), '<!--' ) && false === strpos( $token, '/wp:' ) ) {
					$cuts[] = $pos; // Before an opening block comment.
				} else {
					$cuts[] = $pos + strlen( $token ); // After a closing tag, closing comment or blank line.
				}
			}
		}
		return $cuts;
	}

	/**
	 * Last-resort split of a huge block at sentence ends outside tags.
	 *
	 * @param string $html      HTML.
	 * @param int    $max_chars Size.
	 * @return string[]
	 */
	private static function split_sentences( string $html, int $max_chars ): array {
		$cuts = array();
		// CJK sentences end without a space after the full stop.
		if ( preg_match_all( '/[.!?؟۔।](?=\s)|[。！？]/u', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $match ) {
				$cuts[] = (int) $match[1] + strlen( $match[0] );
			}
		}
		$cuts   = self::outside( $cuts, Markup::solid_ranges( $html ) );
		$pieces = array();
		$start  = 0;
		$last   = 0;
		$cuts[] = strlen( $html );
		foreach ( $cuts as $cut ) {
			// Without a safe place the text stays together rather than being cut inside a sentence.
			if ( $cut - $start > $max_chars && $last > $start ) {
				$pieces[] = substr( $html, $start, $last - $start );
				$start    = $last;
			}
			$last = $cut;
		}
		$pieces[] = substr( $html, $start );
		return $pieces;
	}
}
