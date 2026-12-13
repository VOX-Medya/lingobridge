<?php
/**
 * Memory that remembers nothing.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Translation;

defined( 'ABSPATH' ) || exit;

/**
 * Used when translation memory is turned off, and in tests.
 */
final class NullMemory implements MemoryStore {

	/**
	 * {@inheritDoc}
	 */
	public function find( array $keys ): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function save( string $key, string $source, string $target, string $text, string $result, string $provider ): void {
	}
}
