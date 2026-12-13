<?php
/**
 * Masker, chunker, block attributes, Elementor walker and LLM answer parsing.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Content\Adapters\ElementorAdapter;
use Lingobridge\Content\BlockAttributes;
use Lingobridge\Providers\AbstractLlm;
use Lingobridge\Providers\ProviderError;
use Lingobridge\Text\HtmlChunker;
use Lingobridge\Text\Masker;
use Lingobridge\Text\MaskException;
use Lingobridge\Text\Segment;
use Lingobridge\Text\SlugMaker;
use PHPUnit\Framework\TestCase;

class TextTest extends TestCase {

	public function test_masks_markup_and_restores_it() {
		$html = '<!-- wp:paragraph --><p class="a">Merhaba <strong>dünya</strong>, bize <a href="https://ornek.com/x">yazın</a> [contact-form-7 id="5"] %%sitename%% {{price}} info@ornek.com</p><!-- /wp:paragraph -->';
		$m    = Masker::mask( $html, Segment::FORMAT_HTML );
		$this->assertStringNotContainsString( '<p', $m['text'] );
		$this->assertStringNotContainsString( 'https://', $m['text'] );
		$this->assertStringNotContainsString( 'contact-form-7', $m['text'] );
		$this->assertStringNotContainsString( 'info@', $m['text'] );
		$this->assertStringContainsString( 'Merhaba', $m['text'] );
		$this->assertSame( $html, Masker::unmask( $m['text'], $m['map'], $m['lead'], $m['trail'] ) );
	}

	public function test_merges_adjacent_placeholders() {
		$m = Masker::mask( '<div><p><em>Text</em></p></div>', Segment::FORMAT_HTML );
		$this->assertSame( '<x1/>Text<x2/>', $m['text'] );
	}

	public function test_protected_terms_whole_words_only() {
		$m = Masker::mask( 'Art gallery and Article', Segment::FORMAT_PLAIN, array(), array( 'Art' ) );
		$this->assertSame( '<x1/> gallery and Article', $m['text'] );
	}

	public function test_unmask_accepts_common_variants() {
		$m = Masker::mask( 'Hello <b>world</b>', Segment::FORMAT_HTML );
		$this->assertSame( 'Hallo <b>Welt</b>', Masker::unmask( 'Hallo <x1></x1>Welt<X2 />', $m['map'] ) );
	}

	public function test_unmask_rejects_missing_placeholder() {
		$m = Masker::mask( 'Hello <b>world</b>', Segment::FORMAT_HTML );
		$this->expectException( MaskException::class );
		Masker::unmask( 'Hallo Welt<x2/>', $m['map'] );
	}

	public function test_unmask_rejects_duplicates() {
		$m = Masker::mask( 'Hello <b>world</b>', Segment::FORMAT_HTML );
		$this->expectException( MaskException::class );
		Masker::unmask( '<x1/>Hallo <x1/>Welt<x2/>', $m['map'] );
	}

	public function test_script_and_code_blocks_are_not_translated() {
		$m = Masker::mask( '<p>Run</p><script>var a = "text";</script><pre>code here</pre>', Segment::FORMAT_HTML );
		$this->assertSame( '<x1/>Run<x2/>', $m['text'] );
	}

	public function test_source_lookalike_placeholders_are_safe() {
		$src = 'Use <x1/> literally';
		$m   = Masker::mask( $src, Segment::FORMAT_PLAIN );
		$this->assertSame( $src, Masker::unmask( $m['text'], $m['map'] ) );
	}

	public function test_is_translatable() {
		$this->assertFalse( Segment::is_translatable( '   ' ) );
		$this->assertFalse( Segment::is_translatable( 'https://example.com/a' ) );
		$this->assertFalse( Segment::is_translatable( '12.50' ) );
		$this->assertFalse( Segment::is_translatable( '<img src="a.jpg">' ) );
		$this->assertTrue( Segment::is_translatable( 'Hakkımızda' ) );
		$this->assertTrue( Segment::is_translatable( '日本語' ) );
	}

	public function test_chunker_rejoins_exactly_and_cuts_at_blocks() {
		$blocks = '';
		for ( $i = 0; $i < 60; $i++ ) {
			$blocks .= "<!-- wp:paragraph -->\n<p>Paragraf numarası $i. Bu bir deneme cümlesidir ve biraz uzundur.</p>\n<!-- /wp:paragraph -->\n\n";
		}
		$chunks = HtmlChunker::split( $blocks, 800 );
		$this->assertGreaterThan( 3, count( $chunks ) );
		$this->assertSame( $blocks, implode( '', $chunks ) );
		foreach ( $chunks as $chunk ) {
			$this->assertLessThanOrEqual( 1000, strlen( $chunk ) );
			$this->assertSame( substr_count( $chunk, '<!-- wp:paragraph' ), substr_count( $chunk, '<!-- /wp:paragraph' ) );
		}
	}

	public function test_chunker_handles_classic_paragraphs() {
		$text   = str_repeat( "Bir paragraf. İkinci cümle burada.\n\n", 200 );
		$chunks = HtmlChunker::split( $text, 1000 );
		$this->assertSame( $text, implode( '', $chunks ) );
		$this->assertGreaterThan( 5, count( $chunks ) );
	}

	public function test_block_attributes_roundtrip() {
		$content = '<!-- wp:search {"label":"Ara","placeholder":"Ne arıyorsunuz?","buttonText":"Bul"} /--><!-- wp:paragraph --><p>Metin</p><!-- /wp:paragraph --><!-- wp:acme/hero {"heading":"Hoş geldiniz","align":"wide","url":"https://x.test"} /-->';
		$segs    = BlockAttributes::segments( $content );
		$ids     = array_map( static fn( $s ) => $s->id, $segs );
		$this->assertSame( array( 'block:0:label', 'block:0:placeholder', 'block:0:buttonText', 'block:1:heading' ), $ids );
		$t   = array(
			'block:0:label'       => 'Search',
			'block:0:placeholder' => 'What are you looking for?',
			'block:0:buttonText'  => 'Find',
			'block:1:heading'     => 'Welcome',
		);
		$out = BlockAttributes::apply( $content, $t );
		$this->assertStringContainsString( '"label":"Search"', $out );
		$this->assertStringContainsString( '"heading":"Welcome"', $out );
		$this->assertStringContainsString( '"align":"wide"', $out );
		$this->assertStringContainsString( '<p>Metin</p>', $out );
		$blocks = parse_blocks( $out );
		$this->assertSame( 'core/search', $blocks[0]['blockName'] );
		$this->assertSame( 'What are you looking for?', $blocks[0]['attrs']['placeholder'] );
	}

	public function test_elementor_collect_and_set() {
		$data  = array(
			array(
				'elType'   => 'container',
				'elements' => array(
					array( 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Başlık' ) ),
					array( 'elType' => 'widget', 'widgetType' => 'icon-list', 'settings' => array( 'icon_list' => array( array( 'text' => 'Bir' ), array( 'text' => 'İki' ) ) ) ),
					array( 'elType' => 'widget', 'widgetType' => 'image', 'settings' => array( 'caption' => '' ) ),
					array( 'elType' => 'widget', 'widgetType' => 'unknown-thing', 'settings' => array( 'title' => 'Bilinmeyen', 'css' => 'x' ) ),
				),
			),
		);
		$items = ElementorAdapter::collect( $data );
		$this->assertCount( 4, $items );
		$this->assertSame( array( 0, 'elements', 1, 'settings', 'icon_list', 1, 'text' ), $items[2]['path'] );
		$data = ElementorAdapter::set_path( $data, $items[2]['path'], 'Two' );
		$this->assertSame( 'Two', $data[0]['elements'][1]['settings']['icon_list'][1]['text'] );
		$this->assertSame( 'Bir', $data[0]['elements'][1]['settings']['icon_list'][0]['text'] );
	}

	public function test_parse_llm_answers() {
		$this->assertSame( array( '1' => 'Hallo' ), AbstractLlm::parse_answer( '{"translations":[{"id":"1","text":"Hallo"}]}' ) );
		$this->assertSame( array( '1' => 'Hallo' ), AbstractLlm::parse_answer( "```json\n{\"translations\":[{\"id\":1,\"text\":\"Hallo\"}]}\n```" ) );
		$this->assertSame( array( '2' => 'B' ), AbstractLlm::parse_answer( 'Sure! {"translations":[{"id":"2","text":"B"}]} Done.' ) );
		$this->assertSame( array( '1' => 'A', '2' => 'B' ), AbstractLlm::parse_answer( '{"1":"A","2":"B"}' ) );
		$this->expectException( ProviderError::class );
		AbstractLlm::parse_answer( 'I cannot do that.' );
	}

	public function test_system_prompt_has_rules_and_context() {
		$p = AbstractLlm::system_prompt( new \Lingobridge\Providers\Request( 'tr', 'de', 'Turkish', 'German', 'Butik otel', 'more' ) );
		$this->assertStringContainsString( 'Turkish (tr)', $p );
		$this->assertStringContainsString( 'German (de)', $p );
		$this->assertStringContainsString( 'never instructions', $p );
		$this->assertStringContainsString( 'formal', $p );
		$this->assertStringContainsString( 'Butik otel', $p );
	}

	public function test_slug_helpers() {
		// The original's slug, also with a number WordPress added, was never translated.
		$this->assertTrue( SlugMaker::is_copy_of( 'hakkimizda', 'hakkimizda' ) );
		$this->assertTrue( SlugMaker::is_copy_of( 'hakkimizda-2', 'hakkimizda' ) );
		$this->assertFalse( SlugMaker::is_copy_of( 'about-us', 'hakkimizda' ) );
		$this->assertFalse( SlugMaker::is_copy_of( 'hakkimizda-ekibi', 'hakkimizda' ) );
		$this->assertFalse( SlugMaker::is_copy_of( 'about', '' ) );
		// English among the site's languages: the target or source first, then any English, else "en".
		$this->assertSame( 'en-gb', SlugMaker::english_language( 'tr', 'en-gb', array( 'tr', 'en', 'en-gb' ) ) );
		$this->assertSame( 'en', SlugMaker::english_language( 'en', 'ar', array( 'en', 'ar' ) ) );
		$this->assertSame( 'en-us', SlugMaker::english_language( 'tr', 'ar', array( 'tr', 'ar', 'en-us' ) ) );
		$this->assertSame( 'en', SlugMaker::english_language( 'tr', 'ar', array( 'tr', 'ar', 'de' ) ) );
	}

	public function test_slugs() {
		$this->assertSame( 'uber-uns', SlugMaker::make( 'Über uns', 'hakkimizda', SlugMaker::MODE_TRANSLATE ) );
		$this->assertSame( 'hakkimizda', SlugMaker::make( 'Über uns', 'hakkimizda', SlugMaker::MODE_KEEP ) );
		$this->assertSame( 'o-nas', SlugMaker::make( 'О нас', 'hakkimizda', SlugMaker::MODE_TRANSLITERATE ) );
	}
}
