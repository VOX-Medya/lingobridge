<?php
/**
 * Replaces markup and protected text with numbered placeholders before translation.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Masks HTML tags, comments, shortcodes, variables, URLs and protected terms as <x1/>, <x2/> ...
 * and restores them afterwards. Restoration fails loudly when placeholders were lost or invented.
 */
final class Masker {

	/**
	 * Patterns masked in every format (applied in this order).
	 *
	 * @var string[]
	 */
	private const COMMON_PATTERNS = array(
		'/\{\{[^{}]+\}\}/u',                          // Template variables in double braces.
		'/%%[a-zA-Z0-9_]+%%/u',                       // Yoast variables.
		'#\b(?:https?|ftp)://[^\s<>"\']+#iu',         // URLs.
		'/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/u', // E-mail addresses.
	);

	/**
	 * Patterns masked only in HTML.
	 *
	 * @var string[]
	 */
	private const HTML_PATTERNS = array(
		Markup::OPAQUE,                                                   // Never translate these blocks.
		Markup::COMMENT,                                                  // Comments, incl. Gutenberg block comments.
		Markup::TAG,                                                      // Any tag.
		Markup::LOOSE_TAG,                                                // Tags with unbalanced quotes.
		'/\[\/?[a-zA-Z][a-zA-Z0-9_\-]*(?:\s[^\[\]]*)?\/?\]/u',            // Shortcodes.
		'/&(?:nbsp|#160|#xA0|lt|gt);/iu',                                 // Non-breaking spaces and escaped angle brackets stay where they are.
	);

	/**
	 * Mask a string.
	 *
	 * @param string   $text            Source text.
	 * @param string   $format          Segment format.
	 * @param string[] $extra_patterns  Additional regular expressions to protect.
	 * @param string[] $protected_terms Words that must not be translated.
	 * @return array{text:string,map:array<int,string>,lead:string,trail:string}
	 */
	public static function mask( string $text, string $format, array $extra_patterns = array(), array $protected_terms = array() ): array {
		$map      = array();
		$counter  = 0;
		$patterns = array();

		if ( Segment::FORMAT_HTML === $format ) {
			$patterns = self::HTML_PATTERNS;
		} else {
			// Plain fields may still carry shortcodes.
			$patterns[] = '/\[\/?[a-zA-Z][a-zA-Z0-9_\-]*(?:\s[^\[\]]*)?\/?\]/u';
		}
		$patterns = array_merge( $patterns, $extra_patterns, self::COMMON_PATTERNS );

		foreach ( $protected_terms as $term ) {
			$term = trim( (string) $term );
			if ( '' === $term ) {
				continue;
			}
			// "A&B" is written "A&amp;B" in HTML.
			$forms      = array_unique( array( preg_quote( $term, '/' ), preg_quote( htmlspecialchars( $term, ENT_NOQUOTES ), '/' ) ) );
			$patterns[] = '/(?<![\p{L}\p{N}])(?:' . implode( '|', $forms ) . ')(?![\p{L}\p{N}])/u';
		}

		// Pre-existing look-alike placeholders in the source are masked too, so they cannot collide.
		array_unshift( $patterns, '/<\s*\/?\s*x\d+\s*\/?\s*>/iu' );

		foreach ( $patterns as $pattern ) {
			$replaced = preg_replace_callback(
				$pattern,
				static function ( array $m ) use ( &$map, &$counter ): string {
					// Do not re-mask placeholders produced by an earlier pattern.
					if ( preg_match( '/^<x\d+\/>$/', $m[0] ) && isset( $map[ (int) substr( $m[0], 2 ) ] ) ) {
						return $m[0];
					}
					++$counter;
					$map[ $counter ] = self::expand( $m[0], $map );
					return '<x' . $counter . '/>';
				},
				$text
			);
			if ( null !== $replaced ) {
				$text = $replaced;
			}
		}

		// Merge runs of placeholders separated only by whitespace into one placeholder.
		$text = (string) preg_replace_callback(
			'/<x\d+\/>(?:\s*<x\d+\/>)+/u',
			static function ( array $m ) use ( &$map, &$counter ): string {
				++$counter;
				$map[ $counter ] = self::expand( $m[0], $map );
				return '<x' . $counter . '/>';
			},
			$text
		);

		// Keep only placeholders that are still referenced, renumbered from 1 for stable memory keys.
		$final = array();
		$n     = 0;
		$text  = (string) preg_replace_callback(
			'/<x(\d+)\/>/',
			static function ( array $m ) use ( &$final, &$n, $map ): string {
				++$n;
				$final[ $n ] = $map[ (int) $m[1] ];
				return '<x' . $n . '/>';
			},
			$text
		);

		// Leading and trailing whitespace is kept aside and put back unchanged.
		preg_match( '/^\s*/u', $text, $lead );
		preg_match( '/\s*$/u', $text, $trail );
		$lead  = $lead[0] ?? '';
		$trail = $trail[0] ?? '';
		$core  = substr( $text, strlen( $lead ), strlen( $text ) - strlen( $lead ) - strlen( $trail ) );

		return array(
			'text'  => (string) $core,
			'map'   => $final,
			'lead'  => $lead,
			'trail' => $trail,
		);
	}

	/**
	 * Whether masked text still contains something to translate.
	 *
	 * @param string $masked Masked text.
	 * @return bool
	 */
	public static function has_translatable_text( string $masked ): bool {
		$rest = preg_replace( '/<x\d+\/>/', ' ', $masked ) ?? $masked;
		return (bool) preg_match( '/\p{L}/u', $rest );
	}

	/**
	 * Put the original markup back.
	 *
	 * @param string             $translated Translated masked text.
	 * @param array<int, string> $map        Placeholder map.
	 * @param string             $lead       Leading whitespace.
	 * @param string             $trail      Trailing whitespace.
	 * @param string|null        $sent       Masked text that was sent; when given, markup that was not in it is rejected.
	 * @return string
	 * @throws MaskException When placeholders are missing, duplicated or unknown, or markup was added.
	 */
	public static function unmask( string $translated, array $map, string $lead = '', string $trail = '', ?string $sent = null ): string {
		// Translators sometimes turn <x1/> into <x1></x1>, <x1 /> or <X1>; normalise first.
		$normalised = preg_replace( '/<\s*\/\s*x\d+\s*>/iu', '', $translated ) ?? $translated;
		$normalised = preg_replace( '/<\s*x(\d+)\s*\/?\s*>/iu', '<x$1/>', $normalised ) ?? $normalised;

		preg_match_all( '/<x(\d+)\/>/', $normalised, $found );
		$ids = array_map( 'intval', $found[1] );

		$expected = array_keys( $map );
		sort( $expected );
		$got = $ids;
		sort( $got );
		if ( $expected !== $got ) {
			$missing = array_diff( $expected, $ids );
			$extra   = array_merge( array_diff( $ids, $expected ), array_diff_key( $ids, array_unique( $ids ) ) );
			throw new MaskException(
				sprintf(
					/* translators: 1: number of lost markers, 2: number of repeated or unknown markers */
					__( 'The service lost or changed markup placeholders (missing: %1$d, repeated or unknown: %2$d).', 'lingobridge' ),
					count( array_unique( $missing ) ),
					count( array_unique( $extra ) )
				)
			);
		}
		if ( null !== $sent && Markup::invented( $normalised, $sent ) ) {
			throw new MaskException( __( 'The service added HTML or shortcodes that are not in the original, so the answer was rejected.', 'lingobridge' ) );
		}

		$restored = preg_replace_callback(
			'/<x(\d+)\/>/',
			static function ( array $m ) use ( $map ): string {
				return $map[ (int) $m[1] ];
			},
			$normalised
		);

		return $lead . trim( (string) $restored ) . $trail;
	}

	/**
	 * Expand nested placeholders inside a matched string back to their originals.
	 *
	 * @param string             $value Matched value.
	 * @param array<int, string> $map   Current map.
	 * @return string
	 */
	private static function expand( string $value, array $map ): string {
		return (string) preg_replace_callback(
			'/<x(\d+)\/>/',
			static function ( array $m ) use ( $map ): string {
				return $map[ (int) $m[1] ] ?? $m[0];
			},
			$value
		);
	}
}
