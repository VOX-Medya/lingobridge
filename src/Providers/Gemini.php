<?php
/**
 * Google Gemini API.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Gemini models. The key travels in a header, never in the URL.
 */
class Gemini extends AbstractLlm {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'gemini';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function complete( string $system, string $user, int $max_tokens ): array {
		$url  = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $this->model ) . ':generateContent';
		$data = Http::post_json(
			$url,
			array( 'x-goog-api-key' => $this->key ),
			array(
				'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
				'contents'          => array(
					array(
						'role'  => 'user',
						'parts' => array( array( 'text' => $user ) ),
					),
				),
				'generationConfig'  => array(
					'temperature'      => 0.2,
					'maxOutputTokens'  => $max_tokens,
					'responseMimeType' => 'application/json',
				),
			),
			120
		);

		$candidate = $data['candidates'][0] ?? null;
		if ( ! is_array( $candidate ) ) {
			$reason = $data['promptFeedback']['blockReason'] ?? 'no candidates';
			throw new ProviderError( ProviderError::INVALID_RESPONSE, 'Gemini returned no answer (' . sanitize_text_field( (string) $reason ) . ').' );
		}
		$text = '';
		foreach ( (array) ( $candidate['content']['parts'] ?? array() ) as $part ) {
			if ( is_array( $part ) && isset( $part['text'] ) && empty( $part['thought'] ) ) {
				$text .= (string) $part['text'];
			}
		}
		return array(
			'text'      => $text,
			'truncated' => 'MAX_TOKENS' === ( $candidate['finishReason'] ?? '' ),
		);
	}
}
