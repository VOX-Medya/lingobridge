<?php
/**
 * Raised when a translation lost or invented placeholders.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder validation failure.
 */
class MaskException extends \RuntimeException {
}
