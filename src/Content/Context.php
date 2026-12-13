<?php
/**
 * What adapters and writers need to know about the current translation.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- wpml_object_id and wpml_permalink are WPML's public hooks.

/**
 * Translation context: languages, options and id mapping helpers.
 */
final class Context {

	/**
	 * Source language.
	 *
	 * @var string
	 */
	public $source;

	/**
	 * Target language.
	 *
	 * @var string
	 */
	public $target;

	/**
	 * Options for this run (post_status, existing, slug_mode...).
	 *
	 * @var array<string,mixed>
	 */
	public $options;

	/**
	 * Notes collected while writing, shown in the report.
	 *
	 * @var string[]
	 */
	public $notes = array();

	/**
	 * Whether a link pointed to a page that has no translation yet.
	 *
	 * @var bool
	 */
	public $open_links = false;

	/**
	 * Constructor.
	 *
	 * @param string              $source  Source language.
	 * @param string              $target  Target language.
	 * @param array<string,mixed> $options Options.
	 */
	public function __construct( string $source, string $target, array $options ) {
		$this->source  = $source;
		$this->target  = $target;
		$this->options = $options;
	}

	/**
	 * Option value.
	 *
	 * @param string $key      Key.
	 * @param mixed  $fallback Value when the option is missing.
	 * @return mixed
	 */
	public function option( string $key, $fallback = null ) {
		return $this->options[ $key ] ?? $fallback;
	}

	/**
	 * Translated post id, or the given fallback.
	 *
	 * @param int $post_id  Source post id.
	 * @param int $fallback Value when no translation exists.
	 * @return int
	 */
	public function map_post( int $post_id, int $fallback = 0 ): int {
		if ( $post_id <= 0 ) {
			return 0;
		}
		$type = get_post_type( $post_id );
		if ( ! $type ) {
			return $fallback;
		}
		$found = Wpml::translation_id( $post_id, $type, $this->target );
		return $found ? $found : $fallback;
	}

	/**
	 * Translated attachment id, or the original (media is usually shared between languages).
	 *
	 * @param int $attachment_id Attachment id.
	 * @return int
	 */
	public function map_attachment( int $attachment_id ): int {
		if ( $attachment_id <= 0 ) {
			return 0;
		}
		$found = (int) apply_filters( 'wpml_object_id', $attachment_id, 'attachment', true, $this->target );
		return $found > 0 ? $found : $attachment_id;
	}

	/**
	 * Translated term id, or the given fallback.
	 *
	 * @param int    $term_id  Source term id.
	 * @param string $taxonomy Taxonomy.
	 * @param int    $fallback Value when no translation exists.
	 * @return int
	 */
	public function map_term( int $term_id, string $taxonomy, int $fallback = 0 ): int {
		if ( $term_id <= 0 ) {
			return 0;
		}
		$found = Wpml::translation_id( $term_id, $taxonomy, $this->target );
		return $found ? $found : $fallback;
	}

	/**
	 * Address a post has, or will have once it is published. WordPress gives drafts a
	 * "?page_id=12" address; stored in a menu or a field it would stay like that after publishing.
	 *
	 * @param int $post_id Post id.
	 * @return string Empty when there is no address.
	 */
	public static function permalink( int $post_id ): string {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return '';
		}
		if ( '' !== $post->post_name && in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
			// WordPress core uses this marker for the address after publishing.
			$post         = clone $post;
			$post->filter = 'sample';
		}
		$link = get_permalink( $post );
		return $link ? $link : '';
	}

	/**
	 * Map an internal URL to its translated counterpart; external URLs are returned unchanged.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public function map_url( string $url ): string {
		// Phone numbers, e-mail addresses and anchors are not pages.
		if ( '' === $url || '#' === $url[0] || preg_match( '#^(?!https?:)[a-z][a-z0-9+.\-]*:#i', $url ) ) {
			return $url;
		}
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( $host && $home && strtolower( (string) $host ) !== strtolower( (string) $home ) ) {
			return $url;
		}
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$translated = $this->map_post( $post_id );
			if ( $translated ) {
				// WPML answers with the address of the original for a draft translation unless its own language is the current one.
				$link = Wpml::in_language( $this->target, static fn() => self::permalink( $translated ) );
				$hash = wp_parse_url( $url, PHP_URL_FRAGMENT );
				return $link ? $link . ( $hash ? '#' . $hash : '' ) : $url;
			}
			// "/en/original-slug/" would not exist: keep the working address until the page is translated.
			$this->open_links = true;
			return $url;
		}
		// Files and core scripts have no language version.
		if ( preg_match( '#/wp-(?:content|includes|admin|json)/|/[^/?\#]+\.[a-z0-9]{2,5}(?:[?\#]|$)#i', (string) preg_replace( '#^https?://[^/]+#i', '', $url ) ) ) {
			return $url;
		}
		$term = $this->term_from_url( $url );
		if ( $term ) {
			$translated = $this->map_term( (int) $term->term_id, $term->taxonomy );
			$link       = $translated ? Wpml::in_language( $this->target, static fn() => get_term_link( $translated, $term->taxonomy ) ) : '';
			if ( ! is_string( $link ) || '' === $link ) {
				$this->open_links = true;
				return $url;
			}
			$hash = wp_parse_url( $url, PHP_URL_FRAGMENT );
			return $link . ( $hash ? '#' . $hash : '' );
		}
		// The home page and post type archives exist in every language. Anything else is an address
		// WordPress does not know (another application, a custom route): a guess could lead nowhere.
		$path  = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		$known = array( trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) );
		foreach ( get_post_types( array( 'has_archive' => true ) ) as $type ) {
			$known[] = trim( (string) wp_parse_url( (string) get_post_type_archive_link( $type ), PHP_URL_PATH ), '/' );
		}
		return in_array( $path, $known, true ) ? (string) apply_filters( 'wpml_permalink', $url, $this->target ) : $url;
	}

	/**
	 * Category, tag or other term whose archive has this address.
	 *
	 * @param string $url Internal URL.
	 * @return \WP_Term|null
	 */
	private function term_from_url( string $url ): ?\WP_Term {
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		if ( '' === $path ) {
			return null;
		}
		return Wpml::in_language(
			$this->source,
			static function () use ( $path ) {
				foreach ( get_taxonomies( array( 'public' => true ) ) as $taxonomy ) {
					$term = get_term_by( 'slug', urldecode( basename( $path ) ), $taxonomy );
					$link = $term instanceof \WP_Term ? get_term_link( $term ) : '';
					if ( is_string( $link ) && trim( (string) wp_parse_url( $link, PHP_URL_PATH ), '/' ) === $path ) {
						return $term;
					}
				}
				return null;
			}
		);
	}
}
