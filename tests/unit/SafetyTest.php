<?php
/**
 * Regression tests for the 2026-12 review: markup added by the service, scripts in long pages,
 * attributes, links, footnotes, Elementor 4, error handling.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Content\Adapters\CustomFieldsAdapter;
use Lingobridge\Content\Adapters\ElementorAdapter;
use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Plugin;
use Lingobridge\Providers\DeepL;
use Lingobridge\Providers\Request;
use Lingobridge\Providers\XmlText;
use Lingobridge\Settings;
use Lingobridge\Text\HtmlChunker;
use Lingobridge\Text\Masker;
use Lingobridge\Text\MaskException;
use Lingobridge\Text\Segment;
use Lingobridge\Text\SlugMaker;
use Lingobridge\Translation\Memory;
use Lingobridge\Translation\NullMemory;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Translation\PipelineResult;
use PHPUnit\Framework\TestCase;

class SafetyTest extends TestCase {

	/**
	 * Provider that answers with a callback.
	 *
	 * @param callable $answer Receives the masked text.
	 * @return Lingobridge\Providers\ProviderInterface
	 */
	private static function provider( callable $answer ) {
		return new class( $answer ) implements Lingobridge\Providers\ProviderInterface {
			private $answer;
			public function __construct( $answer ) {
				$this->answer = $answer;
			}
			public function id(): string {
				return 'callback';
			}
			public function max_batch_chars(): int {
				return 5000;
			}
			public function max_batch_items(): int {
				return 40;
			}
			public function translate( array $items, Request $request ): array {
				return array_map( fn( $i ) => ( $this->answer )( $i['text'] ), $items );
			}
			public function test_connection(): void {
			}
		};
	}

	/**
	 * @dataProvider injected_markup
	 */
	public function test_markup_added_by_the_service_is_rejected( string $format, string $added ) {
		add_shortcode( 'lb_test', '__return_empty_string' );
		$pipeline = new Pipeline( self::provider( static fn( $t ) => $t . $added ), new NullMemory() );
		$result   = $pipeline->translate( array( new Segment( 'core:x', 'Merhaba <b>dünya</b>', $format ) ), new Request( 'tr', 'en' ) );
		$this->assertFalse( $result->ok(), $added );
		$this->assertArrayNotHasKey( 'core:x', $result->translations );
	}

	public function injected_markup(): array {
		return array(
			array( Segment::FORMAT_HTML, '<script>alert(1)</script>' ),
			array( Segment::FORMAT_HTML, '<img src=x onerror=alert(1)>' ),
			array( Segment::FORMAT_HTML, '<img src=x onerror=alert(1) ' ),
			array( Segment::FORMAT_HTML, '</div>' ),
			array( Segment::FORMAT_HTML, '<!-- wp:html -->' ),
			array( Segment::FORMAT_HTML, '[lb_test ids="1"]' ),
			array( Segment::FORMAT_PLAIN, '<b onclick="alert(1)">' ),
			array( Segment::FORMAT_PLAIN, '<svg/onload=alert(1)>' ),
		);
	}

	public function test_plain_text_that_looks_like_markup_is_accepted() {
		$pipeline = new Pipeline( self::provider( static fn( $t ) => $t ), new NullMemory() );
		foreach ( array( 'Merhaba <b>dünya</b>', 'a < b ve c > d', 'x<y ise', '5 <3 sevgi', '[Not] önemli' ) as $text ) {
			$result = $pipeline->translate( array( new Segment( 'core:x', $text, Segment::FORMAT_PLAIN ) ), new Request( 'tr', 'en' ) );
			$this->assertSame( $text, $result->translations['core:x'] ?? null, $text );
		}
	}

	public function test_poisoned_memory_is_not_used() {
		$memory = new class() implements Lingobridge\Translation\MemoryStore {
			public function find( array $keys ): array {
				return array_fill_keys( $keys, 'Hello <script>x</script>' );
			}
			public function save( string $key, string $source, string $target, string $text, string $result, string $provider ): void {
			}
		};
		$result = ( new Pipeline( self::provider( static fn() => 'Hello' ), $memory ) )->translate( array( new Segment( 'core:x', 'Merhaba' ) ), new Request( 'tr', 'en' ) );
		$this->assertSame( 'Hello', $result->translations['core:x'] );
		$this->assertSame( 0, $result->memory_hits );
	}

	public function test_long_pages_never_cut_scripts_comments_or_tags() {
		$script = "<script>\nvar a = 'Merhaba';\n\nvar b = '<p>Metin</p>';\n\n" . str_repeat( "console.log('satır. Yeni cümle.');\n\n", 200 ) . '</script>';
		$tag    = '<div x-data="{ html: \'<p>iç</p>\', big: a > b }">Metin</div>';
		$html   = str_repeat( "<p>Uzun bir paragraf. İkinci cümle.</p>\n\n", 60 ) . $script . $tag . str_repeat( "<p>Devam eden metin.</p>\n\n", 60 );
		$chunks = HtmlChunker::split( $html, 1000 );
		$this->assertSame( $html, implode( '', $chunks ) );
		$this->assertCount( 1, array_filter( $chunks, static fn( $c ) => false !== strpos( $c, $script ) ) );
		$this->assertCount( 1, array_filter( $chunks, static fn( $c ) => false !== strpos( $c, $tag ) ) );
		foreach ( $chunks as $chunk ) {
			$this->assertStringNotContainsString( 'console', Masker::mask( $chunk, Segment::FORMAT_HTML )['text'] );
		}
	}

	public function test_long_multibyte_paragraph_is_cut_at_sentences() {
		foreach ( array( str_repeat( 'Şığ öğüt çok uzun bir cümledir. ', 400 ), str_repeat( 'هذه جملة طويلة. ', 600 ), str_repeat( '这是一个很长的句子。', 600 ) ) as $text ) {
			$chunks = HtmlChunker::split( $text, 1000 );
			$this->assertSame( $text, implode( '', $chunks ) );
			$this->assertGreaterThan( 5, count( $chunks ) );
			foreach ( $chunks as $chunk ) {
				$this->assertSame( 1, preg_match( '//u', $chunk ) );
			}
		}
	}

	public function test_attribute_values_may_contain_angle_brackets() {
		$html = '<div x-show="count > 3" data-x=\'a > b\'>Görünen metin</div>';
		$m    = Masker::mask( $html, Segment::FORMAT_HTML );
		$this->assertSame( '<x1/>Görünen metin<x2/>', $m['text'] );
		$this->assertSame( str_replace( 'Görünen metin', 'Visible text', $html ), Masker::unmask( '<x1/>Visible text<x2/>', $m['map'] ) );
	}

	public function test_tags_with_unbalanced_quotes_are_still_masked() {
		$m = Masker::mask( '<p title="açık>Metin</p>', Segment::FORMAT_HTML );
		$this->assertSame( '<x1/>Metin<x2/>', $m['text'] );
	}

	public function test_verse_is_translated_but_code_is_not() {
		$this->assertSame( '<x1/>Bir şiir<x2/>', Masker::mask( '<pre class="wp-block-verse">Bir şiir</pre>', Segment::FORMAT_HTML )['text'] );
		$this->assertFalse( Masker::has_translatable_text( Masker::mask( '<pre class="wp-block-code"><code>echo merhaba</code></pre>', Segment::FORMAT_HTML )['text'] ) );
	}

	public function test_protected_term_with_ampersand_matches_html() {
		$this->assertSame( '<x1/> mağazası', Masker::mask( 'H&amp;M mağazası', Segment::FORMAT_HTML, array(), array( 'H&M' ) )['text'] );
	}

	public function test_readable_attributes_are_translated() {
		$html = '<p>Giriş <a href="/x" title="Daha fazla">oku</a></p><img src="a.jpg" alt="Kırmızı &quot;araba&quot;"/><img src="b.jpg" alt="IMG_1234"/><script>var t = \'<img alt="dokunma">\';</script>';
		$segs = HtmlField::segments( 'core:content', $html, 'x' );
		$t    = array();
		foreach ( $segs as $s ) {
			$t[ $s->id ] = $s->text;
		}
		$this->assertContains( 'Daha fazla', $t );
		$this->assertContains( 'Kırmızı "araba"', $t );
		$this->assertNotContains( 'IMG_1234', $t );
		$this->assertNotContains( 'dokunma', $t );
		$t[ array_search( 'Daha fazla', $t, true ) ]        = 'Read "more"';
		$t[ array_search( 'Kırmızı "araba"', $t, true ) ] = 'Red car" onload="x';
		$out = HtmlField::join( 'core:content', $t, $html );
		$this->assertStringContainsString( 'title="Read &quot;more&quot;"', $out );
		$this->assertStringContainsString( 'alt="Red car&quot; onload=&quot;x"', $out );
		$this->assertStringContainsString( 'alt="IMG_1234"', $out );
	}

	public function test_elementor_4_elements_are_translated() {
		$data  = array(
			array(
				'elType'     => 'widget',
				'widgetType' => 'e-heading',
				'settings'   => array(
					'tag'   => array( '$$type' => 'string', 'value' => 'h2' ),
					'title' => array( '$$type' => 'escaped-html', 'value' => 'Yeni başlık' ),
				),
			),
			array(
				'elType'     => 'widget',
				'widgetType' => 'e-button',
				'settings'   => array( 'text' => array( '$$type' => 'html-v3', 'value' => array( 'content' => array( '$$type' => 'string', 'value' => 'Teklif al' ), 'children' => array() ) ) ),
			),
		);
		$items = ElementorAdapter::collect( $data );
		$this->assertSame( array( 'Yeni başlık', 'Teklif al' ), array_column( $items, 'text' ) );
		$data = ElementorAdapter::set_path( $data, $items[1]['path'], 'Get a quote' );
		$this->assertSame( 'Get a quote', $data[1]['settings']['text']['value']['content']['value'] );
		$this->assertSame( 'string', $data[1]['settings']['text']['value']['content']['$$type'] );
	}

	public function test_unknown_elementor_widgets_are_named() {
		$data = array( array( 'elType' => 'container', 'elements' => array( array( 'elType' => 'widget', 'widgetType' => 'ozel-kutu' ), array( 'elType' => 'widget', 'widgetType' => 'heading' ) ) ) );
		$this->assertSame( array( 'ozel-kutu' ), ElementorAdapter::unknown_widgets( $data ) );
	}

	/**
	 * @dataProvider untouched_urls
	 */
	public function test_urls_without_a_language_version_stay_unchanged( string $url ) {
		$this->assertSame( $url, ( new Context( 'tr', 'en', array() ) )->map_url( $url ) );
	}

	public function untouched_urls(): array {
		return array( array( 'tel:+903320000000' ), array( 'mailto:info@ornek.com' ), array( '#iletisim' ), array( 'whatsapp://send?text=x' ), array( 'https://baska.example/sayfa' ), array( '/wp-content/uploads/katalog.pdf' ) );
	}

	public function test_home_page_links_go_to_the_language_home() {
		$map = static fn( $url ) => ( new Context( 'tr', 'en', array() ) )->map_url( $url );
		$this->assertStringContainsString( 'lang=en', $map( home_url( '/' ) ) );
		$this->assertStringContainsString( 'lang=en', $map( '/' ) );
		$this->assertSame( home_url( '/ozel-uygulama/' ), $map( home_url( '/ozel-uygulama/' ) ) );
	}

	public function test_slug_has_no_percent_sign() {
		$this->assertSame( '100-local-50-off', SlugMaker::make( '100 local %50 off', 'x', SlugMaker::MODE_TRANSLATE ) );
		$this->assertStringNotContainsString( '%25', SlugMaker::make( 'خصم %50', 'x', SlugMaker::MODE_TRANSLATE ) );
	}

	public function test_memory_key_depends_on_formality() {
		$this->assertNotSame( Memory::key( 'a', 'tr', 'de', 'plain', 'more' ), Memory::key( 'a', 'tr', 'de', 'plain', 'less' ) );
		$this->assertSame( Memory::key( 'a', 'tr', 'de', 'plain' ), Memory::key( 'a', 'tr', 'de', 'plain', 'default' ) );
	}

	public function test_memory_only_reuses_entries_since_the_given_time() {
		global $wpdb;
		$key = Memory::key( 'eski', 'tr', 'en', 'plain' );
		( new Memory() )->save( $key, 'tr', 'en', 'eski', 'old', 'fake' );
		$wpdb->update( Memory::table(), array( 'created_at' => '2020-01-01 00:00:00' ), array( 'hash' => $key ) );
		$this->assertSame( array( $key => 'old' ), ( new Memory() )->find( array( $key ) ) );
		$this->assertSame( array(), ( new Memory( '2026-01-01 00:00:00' ) )->find( array( $key ) ) );
		( new Memory() )->save( $key, 'tr', 'en', 'eski', 'new', 'fake' );
		$this->assertSame( array( $key => 'new' ), ( new Memory( '2026-01-01 00:00:00' ) )->find( array( $key ) ) );
		$wpdb->delete( Memory::table(), array( 'hash' => $key ) );
	}

	public function test_same_error_is_reported_once() {
		$r         = new PipelineResult();
		$r->errors = array( 'core:content#0' => 'Boş.', 'core:content#1' => 'Boş.', 'core:title' => 'Uzun.' );
		$this->assertSame( 'İçerik: Boş.; İçerik: Uzun.', $r->error_summary( array( 'core' => 'İçerik' ) ) );
	}

	public function test_markup_services_get_escaped_text() {
		foreach ( array( 'Ar-Ge & <x1/>Tasarım<x2/> &amp; 5 < 6', 'R&amp;D "x"' ) as $text ) {
			$sent = XmlText::encode( $text );
			$this->assertNotFalse( simplexml_load_string( '<r>' . $sent . '</r>' ) );
			$this->assertSame( $text, XmlText::decode( $sent ) );
		}
		$body   = '';
		$filter = static function ( $pre, $args ) use ( &$body ) {
			$body = $args['body'];
			return array( 'response' => array( 'code' => 200 ), 'headers' => array(), 'body' => wp_json_encode( array( 'translations' => array( array( 'text' => 'R&amp;D &lt;x' ) ) ) ) );
		};
		add_filter( 'pre_http_request', $filter, 10, 2 );
		$out = ( new DeepL( 'test:fx' ) )->translate( array( 'a' => array( 'text' => 'Ar-Ge & x', 'context' => '', 'max_length' => 0, 'format' => 'plain' ) ), new Request( 'tr', 'en' ) );
		remove_filter( 'pre_http_request', $filter, 10 );
		$this->assertSame( array( 'Ar-Ge &amp; x' ), json_decode( $body, true )['text'] );
		$this->assertSame( 'R&D <x', $out['a'] );
	}

	/**
	 * @dataProvider http_429
	 */
	public function test_speed_limits_are_not_taken_for_an_empty_account( string $message, string $kind ) {
		$seen   = array();
		$filter = static function ( $pre, $args ) use ( $message, &$seen ) {
			$seen = $args;
			return array( 'response' => array( 'code' => 429 ), 'headers' => array(), 'body' => wp_json_encode( array( 'error' => array( 'message' => $message ) ) ) );
		};
		add_filter( 'pre_http_request', $filter, 10, 2 );
		try {
			Lingobridge\Support\Http::get_json( 'https://api.example.com/', array() );
			$this->fail( 'No error' );
		} catch ( Lingobridge\Providers\ProviderError $e ) {
			$this->assertSame( $kind, $e->kind );
		} finally {
			remove_filter( 'pre_http_request', $filter, 10 );
		}
		$this->assertSame( 0, $seen['redirection'], 'The key must not follow redirects.' );
	}

	public function http_429(): array {
		return array(
			array( 'Quota exceeded for metric generate_requests_per_minute, please retry in 12s', 'rate_limit' ),
			array( 'Rate limit reached', 'rate_limit' ),
			array( 'You exceeded your current quota, please check your plan and billing details.', 'quota' ),
			array( 'Insufficient balance', 'quota' ),
		);
	}

	public function test_long_settings_keep_whole_characters() {
		$clean = Settings::sanitize( array( 'site_context' => 'a' . str_repeat( 'ğ', 2500 ) ) );
		$this->assertSame( 2000, mb_strlen( $clean['site_context'] ) );
		$this->assertSame( 1, preg_match( '//u', $clean['site_context'] ) );
	}

	public function test_primary_category_copied_by_wpml_is_mapped() {
		$src = wp_insert_term( 'Ana kategori ' . wp_rand(), 'category' );
		$dst = wp_insert_term( 'Main category ' . wp_rand(), 'category' );
		$row = Lingobridge_WPML_Mock::row( (int) $src['term_taxonomy_id'], 'tax_category' );
		Lingobridge_WPML_Mock::set( array( 'element_id' => $dst['term_taxonomy_id'], 'element_type' => 'tax_category', 'trid' => $row['trid'], 'language_code' => 'en', 'source_language_code' => 'tr' ) );
		Lingobridge_WPML_Mock::$current = 'en';
		$post                           = wp_insert_post( array( 'post_title' => 'x', 'post_status' => 'draft' ) );
		Lingobridge_WPML_Mock::$current = 'tr';
		$this->assertSame( (string) $dst['term_id'], apply_filters( 'wpml_sync_custom_field_copied_value', (string) $src['term_id'], 1, $post, '_yoast_wpseo_primary_category' ) );
		$this->assertSame( (string) $src['term_id'], apply_filters( 'wpml_sync_custom_field_copied_value', (string) $src['term_id'], 1, $post, 'baska_alan' ) );
		wp_delete_post( $post, true );
		wp_delete_term( $src['term_id'], 'category' );
		wp_delete_term( $dst['term_id'], 'category' );
	}

	public function test_repeated_text_keeps_its_own_links() {
		$calls    = 0;
		$pipeline = new Pipeline(
			self::provider(
				static function ( $t ) use ( &$calls ) {
					++$calls;
					return str_replace( 'Devamını oku', 'Read more', $t );
				}
			),
			new NullMemory()
		);
		$result = $pipeline->translate(
			array(
				new Segment( 'a', ' <a href="https://a.test/bir">Devamını oku</a>', Segment::FORMAT_HTML ),
				new Segment( 'b', '<a href="https://a.test/iki" class="btn">Devamını oku</a> ', Segment::FORMAT_HTML ),
			),
			new Request( 'tr', 'en' )
		);
		$this->assertSame( 1, $calls, 'The same text is still sent once.' );
		$this->assertSame( ' <a href="https://a.test/bir">Read more</a>', $result->translations['a'] );
		$this->assertSame( '<a href="https://a.test/iki" class="btn">Read more</a> ', $result->translations['b'] );
	}
}
