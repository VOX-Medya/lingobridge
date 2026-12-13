<?php
/**
 * Points links at the translated pages.
 *
 * WPML does this for post content when a translation is published, but not for links in Elementor data
 * or custom fields. A page is often translated before the pages it links to, so such links are
 * looked at again when the job ends.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

use Lingobridge\Wpml\Wpml;
use Lingobridge\Writer\PostWriter;

defined( 'ABSPATH' ) || exit;

/**
 * Link mapping for structured data.
 */
final class Links {

	/**
	 * Post meta on translations with links to pages that had no translation yet. Holds the last job that tried, or 0.
	 */
	public const META = '_lingobridge_links';

	/**
	 * Map every link in a value: Elementor and ACF link fields, and <a href> inside HTML.
	 *
	 * @param mixed   $value Value.
	 * @param Context $ctx   Context.
	 * @return mixed Same shape.
	 */
	public static function map( $value, Context $ctx ) {
		if ( is_string( $value ) ) {
			return false === stripos( $value, 'href=' ) ? $value : self::map_html( $value, $ctx );
		}
		if ( ! is_array( $value ) ) {
			return $value;
		}
		// Elementor 4 stores a link as a typed value with the address inside.
		if ( 'url' === ( $value['$$type'] ?? null ) && is_string( $value['value'] ?? null ) ) {
			$value['value'] = $ctx->map_url( $value['value'] );
			return $value;
		}
		foreach ( $value as $key => $child ) {
			// A "url" next to an "id" is a media file, not a link.
			if ( 'url' === $key && is_string( $child ) && ! isset( $value['id'] ) ) {
				$value[ $key ] = $ctx->map_url( $child );
			} else {
				$value[ $key ] = self::map( $child, $ctx );
			}
		}
		return $value;
	}

	/**
	 * Map the links of an HTML fragment.
	 *
	 * @param string  $html HTML.
	 * @param Context $ctx  Context.
	 * @return string
	 */
	private static function map_html( string $html, Context $ctx ): string {
		return (string) preg_replace_callback(
			'/(<a\s(?:[^<>"\']|"[^"]*"|\'[^\']*\')*?\bhref=)(["\'])(.*?)\2/is',
			static function ( $m ) use ( $ctx ) {
				$url = html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' );
				$new = $ctx->map_url( $url );
				return $new === $url ? $m[0] : $m[1] . $m[2] . esc_attr( $new ) . $m[2];
			},
			$html
		);
	}

	/**
	 * Map the links stored in the meta of a translation.
	 *
	 * @param int     $post_id Translated post.
	 * @param Context $ctx     Context.
	 */
	public static function map_post_meta( int $post_id, Context $ctx ): void {
		foreach ( array_keys( (array) get_post_meta( $post_id ) ) as $key ) {
			$key = (string) $key;
			if ( '_' === $key[0] && '_elementor_data' !== $key ) {
				continue;
			}
			$values = get_post_meta( $post_id, $key, false );
			if ( 1 !== count( $values ) ) {
				continue;
			}
			$old = $values[0];
			if ( '_elementor_data' === $key ) {
				$data = is_string( $old ) ? json_decode( $old, true ) : $old;
				$new  = is_array( $data ) ? self::map( $data, $ctx ) : $data;
				if ( $new !== $data ) {
					update_post_meta( $post_id, $key, wp_slash( (string) wp_json_encode( $new ) ) );
					delete_post_meta( $post_id, '_elementor_css' );
					delete_post_meta( $post_id, '_elementor_element_cache' );
				}
				continue;
			}
			$new = self::map( $old, $ctx );
			if ( $new !== $old ) {
				update_post_meta( $post_id, $key, wp_slash( $new ) );
			}
		}
	}

	/**
	 * Try the links again that had no translated page when they were written.
	 *
	 * @param int    $job_id   Job that has just translated its last item.
	 * @param string $source   Source language.
	 * @param float  $deadline Unix time with microseconds.
	 * @return bool False when time ran out before all posts were done.
	 */
	public static function finish( int $job_id, string $source, float $deadline ): bool {
		global $wpdb;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value <> %s LIMIT 20", self::META, (string) $job_id ) );
			foreach ( $ids as $id ) {
				$id   = (int) $id;
				$lang = Wpml::post_language( $id );
				$ctx  = new Context( $source, $lang, array() );
				if ( '' !== $lang && $lang !== $source ) {
					// The links change the translation's texts: keep its fingerprint valid when it was, or the
					// next "update outdated" run would take the page for a hand-edited one.
					$stored  = (string) get_post_meta( $id, '_lingobridge_target_hash', true );
					$matched = '' !== $stored && PostWriter::target_hash( $id ) === $stored;
					self::map_post_meta( $id, $ctx );
					if ( $matched ) {
						update_post_meta( $id, '_lingobridge_target_hash', PostWriter::target_hash( $id ) );
					}
				}
				if ( $ctx->open_links ) {
					update_post_meta( $id, self::META, (string) $job_id );
				} else {
					delete_post_meta( $id, self::META );
				}
				if ( microtime( true ) >= $deadline ) {
					return false;
				}
			}
		} while ( $ids );
		return true;
	}
}
