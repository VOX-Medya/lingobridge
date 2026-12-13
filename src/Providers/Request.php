<?php
/**
 * Language pair and context for one translation call.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * Value object passed to providers.
 */
final class Request {

	/**
	 * WPML source language code, e.g. "tr".
	 *
	 * @var string
	 */
	public $source;

	/**
	 * WPML target language code, e.g. "en".
	 *
	 * @var string
	 */
	public $target;

	/**
	 * English name of the source language.
	 *
	 * @var string
	 */
	public $source_name;

	/**
	 * English name of the target language.
	 *
	 * @var string
	 */
	public $target_name;

	/**
	 * Site description and tone written by the site owner.
	 *
	 * @var string
	 */
	public $site_context;

	/**
	 * Formality: default, more, less.
	 *
	 * @var string
	 */
	public $formality;

	/**
	 * Constructor.
	 *
	 * @param string $source       Source code.
	 * @param string $target       Target code.
	 * @param string $source_name  Source name.
	 * @param string $target_name  Target name.
	 * @param string $site_context Context.
	 * @param string $formality    Formality.
	 */
	public function __construct( string $source, string $target, string $source_name = '', string $target_name = '', string $site_context = '', string $formality = 'default' ) {
		$this->source       = $source;
		$this->target       = $target;
		$this->source_name  = '' !== $source_name ? $source_name : $source;
		$this->target_name  = '' !== $target_name ? $target_name : $target;
		$this->site_context = $site_context;
		$this->formality    = $formality;
	}
}
