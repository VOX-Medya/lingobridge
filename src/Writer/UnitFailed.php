<?php
/**
 * A unit could not be translated completely.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

defined( 'ABSPATH' ) || exit;

/**
 * Thrown when some segments failed; nothing is written for the unit.
 */
class UnitFailed extends \RuntimeException {
}
