<?php
/**
 * One piece of text to translate.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Value object: a translatable string plus what the translator should know about it.
 */
final class Segment {

	const FORMAT_PLAIN   = 'plain';
	const FORMAT_HTML    = 'html';
	const FORMAT_KEYWORD = 'keyword';

	/**
	 * Unique id inside one unit (post, term, menu).
	 *
	 * @var string
	 */
	public $id;

	/**
	 * Source text.
	 *
	 * @var string
	 */
	public $text;

	/**
	 * One of the FORMAT_* constants.
	 *
	 * @var string
	 */
	public $format;

	/**
	 * Short note for the translator, e.g. "SEO meta description".
	 *
	 * @var string
	 */
	public $context;

	/**
	 * Soft length limit in characters, 0 for none.
	 *
	 * @var int
	 */
	public $max_length;

	/**
	 * Extra regular expressions whose matches must stay untouched (e.g. Yoast %%title%%).
	 *
	 * @var string[]
	 */
	public $protect;

	/**
	 * Constructor.
	 *
	 * @param string   $id         Segment id.
	 * @param string   $text       Source text.
	 * @param string   $format     Format.
	 * @param string   $context    Translator note.
	 * @param int      $max_length Soft length limit.
	 * @param string[] $protect    Extra protected patterns.
	 */
	public function __construct( string $id, string $text, string $format = self::FORMAT_PLAIN, string $context = '', int $max_length = 0, array $protect = array() ) {
		$this->id         = $id;
		$this->text       = $text;
		$this->format     = $format;
		$this->context    = $context;
		$this->max_length = $max_length;
		$this->protect    = $protect;
	}

	/**
	 * Whether a string is worth sending to a translator at all.
	 *
	 * @param string $text Candidate.
	 * @return bool
	 */
	public static function is_translatable( string $text ): bool {
		$plain = trim( preg_replace( '/<[^>]*>/', ' ', $text ) ?? $text );
		if ( '' === $plain ) {
			return false;
		}
		if ( preg_match( '#^(https?://|mailto:|tel:|/)\S*$#i', $plain ) ) {
			return false;
		}
		if ( preg_match( '/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $plain ) ) {
			return false;
		}
		// Must contain at least one letter in any script.
		return (bool) preg_match( '/\p{L}/u', $plain );
	}
}
