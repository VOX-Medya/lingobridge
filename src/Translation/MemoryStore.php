<?php
/**
 * Translation memory contract.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Translation;

defined( 'ABSPATH' ) || exit;

/**
 * Stores earlier translations of masked segments.
 */
interface MemoryStore {

	/**
	 * Find translations.
	 *
	 * @param string[] $keys Memory keys.
	 * @return array<string,string> Found translations keyed by memory key.
	 */
	public function find( array $keys ): array;

	/**
	 * Save a translation.
	 *
	 * @param string $key      Memory key.
	 * @param string $source   Source language code.
	 * @param string $target   Target language code.
	 * @param string $text     Masked source text.
	 * @param string $result   Masked translation.
	 * @param string $provider Provider id.
	 */
	public function save( string $key, string $source, string $target, string $text, string $result, string $provider ): void;
}
