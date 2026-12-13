<?php
/**
 * Encrypted storage of API keys.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Stores API keys encrypted with libsodium (authenticated encryption).
 *
 * Keys can also be set in wp-config.php, which always wins:
 * define( 'LINGOBRIDGE_API_KEY_OPENAI', '...' );
 */
final class Secrets {

	const OPTION = 'lingobridge_secrets';

	/**
	 * Constant name for a provider.
	 *
	 * @param string $provider Provider id.
	 * @return string
	 */
	public static function constant_name( string $provider ): string {
		return 'LINGOBRIDGE_API_KEY_' . strtoupper( str_replace( '-', '_', $provider ) );
	}

	/**
	 * Whether the key comes from wp-config.php.
	 *
	 * @param string $provider Provider id.
	 * @return bool
	 */
	public static function from_constant( string $provider ): bool {
		$name = self::constant_name( $provider );
		return defined( $name ) && '' !== (string) constant( $name );
	}

	/**
	 * Read a key.
	 *
	 * @param string $provider Provider id.
	 * @return string Empty when not set or unreadable.
	 */
	public static function get( string $provider ): string {
		if ( self::from_constant( $provider ) ) {
			return (string) constant( self::constant_name( $provider ) );
		}
		$all = get_option( self::OPTION, array() );
		if ( ! is_array( $all ) || empty( $all[ $provider ] ) ) {
			return '';
		}
		return self::decrypt( (string) $all[ $provider ] );
	}

	/**
	 * Whether a key exists.
	 *
	 * @param string $provider Provider id.
	 * @return bool
	 */
	public static function has( string $provider ): bool {
		return '' !== self::get( $provider );
	}

	/**
	 * Store a key.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      Plain key.
	 */
	public static function set( string $provider, string $key ): void {
		$all              = get_option( self::OPTION, array() );
		$all              = is_array( $all ) ? $all : array();
		$all[ $provider ] = self::encrypt( $key );
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Remove a key.
	 *
	 * @param string $provider Provider id.
	 */
	public static function delete( string $provider ): void {
		$all = get_option( self::OPTION, array() );
		if ( is_array( $all ) && isset( $all[ $provider ] ) ) {
			unset( $all[ $provider ] );
			update_option( self::OPTION, $all, false );
		}
	}

	/**
	 * Safe display form: last four characters only.
	 *
	 * @param string $provider Provider id.
	 * @return string
	 */
	public static function hint( string $provider ): string {
		$key = self::get( $provider );
		if ( '' === $key ) {
			return '';
		}
		return '••••' . substr( $key, -4 );
	}

	/**
	 * Encryption key derived from the site's salts or a dedicated constant.
	 *
	 * @return string 32 bytes.
	 */
	private static function crypto_key(): string {
		$material = defined( 'LINGOBRIDGE_ENCRYPTION_KEY' ) ? (string) LINGOBRIDGE_ENCRYPTION_KEY : wp_salt( 'secure_auth' );
		return hash( 'sha256', 'lingobridge|' . $material, true );
	}

	/**
	 * Encrypt.
	 *
	 * @param string $plain Plain text.
	 * @return string
	 */
	private static function encrypt( string $plain ): string {
		if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
			// Sodium is bundled with PHP 7.2+ and polyfilled by WordPress; this is a last resort.
			return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = sodium_crypto_secretbox( $plain, $nonce, self::crypto_key() );
		return 'v1:' . base64_encode( $nonce . $box ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt.
	 *
	 * @param string $stored Stored value.
	 * @return string Empty if it cannot be read (for example after the salts changed).
	 */
	private static function decrypt( string $stored ): string {
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			return (string) base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		}
		if ( 0 !== strpos( $stored, 'v1:' ) || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, 3 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( $box, $nonce, self::crypto_key() );
		return false === $plain ? '' : $plain;
	}
}
