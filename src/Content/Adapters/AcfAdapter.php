<?php
/**
 * Advanced Custom Fields.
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
 * Translates ACF text, textarea, WYSIWYG and link titles, including inside repeaters,
 * groups and flexible content, by walking the field definitions and the stored meta keys.
 */
final class AcfAdapter implements PostAdapter {

	/**
	 * Cache of collected fields per post.
	 *
	 * @var array<int,array<int,array{meta:string,type:string,label:string}>>
	 */
	private $cache = array();

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'acf';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'ACF';
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		return function_exists( 'get_field_objects' ) && ! empty( $this->fields( $source->ID ) );
	}

	/**
	 * Translatable fields of a post as meta keys.
	 *
	 * @param int $post_id Post id.
	 * @return array<int,array{meta:string,type:string,label:string}>
	 */
	private function fields( int $post_id ): array {
		if ( isset( $this->cache[ $post_id ] ) ) {
			return $this->cache[ $post_id ];
		}
		$out     = array();
		$objects = function_exists( 'get_field_objects' ) ? get_field_objects( $post_id, false, false ) : array();
		foreach ( (array) $objects as $field ) {
			if ( is_array( $field ) && ! empty( $field['name'] ) ) {
				$this->walk( $post_id, $field, (string) $field['name'], $out );
			}
		}
		$this->cache[ $post_id ] = $out;
		return $out;
	}

	/**
	 * Walk one field definition.
	 *
	 * @param int                                                    $post_id Post id.
	 * @param array<string,mixed>                                    $field   Field definition.
	 * @param string                                                 $meta    Meta key of this field instance.
	 * @param array<int,array{meta:string,type:string,label:string}> $out     Collected fields.
	 */
	private function walk( int $post_id, array $field, string $meta, array &$out ): void {
		$type  = (string) ( $field['type'] ?? '' );
		$label = (string) ( $field['label'] ?? $field['name'] ?? '' );

		switch ( $type ) {
			case 'text':
			case 'textarea':
			case 'wysiwyg':
			case 'link':
				// The site set this field to "copy" or "don't translate" in WPML (for example a CSS class):
				// leave it to MetaCopier, which follows that setting.
				if ( in_array( Wpml::custom_field_mode( $meta ), array( 0, 1, 3 ), true ) ) {
					return;
				}
				$out[] = array(
					'meta'  => $meta,
					'type'  => $type,
					'label' => $label,
				);
				return;

			case 'repeater':
				$count = (int) get_post_meta( $post_id, $meta, true );
				for ( $i = 0; $i < $count; $i++ ) {
					foreach ( (array) ( $field['sub_fields'] ?? array() ) as $sub ) {
						if ( is_array( $sub ) && ! empty( $sub['name'] ) ) {
							$this->walk( $post_id, $sub, $meta . '_' . $i . '_' . $sub['name'], $out );
						}
					}
				}
				return;

			case 'group':
				foreach ( (array) ( $field['sub_fields'] ?? array() ) as $sub ) {
					if ( is_array( $sub ) && ! empty( $sub['name'] ) ) {
						$this->walk( $post_id, $sub, $meta . '_' . $sub['name'], $out );
					}
				}
				return;

			case 'flexible_content':
				$layouts = array();
				foreach ( (array) ( $field['layouts'] ?? array() ) as $layout ) {
					if ( is_array( $layout ) && ! empty( $layout['name'] ) ) {
						$layouts[ $layout['name'] ] = (array) ( $layout['sub_fields'] ?? array() );
					}
				}
				foreach ( (array) get_post_meta( $post_id, $meta, true ) as $i => $layout_name ) {
					foreach ( $layouts[ $layout_name ] ?? array() as $sub ) {
						if ( is_array( $sub ) && ! empty( $sub['name'] ) ) {
							$this->walk( $post_id, $sub, $meta . '_' . $i . '_' . $sub['name'], $out );
						}
					}
				}
				return;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$out = array();
		foreach ( $this->fields( $source->ID ) as $f ) {
			$value = get_post_meta( $source->ID, $f['meta'], true );
			$id    = 'acf:' . $f['meta'];
			if ( 'link' === $f['type'] ) {
				if ( is_array( $value ) && ! empty( $value['title'] ) && is_string( $value['title'] ) ) {
					$out[] = new Segment( $id . '#0', $value['title'], Segment::FORMAT_PLAIN, 'link text: ' . $f['label'] );
				}
				continue;
			}
			if ( ! is_string( $value ) || ! Segment::is_translatable( $value ) ) {
				continue;
			}
			$format = 'wysiwyg' === $f['type'] ? Segment::FORMAT_HTML : HtmlField::guess_format( $value );
			if ( Segment::FORMAT_HTML === $format ) {
				foreach ( HtmlField::segments( $id, $value, $f['label'] ) as $s ) {
					$out[] = $s;
				}
			} else {
				$out[] = new Segment( $id . '#0', $value, $format, $f['label'] );
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		foreach ( $this->fields( $source->ID ) as $f ) {
			$value = get_post_meta( $source->ID, $f['meta'], true );
			$text  = HtmlField::join( 'acf:' . $f['meta'], $translations, is_string( $value ) ? $value : '' );
			if ( null === $text ) {
				// Nothing to translate (a number, an address, a link without text): keep the value.
				if ( 'link' === $f['type'] && is_array( $value ) && ! empty( $value['url'] ) ) {
					$value['url'] = $ctx->map_url( (string) $value['url'] );
				}
				// An emptied field is emptied in the translation too, but no new empty fields are created.
				if ( '' !== $value || metadata_exists( 'post', $target_id, $f['meta'] ) ) {
					update_post_meta( $target_id, $f['meta'], wp_slash( $value ) );
				}
				continue;
			}
			if ( 'link' === $f['type'] ) {
				if ( is_array( $value ) ) {
					$value['title'] = $text;
					if ( ! empty( $value['url'] ) ) {
						$value['url'] = $ctx->map_url( (string) $value['url'] );
					}
					update_post_meta( $target_id, $f['meta'], wp_slash( $value ) );
				}
				continue;
			}
			update_post_meta( $target_id, $f['meta'], wp_slash( $text ) );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array_column( $this->fields( $source->ID ), 'meta' );
	}
}
