<?php
/**
 * JSON over HTTP with typed errors.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Support;

use Lingobridge\Providers\ProviderError;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Thin wrapper around the WordPress HTTP API.
 */
final class Http {

	/**
	 * POST a JSON body and decode the JSON answer.
	 *
	 * @param string               $url         Endpoint.
	 * @param array<string,string> $headers     Headers.
	 * @param array<mixed>         $body        Body (encoded as JSON).
	 * @param int                  $timeout     Seconds.
	 * @param bool                 $allow_local Allow private-network hosts (self-hosted models).
	 * @return array<mixed>
	 * @throws ProviderError On transport or HTTP error.
	 */
	public static function post_json( string $url, array $headers, array $body, int $timeout = 90, bool $allow_local = false ): array {
		$args = array(
			'timeout' => $timeout,
			'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
			'body'    => wp_json_encode( $body ),
		);
		return self::send( 'POST', $url, $args, $allow_local );
	}

	/**
	 * POST a form-encoded body and decode the JSON answer.
	 *
	 * @param string               $url         Endpoint.
	 * @param array<string,string> $headers     Headers.
	 * @param string               $body        Encoded body.
	 * @param int                  $timeout     Seconds.
	 * @param bool                 $allow_local Allow private-network hosts.
	 * @return array<mixed>
	 * @throws ProviderError On error.
	 */
	public static function post_form( string $url, array $headers, string $body, int $timeout = 90, bool $allow_local = false ): array {
		$args = array(
			'timeout' => $timeout,
			'headers' => array_merge( array( 'Content-Type' => 'application/x-www-form-urlencoded' ), $headers ),
			'body'    => $body,
		);
		return self::send( 'POST', $url, $args, $allow_local );
	}

	/**
	 * GET and decode the JSON answer.
	 *
	 * @param string               $url         Endpoint.
	 * @param array<string,string> $headers     Headers.
	 * @param int                  $timeout     Seconds.
	 * @param bool                 $allow_local Allow private-network hosts.
	 * @return array<mixed>
	 * @throws ProviderError On error.
	 */
	public static function get_json( string $url, array $headers = array(), int $timeout = 30, bool $allow_local = false ): array {
		return self::send(
			'GET',
			$url,
			array(
				'timeout' => $timeout,
				'headers' => $headers,
			),
			$allow_local
		);
	}

	/**
	 * Perform the request.
	 *
	 * @param string       $method      Method.
	 * @param string       $url         URL.
	 * @param array<mixed> $args        wp_remote_* arguments.
	 * @param bool         $allow_local Allow private-network hosts.
	 * @return array<mixed>
	 * @throws ProviderError On error.
	 */
	private static function send( string $method, string $url, array $args, bool $allow_local ): array {
		$args['method'] = $method;
		// The request carries the API key; it must not follow a redirect to another host.
		$args['redirection'] = 0;
		$response            = $allow_local ? wp_remote_request( $url, $args ) : wp_safe_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new ProviderError( ProviderError::NETWORK, $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( $code >= 200 && $code < 300 ) {
			if ( ! is_array( $data ) ) {
				throw new ProviderError( ProviderError::INVALID_RESPONSE, 'The service returned a non-JSON answer.' );
			}
			return $data;
		}

		$message = self::error_message( $data, $raw, $code );
		$retry   = (int) wp_remote_retrieve_header( $response, 'retry-after' );

		if ( 401 === $code || 403 === $code ) {
			throw new ProviderError( ProviderError::AUTH, $message );
		}
		// Out of money or out of the monthly allowance. "Quota exceeded … per minute" is only a speed limit.
		$used_up = preg_match( '/insufficient|credit|billing|quota/i', $message ) && ! preg_match( '/per[ _-]?(?:second|minute|hour|day)|rate[ _-]?limit|retry in/i', $message );
		if ( 402 === $code || 456 === $code || $used_up ) {
			throw new ProviderError( ProviderError::QUOTA, $message );
		}
		if ( 429 === $code ) {
			throw new ProviderError( ProviderError::RATE_LIMIT, $message, $retry );
		}
		if ( $code >= 500 || 408 === $code || 0 === $code ) {
			throw new ProviderError( ProviderError::SERVER, $message, $retry );
		}
		throw new ProviderError( ProviderError::BAD_REQUEST, $message );
	}

	/**
	 * Extract a short, key-free error message.
	 *
	 * @param mixed  $data Decoded body.
	 * @param string $raw  Raw body.
	 * @param int    $code Status.
	 * @return string
	 */
	private static function error_message( $data, string $raw, int $code ): string {
		$msg = '';
		if ( is_array( $data ) ) {
			if ( isset( $data['error']['message'] ) && is_string( $data['error']['message'] ) ) {
				$msg = $data['error']['message'];
			} elseif ( isset( $data['error'] ) && is_string( $data['error'] ) ) {
				$msg = $data['error'];
			} elseif ( isset( $data['message'] ) && is_string( $data['message'] ) ) {
				$msg = $data['message'];
			}
		}
		if ( '' === $msg ) {
			$msg = wp_strip_all_tags( mb_substr( $raw, 0, 300 ) );
		}
		// Never echo anything that looks like a credential.
		$msg = (string) preg_replace( '/\b(sk|key|AIza|xai|gsk)[-_A-Za-z0-9]{12,}\b/', '[redacted]', $msg );
		return sprintf( 'HTTP %d: %s', $code, mb_substr( $msg, 0, 300 ) );
	}
}
