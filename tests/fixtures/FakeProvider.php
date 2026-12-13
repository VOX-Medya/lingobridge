<?php
/**
 * Deterministic provider for tests.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\ProviderInterface;
use Lingobridge\Providers\Request;

/**
 * "Translates" by prefixing every run of text between placeholders with [LANG].
 * Texts containing BREAK lose a placeholder; texts containing TRUNC cause a truncated batch.
 */
final class Lingobridge_Fake_Provider implements ProviderInterface {

	/**
	 * Calls made.
	 *
	 * @var array<int,array>
	 */
	public static $calls = array();

	/**
	 * Force an error kind on the next call.
	 *
	 * @var string
	 */
	public static $fail_next = '';

	/**
	 * Max items.
	 *
	 * @var int
	 */
	public static $max_items = 40;

	public function id(): string {
		return 'fake';
	}

	public function max_batch_chars(): int {
		return 5000;
	}

	public function max_batch_items(): int {
		return self::$max_items;
	}

	public function translate( array $items, Request $request ): array {
		self::$calls[] = array( 'count' => count( $items ), 'target' => $request->target, 'items' => $items );
		if ( '' !== self::$fail_next ) {
			$kind            = self::$fail_next;
			self::$fail_next = '';
			throw new ProviderError( $kind, 'forced ' . $kind );
		}
		$out = array();
		foreach ( $items as $id => $item ) {
			if ( count( $items ) > 1 && false !== strpos( $item['text'], 'TRUNC' ) ) {
				throw new ProviderError( ProviderError::TRUNCATED, 'cut off' );
			}
			$text = $item['text'];
			if ( false !== strpos( $text, 'BREAK' ) ) {
				$text = preg_replace( '/<x\d+\/>/', '', $text, 1 );
			}
			$prefix       = '[' . strtoupper( $request->target ) . ']';
			$out[ $id ]   = preg_replace_callback(
				'/(^|<x\d+\/>)(\s*)([^<]*\p{L}[^<]*)/u',
				static fn( $m ) => $m[1] . $m[2] . $prefix . $m[3],
				$text
			);
		}
		return $out;
	}

	public function test_connection(): void {
	}
}
