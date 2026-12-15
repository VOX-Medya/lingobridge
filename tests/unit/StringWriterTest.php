<?php
/**
 * Site texts of WPML String Translation: which groups and strings are sent, and when an
 * existing translation is replaced.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Admin\Donation;
use Lingobridge\Writer\StringWriter;
use PHPUnit\Framework\TestCase;

class StringWriterTest extends TestCase {

	public function test_only_groups_visitors_read(): void {
		foreach ( array( 'admin_texts_wpseo_titles', 'acf-field-group-group_urun_katalog_2026', 'acf-post-type-labels-urun', 'WP', 'Widgets', 'block-widget', 'elementor-site-settings-7', 'WordPress', 'wpforms-12', 'ninja-forms-3', 'admin_texts_woocommerce_email_footer_text' ) as $group ) {
			$this->assertTrue( StringWriter::is_site_group( $group ), $group );
		}
		foreach ( array( 'admin_texts_date_format', 'admin_texts_time_format', 'admin_texts_links_updated_date_format', 'WP Endpoints', 'WPML', 'elementor', 'default', 'wordpress-seo', 'gutenberg-1605', 'elementor-1585', 'yoast-seo-term-5' ) as $group ) {
			$this->assertFalse( StringWriter::is_site_group( $group ), $group );
		}
	}

	public function test_shop_and_form_texts(): void {
		// Only names of taxonomies and attributes in the "WordPress" group, never address slugs.
		$this->assertTrue( StringWriter::is_text( 'taxonomy singular name: Renk', 'Renk', 'WordPress' ) );
		$this->assertTrue( StringWriter::is_text( 'taxonomy general name: Renkler', 'Renkler', 'WordPress' ) );
		$this->assertFalse( StringWriter::is_text( 'URL slug: product', 'urun', 'WordPress' ) );
		$this->assertFalse( StringWriter::is_text( 'URL product_cat tax slug', 'urun-kategori', 'WordPress' ) );
		// {tokens} of WooCommerce emails and form plugins are kept and do not count as text.
		$this->assertFalse( StringWriter::is_text( 'woocommerce_email_footer_text', '{site_title}<br />{store_address}', 'admin_texts_woocommerce_email_footer_text' ) );
		$this->assertFalse( StringWriter::is_text( 'email-body-action-2', '<p>{all_fields_table}<br></p>', 'ninja-forms-1' ) );
		$this->assertFalse( StringWriter::is_text( 'message', '{field_id="1"} {field:name}', 'wpforms-5' ) );
		$this->assertFalse( StringWriter::is_text( 'message', '{date format="m/d/Y"} {query_var key="utm_source"}', 'wpforms-5' ) );
		// Rank Math %variables% are placeholders too; "%50 indirim" is not one.
		$this->assertFalse( StringWriter::is_text( '[rank-math-options-titles]pt_post_title', '%title% %sep% %sitename%', 'admin_texts_rank-math-options-titles' ) );
		$this->assertTrue( StringWriter::is_text( '[shop]banner', '%50 indirim, %20 kargo', 'admin_texts_shop' ) );
		$this->assertTrue( StringWriter::is_text( 'email-subject-action-3', 'New message from {field:name}', 'ninja-forms-1' ) );
		$this->assertTrue( StringWriter::is_text( '[woocommerce_new_order_settings]subject', '[{site_title}]: Yeni sipariş #{order_number}', 'admin_texts_woocommerce_new_order_settings' ) );
		$this->assertSame( 'Form: #77', StringWriter::group_title( 'wpforms-77' ) );
	}

	public function test_names_addresses_and_bare_tags_stay(): void {
		$this->assertTrue( StringWriter::is_text( '[wpseo_titles]title-404-wpseo', 'Sayfa bulunamadı %%sep%% %%sitename%%' ) );
		$this->assertTrue( StringWriter::is_text( 'field-field_urun_tipi-choices-uretim', 'Üretim hattı' ) );
		$this->assertTrue( StringWriter::is_text( 'site_description', 'Güçlü Mühendislik, Kesintisiz İlerleme!' ) );
		$this->assertTrue( StringWriter::is_text( '[wpseo_titles]title-urun', '%%sitename%% %%sep%% Ürünlerimiz - %%title%%' ) );

		$this->assertFalse( StringWriter::is_text( '[wpseo_titles]title-home-wpseo', '%%sitename%% %%page%% %%sep%% %%sitedesc%%' ) );
		$this->assertFalse( StringWriter::is_text( '[aioseo_options]title', '#taxonomy_title #separator_sa #site_title' ) );
		$this->assertFalse( StringWriter::is_text( '[wpseo_titles]breadcrumbs-sep', '»' ) );
		$this->assertFalse( StringWriter::is_text( '[wpseo_titles]company_name', 'Acme Machines' ) );
		$this->assertFalse( StringWriter::is_text( '[wpseo_titles]website_name', 'Acme Machines' ) );
		$this->assertFalse( StringWriter::is_text( 'Blog Title', 'Acme Machines' ) );
		$this->assertFalse( StringWriter::is_text( 'site_name', 'Acme Machines' ) );
		$this->assertFalse( StringWriter::is_text( '[wpseo_social]og_default_image', 'https://example.com/wp-content/uploads/logo.png' ) );
		$this->assertFalse( StringWriter::is_text( 'field-x-label', 'https://example.com/' ) );
		$this->assertFalse( StringWriter::is_text( 'field-x-label', 'info@example.com' ) );
		$this->assertFalse( StringWriter::is_text( 'field-x-label', '2026' ) );
		$this->assertFalse( StringWriter::is_text( 'field-x-label', '   ' ) );

		// Keywords in plugin settings stay; the same word as a field label is text.
		$this->assertFalse( StringWriter::is_text( '[woocommerce_x]position', 'left', 'admin_texts_woocommerce_x' ) );
		$this->assertFalse( StringWriter::is_text( '[plugin]style', 'sc-dash', 'admin_texts_plugin' ) );
		$this->assertTrue( StringWriter::is_text( '[wpseo_titles]breadcrumbs-home', 'Anasayfa', 'admin_texts_wpseo_titles' ) );
		$this->assertTrue( StringWriter::is_text( 'field-x-label', 'left', 'acf-field-group-x' ) );
	}

	public function test_existing_translations_follow_the_job_rule(): void {
		$mine = array( md5( 'Anasayfa' ), md5( 'Home' ) );
		$row  = array( 'value' => 'Home' );

		// Missing or empty: always translated.
		$this->assertTrue( StringWriter::wanted( 'Anasayfa', null, null, 'skip' ) );
		$this->assertTrue( StringWriter::wanted( 'Anasayfa', array( 'value' => '' ), null, 'skip' ) );

		// "Keep them": nothing that exists is touched.
		$this->assertFalse( StringWriter::wanted( 'Ana sayfa', $row, $mine, 'skip' ) );

		// "Update outdated ones": only our own, unchanged translation of a changed original.
		$this->assertTrue( StringWriter::wanted( 'Ana sayfa', $row, $mine, 'outdated' ) );
		$this->assertFalse( StringWriter::wanted( 'Anasayfa', $row, $mine, 'outdated' ) );
		$this->assertFalse( StringWriter::wanted( 'Ana sayfa', array( 'value' => 'Start page' ), $mine, 'outdated' ) );
		$this->assertFalse( StringWriter::wanted( 'Ana sayfa', $row, null, 'outdated' ) );

		// "Translate again": everything.
		$this->assertTrue( StringWriter::wanted( 'Anasayfa', array( 'value' => 'Start page' ), null, 'overwrite' ) );
	}

	public function test_group_titles_are_readable(): void {
		$this->assertSame( 'Field labels: group_urun', StringWriter::group_title( 'acf-field-group-group_urun' ) );
		$this->assertSame( 'Content type names: urun', StringWriter::group_title( 'acf-post-type-labels-urun' ) );
		$this->assertSame( 'Plugin settings: aioseo_options', StringWriter::group_title( 'admin_texts_aioseo_options' ) );
		$this->assertSame( 'Widget titles', StringWriter::group_title( 'Widgets' ) );
	}

	public function test_support_links_point_to_the_author_and_can_be_hidden(): void {
		$this->assertSame( 'https://buymeacoffee.com/mehmetaksoy', Donation::url() );
		$this->assertSame( 'https://mehmetaksoy.dev/open-source/#lingobridge', Donation::author_url() );
		$footer = Donation::footer_text( 'Thank you' );
		$this->assertStringContainsString( 'href="https://buymeacoffee.com/mehmetaksoy"', $footer );
		$this->assertStringContainsString( '<a href="https://mehmetaksoy.dev/open-source/#lingobridge" target="_blank" rel="noopener noreferrer">Mehmet Aksoy</a>', $footer );
		$this->assertSame( array( 'By <a target="_blank" rel="noopener noreferrer" href="https://mehmetaksoy.dev/open-source/#lingobridge">Mehmet Aksoy</a>', '<a href="https://buymeacoffee.com/mehmetaksoy" target="_blank" rel="noopener noreferrer">Support the project ♥</a>' ), \Lingobridge\Admin\Admin::row_meta( array( 'By <a href="https://example.com/">Mehmet Aksoy</a>' ), plugin_basename( LINGOBRIDGE_FILE ) ) );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $footer );

		$off = static fn() => '';
		add_filter( 'lingobridge_donate_url', $off );
		$this->assertSame( 'Thank you', Donation::footer_text( 'Thank you' ) );
		$this->assertFalse( Donation::visible( 1 ) );
		remove_filter( 'lingobridge_donate_url', $off );
	}

	public function test_placeholders_survive_masking(): void {
		$patterns = ( new \ReflectionClassConstant( StringWriter::class, 'PLACEHOLDERS' ) )->getValue();
		foreach ( array( '%title% - Blog', '%%title%% %%sep%% Blog', 'Sayfa %1$s / %2$d', '%title% %sep% %sitename%' ) as $text ) {
			$masked = \Lingobridge\Text\Masker::mask( $text, \Lingobridge\Text\Segment::FORMAT_PLAIN, $patterns );
			foreach ( array( 'title', 'sep', 'sitename', '%1$s', '%2$d' ) as $hidden ) {
				$this->assertStringNotContainsString( $hidden, $masked['text'], $text );
			}
			$this->assertSame( $text, \Lingobridge\Text\Masker::unmask( $masked['text'], $masked['map'] ), $text );
		}
		$masked = \Lingobridge\Text\Masker::mask( '%50 indirim, %20 kargo', \Lingobridge\Text\Segment::FORMAT_PLAIN, $patterns );
		$this->assertStringContainsString( 'indirim', $masked['text'] );
		$this->assertStringContainsString( 'kargo', $masked['text'] );
	}
}
