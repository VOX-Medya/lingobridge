<?php
/**
 * Google Cloud Translation (Basic, v2).
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

/**
 * Google Cloud Translation with HTML format.
 */
class GoogleTranslate implements ProviderInterface {

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Constructor.
	 *
	 * @param string $key API key.
	 */
	public function __construct( string $key ) {
		$this->key = $key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'google';
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_chars(): int {
		return 25000;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_items(): int {
		return 100;
	}

	/**
	 * {@inheritDoc}
	 */
	public function translate( array $items, Request $request ): array {
		$ids  = array_keys( $items );
		$data = Http::post_json(
			'https://translation.googleapis.com/language/translate/v2',
			array( 'X-Goog-Api-Key' => $this->key ),
			array(
				'q'      => array_values( array_map( static fn( array $i ): string => XmlText::encode( $i['text'] ), $items ) ),
				'source' => LanguageCodes::google( $request->source ),
				'target' => LanguageCodes::google( $request->target ),
				'format' => 'html',
			)
		);
		$rows = (array) ( $data['data']['translations'] ?? array() );
		$out  = array();
		foreach ( $ids as $i => $id ) {
			if ( isset( $rows[ $i ]['translatedText'] ) ) {
				$out[ (string) $id ] = XmlText::decode( (string) $rows[ $i ]['translatedText'] );
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): void {
		Http::get_json( 'https://translation.googleapis.com/language/translate/v2/languages', array( 'X-Goog-Api-Key' => $this->key ) );
	}
}
