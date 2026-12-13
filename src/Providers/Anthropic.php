<?php
/**
 * Anthropic Messages API.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

/**
 * Claude models.
 */
class Anthropic extends AbstractLlm {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'anthropic';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function complete( string $system, string $user, int $max_tokens ): array {
		$data = Http::post_json(
			'https://api.anthropic.com/v1/messages',
			array(
				'x-api-key'         => $this->key,
				'anthropic-version' => '2023-06-01',
			),
			array(
				'model'      => $this->model,
				'max_tokens' => $max_tokens,
				'system'     => $system,
				'messages'   => array(
					array(
						'role'    => 'user',
						'content' => $user,
					),
				),
			),
			120
		);

		$text = '';
		foreach ( (array) ( $data['content'] ?? array() ) as $block ) {
			if ( is_array( $block ) && 'text' === ( $block['type'] ?? '' ) && isset( $block['text'] ) ) {
				$text .= (string) $block['text'];
			}
		}
		return array(
			'text'      => $text,
			'truncated' => 'max_tokens' === ( $data['stop_reason'] ?? '' ),
		);
	}
}
