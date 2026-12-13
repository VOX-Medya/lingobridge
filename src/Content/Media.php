<?php
/**
 * Images a post uses, and their translated copies.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the attachments a post shows and points a translation at the attachments of its language.
 */
final class Media {

	/**
	 * Attachment ids a post uses: featured image, product gallery and variation images, block
	 * editor images and Elementor images.
	 *
	 * @param int $post_id Post id.
	 * @return int[]
	 */
	public static function references( int $post_id ): array {
		$ids   = array( (int) get_post_thumbnail_id( $post_id ) );
		$ids   = array_merge( $ids, array_map( 'intval', explode( ',', (string) get_post_meta( $post_id, '_product_image_gallery', true ) ) ) );
		$posts = 'product' !== get_post_type( $post_id ) ? array() : get_posts(
			array(
				'post_type'   => 'product_variation',
				'post_parent' => $post_id,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $posts as $variation ) {
			$ids[] = (int) get_post_thumbnail_id( (int) $variation );
		}

		$content = (string) get_post_field( 'post_content', $post_id );
		if ( preg_match_all( '/wp-image-(\d+)/', $content, $m ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $m[1] ) );
		}
		if ( preg_match_all( '/<!-- wp:(?:image|cover|media-text)\s+(\{.*?\})\s+\/?-->/s', $content, $m ) ) {
			foreach ( $m[1] as $json ) {
				$attrs = json_decode( $json, true );
				foreach ( array( 'id', 'mediaId' ) as $key ) {
					if ( is_array( $attrs ) && isset( $attrs[ $key ] ) && is_numeric( $attrs[ $key ] ) ) {
						$ids[] = (int) $attrs[ $key ];
					}
				}
			}
		}

		if ( preg_match_all( '/<!-- wp:gallery\s+(\{.*?\})\s+-->/s', $content, $m ) ) {
			foreach ( $m[1] as $json ) {
				$attrs = json_decode( $json, true );
				if ( is_array( $attrs ) && isset( $attrs['ids'] ) && is_array( $attrs['ids'] ) ) {
					$ids = array_merge( $ids, array_map( 'intval', $attrs['ids'] ) );
				}
			}
		}

		$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
		if ( is_array( $data ) ) {
			$ids = array_merge( $ids, self::elementor_ids( $data ) );
		}

		$ids = array_values( array_unique( array_filter( $ids ) ) );
		return array_values( array_filter( $ids, static fn( int $id ): bool => 'attachment' === get_post_type( $id ) ) );
	}

	/**
	 * Point block editor images at the attachments of the target language.
	 *
	 * @param string  $content Post content.
	 * @param Context $ctx     Context.
	 * @return string
	 */
	public static function map_content( string $content, Context $ctx ): string {
		$content = (string) preg_replace_callback(
			'/<!-- wp:(image|cover|media-text)\s+(\{.*?\})\s+(\/?)-->/s',
			static function ( array $m ) use ( $ctx ): string {
				$json = (string) preg_replace_callback(
					'/"(id|mediaId)":(\d+)/',
					static fn( array $a ): string => '"' . $a[1] . '":' . $ctx->map_attachment( (int) $a[2] ),
					$m[2]
				);
				return '<!-- wp:' . $m[1] . ' ' . $json . ' ' . $m[3] . '-->';
			},
			$content
		);
		// Galleries keep the ids in an "ids" list and in data-id attributes of their images; only
		// inside a gallery block, because other plugins use data-id for their own things.
		$content = (string) preg_replace_callback(
			'/<!-- wp:gallery\s+(\{.*?\})\s+-->(.*?)<!-- \/wp:gallery -->/s',
			static function ( array $m ) use ( $ctx ): string {
				$json  = (string) preg_replace_callback(
					'/"ids":\[([\d,\s]*)\]/',
					static fn( array $a ): string => '"ids":[' . implode( ',', array_map( static fn( string $id ): int => $ctx->map_attachment( (int) $id ), array_filter( array_map( 'trim', explode( ',', $a[1] ) ), static fn( string $id ): bool => '' !== $id ) ) ) . ']',
					$m[1]
				);
				$inner = (string) preg_replace_callback(
					'/\bdata-id="(\d+)"/',
					static fn( array $a ): string => 'data-id="' . $ctx->map_attachment( (int) $a[1] ) . '"',
					$m[2]
				);
				return '<!-- wp:gallery ' . $json . ' -->' . $inner . '<!-- /wp:gallery -->';
			},
			$content
		);
		return (string) preg_replace_callback(
			'/\bwp-image-(\d+)\b/',
			static fn( array $m ): string => 'wp-image-' . $ctx->map_attachment( (int) $m[1] ),
			$content
		);
	}

	/**
	 * Point Elementor images (image, gallery, background settings) at the attachments of the target language.
	 *
	 * @param array<mixed> $data    Elementor data.
	 * @param Context      $ctx     Context.
	 * @return array<mixed>
	 */
	public static function map_elementor( array $data, Context $ctx ): array {
		if ( self::is_image( $data ) ) {
			$id     = (int) $data['id'];
			$mapped = $ctx->map_attachment( $id );
			if ( $mapped !== $id ) {
				$data['id'] = is_string( $data['id'] ) ? (string) $mapped : $mapped;
				$url        = wp_get_attachment_url( $mapped );
				if ( $url && wp_get_attachment_url( $id ) === $data['url'] ) {
					$data['url'] = $url;
				}
			}
			return $data;
		}
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$data[ $key ] = self::map_elementor( $value, $ctx );
			}
		}
		return $data;
	}

	/**
	 * Attachment ids in Elementor data.
	 *
	 * @param array<mixed> $data Elementor data.
	 * @return int[]
	 */
	private static function elementor_ids( array $data ): array {
		if ( self::is_image( $data ) ) {
			return array( (int) $data['id'] );
		}
		$ids = array();
		foreach ( $data as $value ) {
			if ( is_array( $value ) ) {
				$ids = array_merge( $ids, self::elementor_ids( $value ) );
			}
		}
		return $ids;
	}

	/**
	 * Whether an Elementor array is a media control value: an id next to a file address.
	 * Elements also have an "id", but never a "url" beside it.
	 *
	 * @param array<mixed> $value Array.
	 * @return bool
	 */
	private static function is_image( array $value ): bool {
		return isset( $value['id'], $value['url'] ) && is_numeric( $value['id'] ) && (int) $value['id'] > 0 && is_string( $value['url'] ) && 'attachment' === get_post_type( (int) $value['id'] );
	}
}
