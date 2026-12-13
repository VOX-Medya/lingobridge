<?php
/**
 * Typed provider failure.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * A failed call to a translation service, with a kind that tells the job engine what to do.
 */
class ProviderError extends \RuntimeException {

	const AUTH             = 'auth';             // Wrong or missing key: stop the job.
	const QUOTA            = 'quota';            // Out of credit: stop the job.
	const RATE_LIMIT       = 'rate_limit';       // Slow down and retry.
	const SERVER           = 'server';           // 5xx: retry.
	const NETWORK          = 'network';          // Timeout or DNS: retry.
	const TRUNCATED        = 'truncated';        // Output cut off: split the batch.
	const INVALID_RESPONSE = 'invalid_response'; // Unreadable output: split, then fail the item.
	const BAD_REQUEST      = 'bad_request';      // Permanent for this input.

	/**
	 * Failure kind.
	 *
	 * @var string
	 */
	public $kind;

	/**
	 * Seconds the service asked us to wait, 0 if unknown.
	 *
	 * @var int
	 */
	public $retry_after;

	/**
	 * Constructor.
	 *
	 * @param string $kind        Kind.
	 * @param string $message     Message (never contains a key).
	 * @param int    $retry_after Seconds to wait.
	 */
	public function __construct( string $kind, string $message, int $retry_after = 0 ) {
		parent::__construct( $message );
		$this->kind        = $kind;
		$this->retry_after = $retry_after;
	}

	/**
	 * Whether the same request may succeed later.
	 *
	 * @return bool
	 */
	public function is_retryable(): bool {
		return in_array( $this->kind, array( self::RATE_LIMIT, self::SERVER, self::NETWORK ), true );
	}

	/**
	 * Whether the whole job must stop until the user fixes something.
	 *
	 * @return bool
	 */
	public function is_fatal(): bool {
		return in_array( $this->kind, array( self::AUTH, self::QUOTA ), true );
	}
}
