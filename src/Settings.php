<?php
/**
 * Plugin settings.
 *
 * @package Lingobridge
 */

namespace Lingobridge;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and stores the settings array.
 */
final class Settings {

	const OPTION = 'lingobridge_settings';

	/**
	 * Default values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'provider'        => 'openai',
			'models'          => array(
				'openai'     => 'gpt-4.1-mini',
				'openrouter' => 'openai/gpt-4.1-mini',
				'deepseek'   => 'deepseek-chat',
				'mistral'    => 'mistral-small-latest',
				'groq'       => 'llama-3.3-70b-versatile',
				'custom'     => 'llama3.1',
				'anthropic'  => 'claude-haiku-4-5',
				'gemini'     => 'gemini-2.5-flash',
			),
			'custom_base_url' => 'http://localhost:11434/v1',
			'libre_base_url'  => 'https://libretranslate.com',
			'allow_local'     => false,
			'site_context'    => '',
			'formality'       => 'default',
			'protected_terms' => '',
			'post_status'     => 'draft',
			'existing'        => 'skip',
			'slug_mode'       => 'translate',
			'source_statuses' => array( 'publish' ),
			'use_memory'      => true,
			'debug'           => false,
			'delete_data'     => false,
			'ui_language'     => '',
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$saved            = get_option( self::OPTION, array() );
		$saved            = is_array( $saved ) ? $saved : array();
		$defaults         = self::defaults();
		$merged           = array_merge( $defaults, $saved );
		$merged['models'] = array_merge( $defaults['models'], is_array( $saved['models'] ?? null ) ? $saved['models'] : array() );
		return $merged;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	/**
	 * Protected terms as a list.
	 *
	 * @return string[]
	 */
	public static function protected_terms(): array {
		$lines = preg_split( '/[\r\n,]+/', (string) self::get( 'protected_terms' ) );
		$lines = array_map( 'trim', is_array( $lines ) ? $lines : array() );
		$lines = array_values( array_unique( array_filter( $lines, static fn( string $l ): bool => '' !== $l ) ) );
		// Longest first so "WP Rocket Pro" wins over "WP Rocket".
		usort( $lines, static fn( string $a, string $b ): int => mb_strlen( $b ) - mb_strlen( $a ) );
		return $lines;
	}

	/**
	 * Validate raw input from the settings form.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$current  = self::all();
		$defaults = self::defaults();
		$out      = $current;

		$providers = array_keys( Providers\Registry::definitions() );
		if ( isset( $input['provider'] ) && in_array( $input['provider'], $providers, true ) ) {
			$out['provider'] = $input['provider'];
		}

		if ( isset( $input['models'] ) && is_array( $input['models'] ) ) {
			foreach ( $input['models'] as $provider => $model ) {
				$provider = sanitize_key( (string) $provider );
				if ( isset( $defaults['models'][ $provider ] ) ) {
					$model                      = trim( sanitize_text_field( (string) $model ) );
					$out['models'][ $provider ] = '' !== $model ? $model : $defaults['models'][ $provider ];
				}
			}
		}

		foreach ( array( 'custom_base_url', 'libre_base_url' ) as $url_key ) {
			if ( isset( $input[ $url_key ] ) ) {
				$url             = esc_url_raw( trim( (string) $input[ $url_key ] ), array( 'http', 'https' ) );
				$out[ $url_key ] = '' !== $url ? $url : $defaults[ $url_key ];
			}
		}

		if ( isset( $input['site_context'] ) ) {
			$out['site_context'] = mb_substr( sanitize_textarea_field( (string) $input['site_context'] ), 0, 2000 );
		}
		if ( isset( $input['protected_terms'] ) ) {
			$out['protected_terms'] = mb_substr( sanitize_textarea_field( (string) $input['protected_terms'] ), 0, 5000 );
		}

		$choices = array(
			'formality'   => array( 'default', 'more', 'less' ),
			'post_status' => array( 'draft', 'publish', 'source' ),
			'existing'    => array( 'skip', 'outdated', 'overwrite' ),
			'slug_mode'   => array( 'translate', 'transliterate', 'english', 'keep' ),
		);
		foreach ( $choices as $key => $allowed ) {
			if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true ) ) {
				$out[ $key ] = $input[ $key ];
			}
		}

		if ( isset( $input['ui_language'] ) ) {
			$language           = (string) $input['ui_language'];
			$out['ui_language'] = isset( I18n::languages()[ $language ] ) ? $language : '';
		}

		if ( isset( $input['source_statuses'] ) && is_array( $input['source_statuses'] ) ) {
			$statuses               = array_intersect( array_map( 'sanitize_key', $input['source_statuses'] ), array( 'publish', 'private', 'future', 'draft', 'pending' ) );
			$out['source_statuses'] = $statuses ? array_values( $statuses ) : array( 'publish' );
		}

		// Checkboxes are only present when ticked; the form sends a marker so we know it was submitted.
		if ( ! empty( $input['_form'] ) ) {
			foreach ( array( 'allow_local', 'use_memory', 'debug', 'delete_data' ) as $flag ) {
				$out[ $flag ] = ! empty( $input[ $flag ] );
			}
		}

		if ( isset( $input['api_keys'] ) && is_array( $input['api_keys'] ) ) {
			foreach ( $input['api_keys'] as $provider => $key ) {
				$provider = sanitize_key( (string) $provider );
				$key      = trim( (string) $key );
				if ( '' === $key || ! in_array( $provider, $providers, true ) ) {
					continue; // Empty field keeps the stored key.
				}
				if ( '__delete__' === $key ) {
					Secrets::delete( $provider );
					continue;
				}
				Secrets::set( $provider, sanitize_text_field( $key ) );
			}
		}

		return $out;
	}

	/**
	 * Save validated settings.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function update( array $input ): array {
		$clean = self::sanitize( $input );
		update_option( self::OPTION, $clean );
		return $clean;
	}
}
