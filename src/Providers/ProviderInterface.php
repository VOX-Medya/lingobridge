<?php
/**
 * Translation service contract.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * A translation service. Texts arrive masked: markup is replaced by <xN/> placeholders
 * that must come back unchanged.
 */
interface ProviderInterface {

	/**
	 * Machine id, e.g. "openai".
	 *
	 * @return string
	 */
	public function id(): string;

	/**
	 * Maximum characters of source text per request.
	 *
	 * @return int
	 */
	public function max_batch_chars(): int;

	/**
	 * Maximum number of items per request.
	 *
	 * @return int
	 */
	public function max_batch_items(): int;

	/**
	 * Translate a batch.
	 *
	 * @param array<string, array{text:string,context:string,max_length:int,format?:string}> $items   Keyed by item id.
	 * @param Request                                                                        $request Languages and site context.
	 * @return array<string, string> Translated texts keyed by the same ids. Missing ids mean failure for that item.
	 * @throws ProviderError On failure of the whole call.
	 */
	public function translate( array $items, Request $request ): array;

	/**
	 * Cheap call that proves the key and model work.
	 *
	 * @return void
	 * @throws ProviderError When the connection does not work.
	 */
	public function test_connection(): void;
}
