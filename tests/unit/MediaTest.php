<?php
/**
 * Images: which titles are file names, and how translated pages point at the images of their language.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Content\Adapters\Cf7Adapter;
use Lingobridge\Content\Context;
use Lingobridge\Content\Media;
use Lingobridge\Writer\MediaWriter;
use PHPUnit\Framework\TestCase;

class MediaTest extends TestCase {

	public function test_file_name_titles_are_not_sent(): void {
		$this->assertTrue( MediaWriter::is_file_name( 'kirmizi makine', '/u/2026/12/kirmizi-makine.png' ) );
		$this->assertTrue( MediaWriter::is_file_name( 'kirmizi-makine-scaled', '/u/kirmizi-makine-scaled.jpg' ) );
		$this->assertTrue( MediaWriter::is_file_name( 'IMG_20240101_123456', '/u/other.jpg' ) );
		$this->assertTrue( MediaWriter::is_file_name( 'DSC 0042', '/u/a.jpg' ) );
		$this->assertTrue( MediaWriter::is_file_name( 'urun-foto.webp', '/u/a.jpg' ) );
		$this->assertTrue( MediaWriter::is_file_name( '', '/u/a.jpg' ) );
		$this->assertFalse( MediaWriter::is_file_name( 'Kırmızı paketleme makinesi', '/u/kirmizi-makine.png' ) );
		$this->assertFalse( MediaWriter::is_file_name( 'Image of our factory', '/u/a.jpg' ) );
	}

	public function test_block_images_point_at_the_image_of_the_language(): void {
		$map = static fn( $id, $type ) => 'attachment' === $type && 5 === (int) $id ? 9 : $id;
		add_filter( 'wpml_object_id', $map, 1, 2 );
		$ctx  = new Context( 'tr', 'en', array() );
		$html = '<!-- wp:image {"id":5,"sizeSlug":"full"} --><figure><img src="a.png" class="wp-image-5"/></figure><!-- /wp:image -->'
			. '<!-- wp:media-text {"mediaId":5,"mediaType":"image"} --><div class="wp-image-5"></div><!-- /wp:media-text -->'
			. '<!-- wp:paragraph --><p>{"id":5} wp-image-55</p><!-- /wp:paragraph -->';
		$out  = Media::map_content( $html, $ctx );
		remove_filter( 'wpml_object_id', $map, 1 );
		$this->assertStringContainsString( '<!-- wp:image {"id":9,"sizeSlug":"full"} -->', $out );
		$this->assertStringContainsString( 'class="wp-image-9"', $out );
		$this->assertStringContainsString( '<!-- wp:media-text {"mediaId":9,"mediaType":"image"} -->', $out );
		// Text that only looks like an id, and other images, stay.
		$this->assertStringContainsString( '<p>{"id":5} wp-image-55</p>', $out );
	}

	public function test_cf7_button_and_placeholder_texts(): void {
		// A default value that contains the word "placeholder" is not a placeholder option.
		$this->assertSame( array( 1 => array( 0 => 'Send' ) ), Cf7Adapter::quoted( '[text your-name "Example placeholder"] [submit "Send"]' ) );
		$this->assertSame(
			array(
				0 => array( 0 => 'Adınız' ),
				2 => array( 0 => 'Teklif iste' ),
			),
			Cf7Adapter::quoted( '<label>[text* your-name placeholder "Adınız"]</label> [select konu "Satış" "Servis"] [submit class:btn "Teklif iste"]' )
		);
		$this->assertSame( array(), Cf7Adapter::quoted( '[submit] [email* your-email]' ) );
	}

	public function test_galleries_point_at_the_images_of_the_language(): void {
		$map = static fn( $id, $type ) => 'attachment' === $type ? array( 11 => 31, 12 => 32 )[ (int) $id ] ?? $id : $id;
		add_filter( 'wpml_object_id', $map, 1, 2 );
		$ctx  = new Context( 'tr', 'en', array() );
		$html = '<!-- wp:gallery {"ids":[11,12],"columns":2} --><figure class="wp-block-gallery"><img data-id="11" class="wp-image-11"/><img data-id="12" class="wp-image-12"/></figure><!-- /wp:gallery -->'
			. '<!-- wp:html --><div data-id="11">slider</div><!-- /wp:html -->';
		$out  = Media::map_content( $html, $ctx );
		remove_filter( 'wpml_object_id', $map, 1 );
		$this->assertStringContainsString( '<!-- wp:gallery {"ids":[31,32],"columns":2} -->', $out );
		$this->assertStringContainsString( '<img data-id="31" class="wp-image-31"/><img data-id="32" class="wp-image-32"/>', $out );
		// data-id outside a gallery belongs to other plugins.
		$this->assertStringContainsString( '<div data-id="11">slider</div>', $out );
	}

	public function test_only_own_texts_of_a_wpml_copy_count_as_hand_written(): void {
		$source = array(
			'title'   => 'Hamur makinesi',
			'alt'     => 'Kırmızı hamur makinesi',
			'caption' => 'Fabrikamızdan',
		);
		// Empty where the source got a text later, the source text where WPML copied it: both get translated.
		$this->assertSame( array(), MediaWriter::hand_written( $source, array( 'title' => 'Hamur makinesi', 'alt' => '', 'caption' => ' ' ) ) );
		$this->assertSame( array( 'alt' => 'Red dough machine' ), MediaWriter::hand_written( $source, array( 'title' => 'Hamur makinesi', 'alt' => 'Red dough machine', 'caption' => '' ) ) );
	}
}
