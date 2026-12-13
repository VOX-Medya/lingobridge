<?php
/**
 * Contract for one kind of post data (a page builder, an SEO plugin, custom fields...).
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content;

use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Extracts translatable text from a source post and writes the translation to the target post.
 * Third parties can add adapters with the lingobridge_post_adapters filter.
 */
interface PostAdapter {

	/**
	 * Short unique key used as segment id prefix, e.g. "yoast".
	 *
	 * @return string
	 */
	public function key(): string;

	/**
	 * Human label for reports.
	 *
	 * @return string
	 */
	public function label(): string;

	/**
	 * Whether this adapter has anything to do for the post.
	 *
	 * @param \WP_Post $source Source post.
	 * @return bool
	 */
	public function applies( \WP_Post $source ): bool;

	/**
	 * Segments to translate. Every id must start with key() . ':'.
	 *
	 * @param \WP_Post $source Source post.
	 * @param Context  $ctx    Context.
	 * @return Segment[]
	 */
	public function extract( \WP_Post $source, Context $ctx ): array;

	/**
	 * Write the translation.
	 *
	 * @param \WP_Post             $source       Source post.
	 * @param int                  $target_id    Translated post id.
	 * @param array<string,string> $translations Translations keyed by segment id.
	 * @param Context              $ctx          Context.
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void;

	/**
	 * Meta keys this adapter writes itself; the generic copier leaves them alone.
	 *
	 * @param \WP_Post $source Source post.
	 * @return string[]
	 */
	public function owned_meta_keys( \WP_Post $source ): array;
}
