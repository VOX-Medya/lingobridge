<?php
/**
 * Provider request shapes and answer parsing, with the HTTP layer stubbed.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Providers\Anthropic;
use Lingobridge\Providers\DeepL;
use Lingobridge\Providers\Gemini;
use Lingobridge\Providers\OpenAiCompatible;
use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\Request;
use PHPUnit\Framework\TestCase;

class ProvidersHttpTest extends TestCase {

	/**
	 * Captured requests.
	 *
	 * @var array<int,array>
	 */
	private $sent = array();

	/**
	 * Queued responses.
	 *
	 * @var array<int,array>
	 */
	private $responses = array();

	protected function setUp(): void {
		$this->sent      = array();
		$this->responses = array();
		add_filter( 'pre_http_request', array( $this, 'fake_http' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'fake_http' ), 10 );
	}

	public function fake_http( $pre, $args, $url ) {
		$this->sent[] = array(
			'url'     => $url,
			'headers' => $args['headers'],
			'body'    => json_decode( (string) ( $args['body'] ?? '' ), true ),
		);
		$next = array_shift( $this->responses );
		return array(
			'headers'  => new \WpOrg\Requests\Utility\CaseInsensitiveDictionary( $next['headers'] ?? array() ),
			'body'     => wp_json_encode( $next['body'] ),
			'response' => array( 'code' => $next['code'] ?? 200, 'message' => 'x' ),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function items(): array {
		return array(
			'k1' => array( 'text' => 'Merhaba <x1/>dünya<x2/>', 'context' => 'SEO title', 'max_length' => 60, 'format' => 'plain' ),
			'k2' => array( 'text' => 'konya web ajansı', 'context' => '', 'max_length' => 0, 'format' => 'keyword' ),
		);
	}

	private function req(): Request {
		return new Request( 'tr', 'en', 'Turkish', 'English', 'Web agency', 'more' );
	}

	public function test_openai_request_and_answer() {
		$this->responses[] = array( 'body' => array( 'choices' => array( array( 'finish_reason' => 'stop', 'message' => array( 'content' => '{"translations":[{"id":"1","text":"Hello <x1/>world<x2/>"},{"id":"2","text":"konya web agency"}]}' ) ) ) ) );
		$p   = new OpenAiCompatible( 'openai', 'https://api.openai.com/v1', 'sk-x', 'gpt-test' );
		$out = $p->translate( $this->items(), $this->req() );
		$this->assertSame( array( 'k1' => 'Hello <x1/>world<x2/>', 'k2' => 'konya web agency' ), $out );
		$sent = $this->sent[0];
		$this->assertSame( 'https://api.openai.com/v1/chat/completions', $sent['url'] );
		$this->assertSame( 'Bearer sk-x', $sent['headers']['Authorization'] );
		$this->assertSame( 'json_object', $sent['body']['response_format']['type'] );
		$this->assertArrayHasKey( 'max_completion_tokens', $sent['body'] );
		$user = json_decode( $sent['body']['messages'][1]['content'], true );
		$this->assertSame( 60, $user['items'][0]['max_chars'] );
		$this->assertSame( 'keyword', $user['items'][1]['type'] );
	}

	public function test_openai_compatible_retries_without_json_mode() {
		$this->responses[] = array( 'code' => 400, 'body' => array( 'error' => array( 'message' => "Unknown parameter 'response_format'" ) ) );
		$this->responses[] = array( 'body' => array( 'choices' => array( array( 'finish_reason' => 'stop', 'message' => array( 'content' => '{"translations":[{"id":"1","text":"A"},{"id":"2","text":"B"}]}' ) ) ) ) );
		$p   = new OpenAiCompatible( 'custom', 'http://localhost:11434/v1', '', 'llama', true );
		$out = $p->translate( $this->items(), $this->req() );
		$this->assertSame( 'A', $out['k1'] );
		$this->assertArrayNotHasKey( 'response_format', $this->sent[1]['body'] );
		$this->assertArrayNotHasKey( 'Authorization', $this->sent[1]['headers'] );
	}

	public function test_truncation_is_reported() {
		$this->responses[] = array( 'body' => array( 'choices' => array( array( 'finish_reason' => 'length', 'message' => array( 'content' => '{"translations":[{"id":"1"' ) ) ) ) );
		$p = new OpenAiCompatible( 'openai', 'https://api.openai.com/v1', 'sk-x', 'gpt-test' );
		try {
			$p->translate( $this->items(), $this->req() );
			$this->fail( 'Expected truncation.' );
		} catch ( ProviderError $e ) {
			$this->assertSame( ProviderError::TRUNCATED, $e->kind );
		}
	}

	public function test_http_errors_are_typed_and_keys_redacted() {
		$this->responses[] = array( 'code' => 401, 'body' => array( 'error' => array( 'message' => 'Incorrect API key provided: sk-abcdefghijklmnopqrstuvwxyz' ) ) );
		$p = new OpenAiCompatible( 'openai', 'https://api.openai.com/v1', 'sk-x', 'gpt-test' );
		try {
			$p->translate( $this->items(), $this->req() );
			$this->fail( 'Expected auth error.' );
		} catch ( ProviderError $e ) {
			$this->assertSame( ProviderError::AUTH, $e->kind );
			$this->assertTrue( $e->is_fatal() );
			$this->assertStringNotContainsString( 'abcdefghijkl', $e->getMessage() );
		}
		$this->responses[] = array( 'code' => 429, 'headers' => array( 'retry-after' => '42' ), 'body' => array( 'error' => array( 'message' => 'Rate limit' ) ) );
		try {
			$p->translate( $this->items(), $this->req() );
		} catch ( ProviderError $e ) {
			$this->assertSame( ProviderError::RATE_LIMIT, $e->kind );
			$this->assertSame( 42, $e->retry_after );
			$this->assertTrue( $e->is_retryable() );
		}
	}

	public function test_anthropic_request_and_answer() {
		$this->responses[] = array( 'body' => array( 'stop_reason' => 'end_turn', 'content' => array( array( 'type' => 'text', 'text' => '{"translations":[{"id":"1","text":"Hi"},{"id":"2","text":"kw"}]}' ) ) ) );
		$p   = new Anthropic( 'key-a', 'claude-test' );
		$out = $p->translate( $this->items(), $this->req() );
		$this->assertSame( 'Hi', $out['k1'] );
		$this->assertSame( 'https://api.anthropic.com/v1/messages', $this->sent[0]['url'] );
		$this->assertSame( 'key-a', $this->sent[0]['headers']['x-api-key'] );
		$this->assertStringContainsString( 'formal', $this->sent[0]['body']['system'] );
	}

	public function test_gemini_key_in_header_not_url() {
		$this->responses[] = array( 'body' => array( 'candidates' => array( array( 'finishReason' => 'STOP', 'content' => array( 'parts' => array( array( 'text' => '{"translations":[{"id":"1","text":"Hi"},{"id":"2","text":"kw"}]}' ) ) ) ) ) ) );
		$p   = new Gemini( 'g-key', 'gemini-test' );
		$out = $p->translate( $this->items(), $this->req() );
		$this->assertSame( 'kw', $out['k2'] );
		$this->assertStringNotContainsString( 'g-key', $this->sent[0]['url'] );
		$this->assertSame( 'g-key', $this->sent[0]['headers']['x-goog-api-key'] );
		$this->assertSame( 'application/json', $this->sent[0]['body']['generationConfig']['responseMimeType'] );
	}

	public function test_deepl_uses_xml_tags_and_free_endpoint() {
		$this->responses[] = array( 'body' => array( 'translations' => array( array( 'text' => 'Hello <x1/>world<x2/>' ), array( 'text' => 'kw' ) ) ) );
		$p   = new DeepL( 'abc:fx' );
		$out = $p->translate( $this->items(), new Request( 'tr', 'pt-br', 'Turkish', 'Portuguese', '', 'more' ) );
		$this->assertSame( 'Hello <x1/>world<x2/>', $out['k1'] );
		$this->assertSame( 'https://api-free.deepl.com/v2/translate', $this->sent[0]['url'] );
		$this->assertSame( 'xml', $this->sent[0]['body']['tag_handling'] );
		$this->assertSame( 'PT-BR', $this->sent[0]['body']['target_lang'] );
		$this->assertSame( 'TR', $this->sent[0]['body']['source_lang'] );
		$this->assertSame( 'prefer_more', $this->sent[0]['body']['formality'] );
	}
}
