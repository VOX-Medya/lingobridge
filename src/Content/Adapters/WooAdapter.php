<?php
/**
 * WooCommerce products with WooCommerce Multilingual.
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
 * Translates what WooCommerce Multilingual leaves to the translator: the names and values of a
 * product's own attributes and the descriptions of its variations. WooCommerce Multilingual itself
 * creates the translated variations and copies prices, stock and global attributes.
 */
final class WooAdapter implements PostAdapter {

	/**
	 * Adapter key.
	 *
	 * @return string
	 */
	public function key(): string {
		return 'woo';
	}

	/**
	 * Label for error messages.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Product details', 'lingobridge' );
	}

	/**
	 * Whether this is a product and WooCommerce Multilingual is active.
	 *
	 * @param \WP_Post $source Source post.
	 * @return bool
	 */
	public function applies( \WP_Post $source ): bool {
		return 'product' === $source->post_type && defined( 'WCML_VERSION' );
	}

	/**
	 * The product's own (non-taxonomy) attributes.
	 *
	 * @param int $post_id Product id.
	 * @return array<string,array<string,mixed>>
	 */
	private static function local_attributes( int $post_id ): array {
		$attrs = get_post_meta( $post_id, '_product_attributes', true );
		if ( ! is_array( $attrs ) ) {
			return array();
		}
		return array_filter( $attrs, static fn( $a ): bool => is_array( $a ) && empty( $a['is_taxonomy'] ) );
	}

	/**
	 * Variations of a product.
	 *
	 * @param int $post_id Product id.
	 * @return int[]
	 */
	private static function variations( int $post_id ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'   => 'product_variation',
					'post_parent' => $post_id,
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
					'orderby'     => 'menu_order ID',
					'order'       => 'ASC',
				)
			)
		);
	}

	/**
	 * Texts of a product (or its translation) this adapter handles, for change detection: the
	 * product's own attributes, their translated names and the variation descriptions, each
	 * variation under the id of its original so a source and its translation line up.
	 *
	 * @param int $post_id Product id.
	 * @return string[]
	 */
	public static function texts( int $post_id ): array {
		if ( 'product' !== get_post_type( $post_id ) ) {
			return array();
		}
		$out = array();
		foreach ( self::local_attributes( $post_id ) as $key => $attr ) {
			$out[] = 'attr:' . $key . '=' . ( $attr['name'] ?? '' ) . '|' . ( $attr['value'] ?? '' );
		}
		$labels = get_post_meta( $post_id, 'attr_label_translations', true );
		if ( is_array( $labels ) && $labels ) {
			$out[] = 'labels=' . wp_json_encode( $labels, JSON_UNESCAPED_UNICODE );
		}
		$descriptions = array();
		foreach ( self::variations( $post_id ) as $variation ) {
			$text = (string) get_post_meta( $variation, '_variation_description', true );
			if ( '' !== $text ) {
				$descriptions[ Wpml::original_post( $variation ) ] = $text;
			}
		}
		ksort( $descriptions );
		foreach ( $descriptions as $original => $text ) {
			$out[] = 'variation:' . $original . '=' . $text;
		}
		return $out;
	}

	/**
	 * Split an attribute value into its options.
	 *
	 * @param string $value Value.
	 * @return string[]
	 */
	private static function options( string $value ): array {
		return array_map( 'trim', explode( '|', $value ) );
	}

	/**
	 * Segments.
	 *
	 * @param \WP_Post $source Source post.
	 * @param Context  $ctx    Context.
	 * @return Segment[]
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$segments = array();
		$i        = 0;
		foreach ( self::local_attributes( $source->ID ) as $attr ) {
			$name = (string) ( $attr['name'] ?? '' );
			if ( Segment::is_translatable( $name ) ) {
				$segments[] = new Segment( 'woo:name:' . $i, $name, Segment::FORMAT_PLAIN, 'product attribute name, e.g. "Material"' );
			}
			// Values used by variations must match the variations' own values, so they stay as they are.
			if ( empty( $attr['is_variation'] ) ) {
				foreach ( self::options( (string) ( $attr['value'] ?? '' ) ) as $j => $option ) {
					if ( Segment::is_translatable( $option ) ) {
						$segments[] = new Segment( 'woo:value:' . $i . ':' . $j, $option, Segment::FORMAT_PLAIN, 'value of the product attribute "' . $name . '"' );
					}
				}
			}
			++$i;
		}
		foreach ( self::variations( $source->ID ) as $variation ) {
			$text = (string) get_post_meta( $variation, '_variation_description', true );
			if ( Segment::is_translatable( $text ) ) {
				$segments[] = new Segment( 'woo:variation:' . $variation, $text, HtmlField::guess_format( $text ), 'description of one product variant' );
			}
		}
		return $segments;
	}

	/**
	 * Write the translations after WooCommerce Multilingual has synchronised the product.
	 *
	 * @param \WP_Post             $source       Source post.
	 * @param int                  $target_id    Translated product.
	 * @param array<string,string> $translations Translations.
	 * @param Context              $ctx          Context.
	 * @return void
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		// Creates or updates the translated variations and copies prices, stock and global attributes.
		// WooCommerce Multilingual runs this itself only for products saved in the admin.
		do_action( 'wcml_synchronize_product_translations', $source, array( $target_id ), array( $target_id => $ctx->target ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce Multilingual's own action.
		if ( self::variations( $source->ID ) && ! self::variations( $target_id ) ) {
			$ctx->notes[] = __( 'WooCommerce Multilingual did not create the variations of this product. Open the product in WooCommerce Multilingual to check it.', 'lingobridge' );
		}

		$attrs  = get_post_meta( $target_id, '_product_attributes', true );
		$attrs  = is_array( $attrs ) ? $attrs : array();
		$labels = get_post_meta( $target_id, 'attr_label_translations', true );
		$labels = is_array( $labels ) ? $labels : array();
		$i      = 0;
		foreach ( self::local_attributes( $source->ID ) as $key => $attr ) {
			if ( isset( $translations[ 'woo:name:' . $i ] ) ) {
				$labels[ $ctx->target ][ $key ] = $translations[ 'woo:name:' . $i ];
			}
			if ( isset( $attrs[ $key ] ) && empty( $attr['is_variation'] ) ) {
				$options = self::options( (string) ( $attr['value'] ?? '' ) );
				foreach ( $options as $j => $option ) {
					$options[ $j ] = $translations[ 'woo:value:' . $i . ':' . $j ] ?? $option;
				}
				$attrs[ $key ]['value'] = implode( ' | ', $options );
			}
			++$i;
		}
		if ( $attrs ) {
			update_post_meta( $target_id, '_product_attributes', wp_slash( $attrs ) );
		}
		if ( $labels ) {
			update_post_meta( $target_id, 'attr_label_translations', wp_slash( $labels ) );
		}

		foreach ( self::variations( $source->ID ) as $variation ) {
			$text = $translations[ 'woo:variation:' . $variation ] ?? null;
			$copy = Wpml::translation_id( $variation, 'product_variation', $ctx->target );
			if ( null !== $text && $copy ) {
				update_post_meta( $copy, '_variation_description', wp_slash( $text ) );
			}
		}

		$gallery = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $source->ID, '_product_image_gallery', true ) ) ) );
		if ( $gallery ) {
			update_post_meta( $target_id, '_product_image_gallery', implode( ',', array_map( array( $ctx, 'map_attachment' ), $gallery ) ) );
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $target_id );
		}
	}

	/**
	 * Meta keys this adapter writes itself.
	 *
	 * @param \WP_Post $source Source post.
	 * @return string[]
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array( 'attr_label_translations', '_product_image_gallery' );
	}
}
