<?php
/**
 * Text stored inside Gutenberg block comment attributes.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Finds translatable strings in block attributes (labels, placeholders, alt texts...) and
 * writes translated strings back without touching the rest of the block markup.
 */
final class BlockAttributes {

	const COMMENT_RE = '/<!--\s+wp:([a-z][a-z0-9_\-]*(?:\/[a-z][a-z0-9_\-]*)?)\s+(\{.*?\})\s+(\/)?-->/s';

	/**
	 * Attribute keys translated per block name; "*" applies to blocks not listed.
	 *
	 * @return array<string,string[]>
	 */
	public static function map(): array {
		$map = array(
			'core/cover'                     => array( 'alt' ),
			'core/media-text'                => array( 'mediaAlt' ),
			'core/search'                    => array( 'label', 'placeholder', 'buttonText' ),
			'core/navigation-link'           => array( 'label', 'title' ),
			'core/navigation-submenu'        => array( 'label', 'title' ),
			'core/post-excerpt'              => array( 'moreText' ),
			'core/read-more'                 => array( 'content' ),
			'core/query-pagination-next'     => array( 'label' ),
			'core/query-pagination-previous' => array( 'label' ),
			'core/post-navigation-link'      => array( 'label' ),
			'core/social-link'               => array( 'label' ),
			'core/latest-comments'           => array(),
			'core/loginout'                  => array(),
			'core/comments-title'            => array(),
			'*'                              => array( 'title', 'text', 'content', 'label', 'heading', 'headingTitle', 'description', 'subtitle', 'buttonText', 'placeholder', 'caption', 'alt', 'ctaText', 'prefix', 'suffix' ),
		);

		/**
		 * Filters which block attributes are translated. Keys are block names ("core/search"),
		 * "*" is the fallback list for blocks that are not listed; values are attribute names.
		 *
		 * @param array<string,string[]> $map Map.
		 */
		return (array) apply_filters( 'lingobridge_block_attributes', $map );
	}

	/**
	 * Segments for block attributes in post content.
	 *
	 * @param string $content Post content.
	 * @return Segment[]
	 */
	public static function segments( string $content ): array {
		if ( false === strpos( $content, '<!-- wp:' ) ) {
			return array();
		}
		$map = self::map();
		$out = array();
		if ( ! preg_match_all( self::COMMENT_RE, $content, $matches, PREG_SET_ORDER ) ) {
			return array();
		}
		foreach ( $matches as $index => $m ) {
			$name  = false === strpos( $m[1], '/' ) ? 'core/' . $m[1] : $m[1];
			$keys  = array_key_exists( $name, $map ) ? $map[ $name ] : ( 0 === strpos( $name, 'core/' ) ? array() : ( $map['*'] ?? array() ) );
			$attrs = json_decode( $m[2], true );
			if ( ! is_array( $attrs ) || empty( $keys ) ) {
				continue;
			}
			foreach ( $keys as $key ) {
				if ( isset( $attrs[ $key ] ) && is_string( $attrs[ $key ] ) && Segment::is_translatable( $attrs[ $key ] ) ) {
					$out[] = new Segment( 'block:' . $index . ':' . $key, $attrs[ $key ], HtmlField::guess_format( $attrs[ $key ] ), 'block setting of ' . $name );
				}
			}
		}
		return $out;
	}

	/**
	 * Write translated attributes into (already translated) content.
	 *
	 * @param string               $content      Content whose block comments are unchanged from the source.
	 * @param array<string,string> $translations Translations keyed by "block:{index}:{key}".
	 * @return string
	 */
	public static function apply( string $content, array $translations ): string {
		$by_index = array();
		foreach ( $translations as $id => $text ) {
			if ( 0 !== strpos( $id, 'block:' ) ) {
				continue;
			}
			$parts = explode( ':', $id, 3 );
			if ( 3 === count( $parts ) ) {
				$by_index[ (int) $parts[1] ][ $parts[2] ] = $text;
			}
		}
		if ( empty( $by_index ) ) {
			return $content;
		}

		$index = -1;
		return (string) preg_replace_callback(
			self::COMMENT_RE,
			static function ( array $m ) use ( &$index, $by_index ): string {
				++$index;
				if ( ! isset( $by_index[ $index ] ) ) {
					return $m[0];
				}
				$attrs = json_decode( $m[2], true );
				if ( ! is_array( $attrs ) ) {
					return $m[0];
				}
				foreach ( $by_index[ $index ] as $key => $text ) {
					$attrs[ $key ] = $text;
				}
				$json = function_exists( 'serialize_block_attributes' ) ? serialize_block_attributes( $attrs ) : (string) wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				return '<!-- wp:' . $m[1] . ' ' . $json . ' ' . ( empty( $m[3] ) ? '' : '/' ) . '-->';
			},
			$content
		);
	}
}
