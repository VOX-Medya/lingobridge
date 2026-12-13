<?php
/**
 * Outcome of translating one unit.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

defined( 'ABSPATH' ) || exit;

/**
 * Result of a writer call.
 */
final class WriteResult {

	const DONE    = 'done';
	const SKIPPED = 'skipped';

	/**
	 * Status.
	 *
	 * @var string
	 */
	public $status;

	/**
	 * Translated object id (post id, term id or menu id).
	 *
	 * @var int
	 */
	public $target_id;

	/**
	 * Message for the report.
	 *
	 * @var string
	 */
	public $message;

	/**
	 * Constructor.
	 *
	 * @param string $status    Status.
	 * @param int    $target_id Target id.
	 * @param string $message   Message.
	 */
	public function __construct( string $status, int $target_id = 0, string $message = '' ) {
		$this->status    = $status;
		$this->target_id = $target_id;
		$this->message   = $message;
	}
}
