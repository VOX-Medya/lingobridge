<?php
/**
 * Outcome of a pipeline run.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Translation;

defined( 'ABSPATH' ) || exit;

/**
 * Translations and per-segment errors.
 */
final class PipelineResult {

	/**
	 * Translated text keyed by segment id.
	 *
	 * @var array<string,string>
	 */
	public $translations = array();

	/**
	 * Error message keyed by segment id.
	 *
	 * @var array<string,string>
	 */
	public $errors = array();

	/**
	 * Segments served from translation memory.
	 *
	 * @var int
	 */
	public $memory_hits = 0;

	/**
	 * Whether every segment was translated.
	 *
	 * @return bool
	 */
	public function ok(): bool {
		return empty( $this->errors );
	}

	/**
	 * Short summary of the errors for the report.
	 *
	 * @param array<string,string> $labels Optional human labels per segment id prefix.
	 * @return string
	 */
	public function error_summary( array $labels = array() ): string {
		// The same problem in many fields of one page is one line in the report.
		$all = array();
		foreach ( $this->errors as $id => $message ) {
			$prefix = (string) strtok( (string) $id, ':' );
			$label  = $labels[ $prefix ] ?? $id;

			$all[ $label . ': ' . $message ] = true;
		}
		$parts = array_slice( array_keys( $all ), 0, 3 );
		$more  = count( $all ) - count( $parts );
		if ( $more > 0 ) {
			/* translators: %d: number of further errors */
			$parts[] = sprintf( _n( 'and %d more', 'and %d more', $more, 'lingobridge' ), $more );
		}
		return implode( '; ', $parts );
	}
}
