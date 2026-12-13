<?php
/**
 * Any service that speaks the OpenAI chat completions API.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Support\Http;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * OpenAI, OpenRouter, DeepSeek, Mistral, Groq, Ollama, LM Studio and other compatible endpoints.
 */
class OpenAiCompatible extends AbstractLlm {

	/**
	 * Provider id.
	 *
	 * @var string
	 */
	private $id;

	/**
	 * Base URL ending in /v1 (no trailing slash).
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * Whether the host may be on a private network.
	 *
	 * @var bool
	 */
	private $allow_local;

	/**
	 * Whether to ask for JSON mode. Turned off automatically if the service rejects it.
	 *
	 * @var bool
	 */
	private $json_mode = true;

	/**
	 * Constructor.
	 *
	 * @param string $id          Provider id.
	 * @param string $base_url    Base URL.
	 * @param string $key         API key (may be empty for local servers).
	 * @param string $model       Model id.
	 * @param bool   $allow_local Allow private-network host.
	 */
	public function __construct( string $id, string $base_url, string $key, string $model, bool $allow_local = false ) {
		parent::__construct( $key, $model );
		$this->id          = $id;
		$this->base_url    = untrailingslashit( $base_url );
		$this->allow_local = $allow_local;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function complete( string $system, string $user, int $max_tokens ): array {
		$headers = array();
		if ( '' !== $this->key ) {
			$headers['Authorization'] = 'Bearer ' . $this->key;
		}
		if ( 'openrouter' === $this->id ) {
			// Names the app in the owner's own OpenRouter statistics. The site address is not sent.
			$headers['X-Title'] = 'Lingobridge';
		}

		$body = array(
			'model'    => $this->model,
			'messages' => array(
				array(
					'role'    => 'system',
					'content' => $system,
				),
				array(
					'role'    => 'user',
					'content' => $user,
				),
			),
		);
		// Reasoning models reject temperature and max_tokens; use the newer field and leave sampling to defaults.
		if ( 'openai' === $this->id ) {
			// Reasoning models spend part of this budget on thinking before they answer.
			$body['max_completion_tokens'] = $max_tokens + 4000;
		} else {
			$body['max_tokens']  = $max_tokens;
			$body['temperature'] = 0.2;
		}
		if ( $this->json_mode ) {
			$body['response_format'] = array( 'type' => 'json_object' );
		}

		try {
			$data = Http::post_json( $this->base_url . '/chat/completions', $headers, $body, 120, $this->allow_local );
		} catch ( ProviderError $e ) {
			if ( $this->json_mode && ProviderError::BAD_REQUEST === $e->kind && false !== stripos( $e->getMessage(), 'response_format' ) ) {
				$this->json_mode = false;
				return $this->complete( $system, $user, $max_tokens );
			}
			throw $e;
		}

		$choice = $data['choices'][0] ?? null;
		if ( ! is_array( $choice ) ) {
			throw new ProviderError( ProviderError::INVALID_RESPONSE, 'The service answer had no choices.' );
		}
		$content = $choice['message']['content'] ?? '';
		return array(
			'text'      => is_string( $content ) ? $content : '',
			'truncated' => 'length' === ( $choice['finish_reason'] ?? '' ),
		);
	}

	/**
	 * List model ids offered by the endpoint.
	 *
	 * @return string[]
	 * @throws ProviderError On failure.
	 */
	public function list_models(): array {
		$headers = '' !== $this->key ? array( 'Authorization' => 'Bearer ' . $this->key ) : array();
		$data    = Http::get_json( $this->base_url . '/models', $headers, 30, $this->allow_local );
		$ids     = array();
		foreach ( (array) ( $data['data'] ?? array() ) as $row ) {
			if ( is_array( $row ) && isset( $row['id'] ) && is_string( $row['id'] ) ) {
				$ids[] = $row['id'];
			}
		}
		sort( $ids );
		return $ids;
	}
}
