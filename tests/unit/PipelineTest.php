<?php
/**
 * Pipeline behaviour with a fake provider.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Translation\MemoryStore;
use Lingobridge\Translation\NullMemory;
use Lingobridge\Translation\Pipeline;
use PHPUnit\Framework\TestCase;

class ArrayMemory implements MemoryStore {
	public $rows = array();
	public function find( array $keys ): array {
		return array_intersect_key( $this->rows, array_flip( $keys ) );
	}
	public function save( string $key, string $source, string $target, string $text, string $result, string $provider ): void {
		$this->rows[ $key ] = $result;
	}
}

class PipelineTest extends TestCase {

	protected function setUp(): void {
		Lingobridge_Fake_Provider::$calls     = array();
		Lingobridge_Fake_Provider::$fail_next = '';
		Lingobridge_Fake_Provider::$max_items = 40;
	}

	private function req(): Request {
		return new Request( 'tr', 'en', 'Turkish', 'English' );
	}

	public function test_translates_html_and_keeps_structure() {
		$p   = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$res = $p->translate( array( new Segment( 'a', '<p>Merhaba <b>dünya</b></p>', Segment::FORMAT_HTML ) ), $this->req() );
		$this->assertTrue( $res->ok() );
		$this->assertSame( '<p>[EN]Merhaba <b>[EN]dünya</b></p>', $res->translations['a'] );
	}

	public function test_untranslatable_segments_pass_through_without_calls() {
		$p   = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$res = $p->translate( array( new Segment( 'a', '<img src="x.jpg">', Segment::FORMAT_HTML ), new Segment( 'b', 'https://x.test', Segment::FORMAT_PLAIN ) ), $this->req() );
		$this->assertSame( '<img src="x.jpg">', $res->translations['a'] );
		$this->assertCount( 0, Lingobridge_Fake_Provider::$calls );
	}

	public function test_broken_placeholders_become_errors_never_source_text() {
		$p   = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$res = $p->translate(
			array(
				new Segment( 'good', '<p>İyi metin</p>', Segment::FORMAT_HTML ),
				new Segment( 'bad', '<p>BREAK bu metin</p>', Segment::FORMAT_HTML ),
			),
			$this->req()
		);
		$this->assertFalse( $res->ok() );
		$this->assertArrayHasKey( 'bad', $res->errors );
		$this->assertArrayNotHasKey( 'bad', $res->translations );
		$this->assertSame( '<p>[EN]İyi metin</p>', $res->translations['good'] );
	}

	public function test_truncated_batch_is_split() {
		$p    = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$segs = array();
		for ( $i = 0; $i < 6; $i++ ) {
			$segs[] = new Segment( 's' . $i, 'Metin ' . $i . ( 3 === $i ? ' TRUNC' : '' ) );
		}
		$res = $p->translate( $segs, $this->req() );
		$this->assertTrue( $res->ok(), print_r( $res->errors, true ) );
		$this->assertSame( '[EN]Metin 3 TRUNC', $res->translations['s3'] );
		$this->assertGreaterThan( 1, count( Lingobridge_Fake_Provider::$calls ) );
	}

	public function test_duplicates_are_translated_once_and_memory_is_used() {
		$mem = new ArrayMemory();
		$p   = new Pipeline( new Lingobridge_Fake_Provider(), $mem );
		$res = $p->translate( array( new Segment( 'a', 'Devamını oku' ), new Segment( 'b', ' Devamını oku ' ) ), $this->req() );
		$this->assertSame( '[EN]Devamını oku', $res->translations['a'] );
		$this->assertSame( ' [EN]Devamını oku ', $res->translations['b'] );
		$this->assertSame( 1, Lingobridge_Fake_Provider::$calls[0]['count'] );

		Lingobridge_Fake_Provider::$calls = array();
		$res2                             = $p->translate( array( new Segment( 'c', 'Devamını oku' ) ), $this->req() );
		$this->assertSame( '[EN]Devamını oku', $res2->translations['c'] );
		$this->assertSame( 1, $res2->memory_hits );
		$this->assertCount( 0, Lingobridge_Fake_Provider::$calls );
	}

	public function test_batches_respect_item_limit() {
		Lingobridge_Fake_Provider::$max_items = 3;
		$p    = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$segs = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$segs[] = new Segment( 's' . $i, 'Cümle ' . $i );
		}
		$p->translate( $segs, $this->req() );
		$this->assertSame( array( 3, 3, 1 ), array_column( Lingobridge_Fake_Provider::$calls, 'count' ) );
	}

	public function test_auth_errors_bubble_up() {
		Lingobridge_Fake_Provider::$fail_next = ProviderError::AUTH;
		$p                                    = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$this->expectException( ProviderError::class );
		$p->translate( array( new Segment( 'a', 'Metin' ) ), $this->req() );
	}

	public function test_yoast_variables_survive() {
		$p   = new Pipeline( new Lingobridge_Fake_Provider(), new NullMemory() );
		$res = $p->translate( array( new Segment( 'a', '%%title%% %%sep%% Hakkımızda', Segment::FORMAT_PLAIN, 'SEO title', 60, array( '/%%[a-z_]+%%/' ) ) ), $this->req() );
		$this->assertStringStartsWith( '%%title%% %%sep%%', $res->translations['a'] );
		$this->assertStringContainsString( '[EN]', $res->translations['a'] );
	}
}
