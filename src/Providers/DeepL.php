<?php
/**
 * DeepL API.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

/**
 * DeepL with XML tag handling so <xN/> placeholders survive.
 */
class DeepL implements ProviderInterface {

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Constructor.
	 *
	 * @param string $key API key. Keys ending in ":fx" use the free endpoint.
	 */
	public function __construct( string $key ) {
		$this->key = $key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'deepl';
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_chars(): int {
		return 30000;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max_batch_items(): int {
		return 50;
	}

	/**
	 * Endpoint for this key.
	 *
	 * @return string
	 */
	private function base(): string {
		return ':fx' === substr( $this->key, -3 ) ? 'https://api-free.deepl.com/v2' : 'https://api.deepl.com/v2';
	}

	/**
	 * {@inheritDoc}
	 */
	public function translate( array $items, Request $request ): array {
		$ids   = array_keys( $items );
		$texts = array();
		foreach ( $items as $item ) {
			$texts[] = XmlText::encode( $item['text'] );
		}

		$body = array(
			'text'                => $texts,
			'target_lang'         => LanguageCodes::deepl_target( $request->target ),
			'source_lang'         => LanguageCodes::deepl_source( $request->source ),
			'tag_handling'        => 'xml',
			'preserve_formatting' => true,
		);
		if ( 'more' === $request->formality || 'less' === $request->formality ) {
			$body['formality'] = 'prefer_' . $request->formality;
		}
		if ( '' !== trim( $request->site_context ) ) {
			$body['context'] = mb_substr( $request->site_context, 0, 2000 );
		}

		$data = Http::post_json( $this->base() . '/translate', array( 'Authorization' => 'DeepL-Auth-Key ' . $this->key ), $body, 90 );
		$rows = (array) ( $data['translations'] ?? array() );

		$out = array();
		foreach ( $ids as $i => $id ) {
			if ( isset( $rows[ $i ]['text'] ) && is_string( $rows[ $i ]['text'] ) ) {
				$out[ (string) $id ] = XmlText::decode( $rows[ $i ]['text'] );
			}
		}
		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): void {
		Http::get_json( $this->base() . '/usage', array( 'Authorization' => 'DeepL-Auth-Key ' . $this->key ) );
	}
}
