<?php
/**
 * LibreTranslate (self-hosted or hosted).
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

/**
 * LibreTranslate with HTML format, one request per batch.
 */
class LibreTranslate implements ProviderInterface {

	/**
	 * Base URL.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * Optional API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Allow private-network host.
	 *
	 * @var bool
	 */
	private $allow_local;

	/**
	 * Constructor.
	 *
	 * @param string $base_url    Base URL.
	 * @param string $key         API key.
	 * @param bool   $allow_local Allow private host.
	 */
	public function __construct( string $base_url, string $key, bool $allow_local ) {
		$this->base_url    = untrailingslashit( $base_url );
		$this->key         = $key;
		$this->allow_local = $allow_local;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'libretranslate';
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_chars(): int {
		return 8000;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_items(): int {
		return 25;
	}

	/**
	 * {@inheritDoc}
	 */
	public function translate( array $items, Request $request ): array {
		$ids  = array_keys( $items );
		$body = array(
			'q'      => array_values( array_map( static fn( array $i ): string => XmlText::encode( $i['text'] ), $items ) ),
			'source' => LanguageCodes::libre( $request->source ),
			'target' => LanguageCodes::libre( $request->target ),
			'format' => 'html',
		);
		if ( '' !== $this->key ) {
			$body['api_key'] = $this->key;
		}
		$data = Http::post_json( $this->base_url . '/translate', array(), $body, 120, $this->allow_local );
		$list = $data['translatedText'] ?? array();
		$list = is_array( $list ) ? $list : array( $list );
		$out  = array();
		foreach ( $ids as $i => $id ) {
			if ( isset( $list[ $i ] ) && is_string( $list[ $i ] ) ) {
				$out[ (string) $id ] = XmlText::decode( $list[ $i ] );
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): void {
		Http::get_json( $this->base_url . '/languages', array(), 30, $this->allow_local );
	}
}
