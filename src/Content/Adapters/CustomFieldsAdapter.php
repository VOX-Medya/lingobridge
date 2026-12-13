<?php
/**
 * Custom fields WPML is told to translate.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

/**
 * Translates string custom fields that are set to "Translate" in WPML's custom field settings
 * and that no other adapter handles.
 */
final class CustomFieldsAdapter implements PostAdapter {

	/**
	 * Meta key in which the block editor keeps footnotes as JSON.
	 */
	const FOOTNOTES = 'footnotes';

	/**
	 * Decode footnotes.
	 *
	 * @param string $json Stored value.
	 * @return array<int,array<string,mixed>>
	 */
	private static function footnotes( string $json ): array {
		$notes = json_decode( $json, true );
		return is_array( $notes ) ? array_values( array_filter( $notes, static fn( $n ): bool => is_array( $n ) && isset( $n['content'] ) && is_string( $n['content'] ) ) ) : array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'cf';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return __( 'Custom fields', 'lingobridge' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		return true;
	}

	/**
	 * Keys to translate.
	 *
	 * @param \WP_Post $source Source.
	 * @param Context  $ctx    Context.
	 * @return string[]
	 */
	private function keys( \WP_Post $source, Context $ctx ): array {
		$owned = (array) $ctx->option( 'owned_meta', array() );
		$keys  = array();
		foreach ( array_keys( (array) get_post_meta( $source->ID ) ) as $key ) {
			$key = (string) $key;
			if ( in_array( $key, $owned, true ) ) {
				continue;
			}
			if ( 2 === Wpml::custom_field_mode( $key ) || self::FOOTNOTES === $key ) {
				$keys[] = $key;
			}
		}
		/**
		 * Filters the custom field keys translated for a post.
		 *
		 * @param string[] $keys   Keys.
		 * @param \WP_Post $source Source post.
		 */
		return (array) apply_filters( 'lingobridge_translated_custom_fields', $keys, $source );
	}

	/**
	 * {@inheritDoc}
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$out = array();
		foreach ( $this->keys( $source, $ctx ) as $key ) {
			$value = get_post_meta( $source->ID, $key, true );
			if ( ! is_string( $value ) || ! Segment::is_translatable( $value ) || is_serialized( $value ) ) {
				continue;
			}
			if ( self::FOOTNOTES === $key ) {
				foreach ( self::footnotes( $value ) as $i => $note ) {
					$out[] = new Segment( 'cf:footnotes:' . $i, $note['content'], Segment::FORMAT_HTML, 'footnote' );
				}
				continue;
			}
			if ( is_array( json_decode( $value, true ) ) ) {
				continue; // Structured data: translating it as text would break it. MetaCopier copies it.
			}
			$format = HtmlField::guess_format( $value );
			foreach ( Segment::FORMAT_HTML === $format ? HtmlField::segments( 'cf:' . $key, $value, 'custom field ' . $key ) : array( new Segment( 'cf:' . $key . '#0', $value, $format, 'custom field ' . $key ) ) as $s ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		foreach ( $this->keys( $source, $ctx ) as $key ) {
			$value = get_post_meta( $source->ID, $key, true );
			if ( ! is_string( $value ) ) {
				continue;
			}
			if ( self::FOOTNOTES === $key ) {
				$notes = self::footnotes( $value );
				foreach ( $notes as $i => $note ) {
					$notes[ $i ]['content'] = $translations[ 'cf:footnotes:' . $i ] ?? $note['content'];
				}
				if ( $notes ) {
					update_post_meta( $target_id, $key, wp_slash( (string) wp_json_encode( $notes, JSON_UNESCAPED_UNICODE ) ) );
				}
				continue;
			}
			$text = HtmlField::join( 'cf:' . $key, $translations, (string) $value );
			if ( null !== $text ) {
				update_post_meta( $target_id, $key, wp_slash( $text ) );
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array();
	}
}
