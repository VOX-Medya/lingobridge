<?php
/**
 * Administrator translation memory routes.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Rest;

use Lingobridge\Text\MaskException;
use Lingobridge\Text\Masker;
use Lingobridge\Translation\Memory;

defined( 'ABSPATH' ) || exit;

/**
 * List, edit and delete individual masked translations.
 */
final class MemoryController {

	/** Register routes. */
	public static function register(): void {
		$permission                    = array( self::class, 'can' );
		$positive                      = array(
			'validate_callback' => static function ( $value ) {
				return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^[0-9]+$/D', (string) $value ) && (float) $value >= 1 && (float) $value <= PHP_INT_MAX;
			},
			'sanitize_callback' => static function ( $value ) {
				return (int) $value;
			},
		);
		$string                        = array(
			'default'           => '',
			'validate_callback' => static function ( $value ) {
				return is_string( $value );
			},
			'sanitize_callback' => static function ( $value ) {
				return sanitize_text_field( $value );
			},
		);
		$language                      = $string;
		$language['validate_callback'] = static function ( $value ) {
			return is_string( $value ) && ( '' === $value || preg_match( '/^[a-zA-Z0-9_-]{1,20}$/D', $value ) );
		};
		$per_page                      = $positive;
		$per_page['default']           = 20;
		$per_page['sanitize_callback'] = static function ( $value ) {
			return min( 100, (int) $value );
		};
		register_rest_route(
			Controller::NS,
			'/memory',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'listing' ),
				'permission_callback' => $permission,
				'args'                => array(
					'page'     => array_merge( $positive, array( 'default' => 1 ) ),
					'per_page' => $per_page,
					'search'   => $string,
					'source'   => $language,
					'target'   => $language,
				),
			)
		);
		register_rest_route(
			Controller::NS,
			'/memory/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'edit' ),
					'permission_callback' => $permission,
					'args'                => array(
						'id'          => array( 'sanitize_callback' => 'absint' ),
						'target_text' => array(
							'required'          => true,
							'validate_callback' => static function ( $value ) {
								return is_string( $value );
							},
							// Preserve placeholders, whitespace and punctuation exactly as submitted.
							'sanitize_callback' => static function ( $value ) {
								return $value;
							},
						),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( self::class, 'remove' ),
					'permission_callback' => $permission,
					'args'                => array( 'id' => array( 'sanitize_callback' => 'absint' ) ),
				),
			)
		);
	}

	/**
	 * Only administrators may read and change the memory.
	 *
	 * @return bool
	 */
	public static function can(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET /memory.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function listing( \WP_REST_Request $request ): \WP_REST_Response {
		$result          = Memory::page( $request->get_params() );
		$result['pages'] = (int) ceil( $result['total'] / (int) $request['per_page'] );
		$result['pairs'] = Memory::pairs();
		return rest_ensure_response( $result );
	}

	/**
	 * POST /memory/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function edit( \WP_REST_Request $request ) {
		$id   = (int) $request['id'];
		$item = Memory::get( $id );
		if ( ! $item ) {
			return self::missing();
		}
		$text = $request['target_text'];
		if ( '' === trim( $text ) ) {
			return new \WP_Error( 'lingobridge_tm_empty', __( 'Translated text cannot be empty.', 'lingobridge' ), array( 'status' => 400 ) );
		}
		preg_match_all( '/<x(\d+)\/>/', $item['source_text'], $matches );
		$map = array();
		foreach ( $matches[1] as $number ) {
			$map[ (int) $number ] = 'tag';
		}
		try {
			Masker::unmask( $text, $map, '', '', $item['source_text'] );
		} catch ( MaskException $error ) {
			return new \WP_Error( 'lingobridge_tm_tags', __( 'Keep every tag like <x1/> exactly once and add no new markup.', 'lingobridge' ), array( 'status' => 400 ) );
		}
		if ( ! Memory::update_target( $id, $text ) ) {
			return new \WP_Error( 'lingobridge_tm_save', __( 'The entry could not be saved. Please try again.', 'lingobridge' ), array( 'status' => 500 ) );
		}
		$item = Memory::get( $id );
		return $item ? rest_ensure_response( $item ) : self::missing();
	}

	/**
	 * DELETE /memory/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function remove( \WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( ! Memory::get( $id ) ) {
			return self::missing();
		}
		if ( ! Memory::delete( $id ) ) {
			return new \WP_Error( 'lingobridge_tm_delete', __( 'The entry could not be deleted. Please try again.', 'lingobridge' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response(
			array(
				'deleted' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * Error for an unknown entry.
	 *
	 * @return \WP_Error
	 */
	private static function missing(): \WP_Error {
		return new \WP_Error( 'lingobridge_tm_missing', __( 'Translation memory entry not found.', 'lingobridge' ), array( 'status' => 404 ) );
	}
}
