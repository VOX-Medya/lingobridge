<?php
/**
 * Helper for long HTML fields.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

use Lingobridge\Text\HtmlChunker;
use Lingobridge\Text\Markup;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Splits an HTML value into chunk segments and joins the translated chunks again.
 */
final class HtmlField {

	/**
	 * Attributes visitors read or hear.
	 */
	private const ATTRIBUTES = array( 'alt', 'title', 'aria-label', 'placeholder' );

	/**
	 * Segments for an HTML value.
	 *
	 * @param string $id_prefix Segment id prefix, e.g. "core:content".
	 * @param string $html      HTML.
	 * @param string $context   Translator note.
	 * @param string $format    Segment format (html or plain).
	 * @return Segment[]
	 */
	public static function segments( string $id_prefix, string $html, string $context, string $format = Segment::FORMAT_HTML ): array {
		$out = array();
		foreach ( HtmlChunker::split( $html ) as $i => $chunk ) {
			$out[] = new Segment( $id_prefix . '#' . $i, $chunk, $format, $context );
		}
		foreach ( Segment::FORMAT_HTML === $format ? self::tags( $html ) : array() as $n => $tag ) {
			foreach ( $tag['attributes'] as $name => $value ) {
				$out[] = new Segment( $id_prefix . '@' . $n . ':' . $name, $value, Segment::FORMAT_PLAIN, 'alt' === $name ? 'alternative text of an image' : $name . ' attribute, read by visitors' );
			}
		}
		return $out;
	}

	/**
	 * Different tags with readable attributes, in order of appearance.
	 *
	 * @param string $html HTML.
	 * @return array<int,array{tag:string,attributes:array<string,string>}>
	 */
	private static function tags( string $html ): array {
		$visible = preg_replace( array( Markup::OPAQUE, Markup::COMMENT ), ' ', $html ) ?? '';
		if ( ! preg_match_all( Markup::TAG, $visible, $m ) ) {
			return array();
		}
		$out = array();
		foreach ( array_unique( $m[0] ) as $tag ) {
			$found = array();
			foreach ( self::ATTRIBUTES as $name ) {
				if ( preg_match( self::attribute_pattern( $name ), $tag, $a ) ) {
					$value = html_entity_decode( '' !== $a[2] ? $a[2] : ( $a[3] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					// Camera and file names are not text.
					if ( Segment::is_translatable( $value ) && ! preg_match( '/^\S+\.[a-z0-9]{2,5}$|^(?:img|dsc|image|screenshot)[-_ ]?\d+$/i', trim( $value ) ) ) {
						$found[ $name ] = $value;
					}
				}
			}
			if ( $found ) {
				$out[] = array(
					'tag'        => $tag,
					'attributes' => $found,
				);
			}
		}
		return $out;
	}

	/**
	 * Pattern for one quoted attribute.
	 *
	 * @param string $name Attribute name.
	 * @return string
	 */
	private static function attribute_pattern( string $name ): string {
		return '/(\s' . preg_quote( $name, '/' ) . '\s*=\s*)(?:"([^"]*)"|\'([^\']*)\')/iu';
	}

	/**
	 * Join translated chunks.
	 *
	 * @param string               $id_prefix    Segment id prefix.
	 * @param array<string,string> $translations Translations.
	 * @param string               $source       Source HTML, needed to put translated attributes back.
	 * @return string|null Null when the field had no segments.
	 */
	public static function join( string $id_prefix, array $translations, string $source = '' ): ?string {
		$parts = array();
		$i     = 0;
		while ( array_key_exists( $id_prefix . '#' . $i, $translations ) ) {
			$parts[] = $translations[ $id_prefix . '#' . $i ];
			++$i;
		}
		if ( ! $parts ) {
			return null;
		}
		$html = implode( '', $parts );

		// Tags come back unchanged from the translation, so each one can be swapped as a whole,
		// also when the service moved it to another place in the sentence.
		$swap = array();
		foreach ( '' !== $source ? self::tags( $source ) : array() as $n => $tag ) {
			$new = $tag['tag'];
			foreach ( array_keys( $tag['attributes'] ) as $name ) {
				$text = $translations[ $id_prefix . '@' . $n . ':' . $name ] ?? null;
				if ( null !== $text ) {
					$new = (string) preg_replace_callback(
						self::attribute_pattern( $name ),
						static fn( array $a ): string => $a[1] . '"' . esc_attr( $text ) . '"',
						$new,
						1
					);
				}
			}
			$swap[ $tag['tag'] ] = $new;
		}
		return $swap ? strtr( $html, $swap ) : $html;
	}

	/**
	 * Format for a free-form value: HTML if it contains markup.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function guess_format( string $value ): string {
		return preg_match( '/<[a-z!\/][^>]*>/i', $value ) ? Segment::FORMAT_HTML : Segment::FORMAT_PLAIN;
	}
}
