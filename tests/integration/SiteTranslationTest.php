<?php
/**
 * End-to-end: a small Turkish site with Gutenberg, classic and Elementor pages, Yoast and AIOSEO
 * data, categories and a menu is translated into English and German.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Jobs\JobRepository;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Providers\ProviderError;
use Lingobridge\Wpml\Wpml;
use PHPUnit\Framework\TestCase;

class SiteTranslationTest extends TestCase {

	/**
	 * Ids of fixtures.
	 *
	 * @var array<string,int>
	 */
	private static $ids = array();

	public static function setUpBeforeClass(): void {
		global $wpdb;
		// Clean slate.
		foreach ( get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( get_terms( array( 'taxonomy' => array( 'category', 'post_tag', 'nav_menu' ), 'hide_empty' => false ) ) as $term ) {
			if ( 'uncategorized' !== $term->slug ) {
				wp_delete_term( $term->term_id, $term->taxonomy );
			}
		}
		$wpdb->query( 'TRUNCATE ' . Lingobridge_WPML_Mock::table() );
		$wpdb->query( "TRUNCATE {$wpdb->prefix}lingobridge_jobs" );
		$wpdb->query( "TRUNCATE {$wpdb->prefix}lingobridge_job_items" );
		$wpdb->query( "TRUNCATE {$wpdb->prefix}lingobridge_tm" );
		delete_option( 'wpseo_taxonomy_meta' );
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aioseo_posts ( id bigint(20) unsigned NOT NULL AUTO_INCREMENT, post_id bigint(20) unsigned NOT NULL, title text, description text, keyphrases longtext, og_title text, og_description text, twitter_title text, twitter_description text, canonical_url text, seo_score int(11) NOT NULL DEFAULT 0, page_analysis longtext, created datetime NOT NULL, updated datetime NOT NULL, PRIMARY KEY (id), KEY post_id (post_id) )" );
		$wpdb->query( "TRUNCATE {$wpdb->prefix}aioseo_posts" );
		Lingobridge_WPML_Mock::$current = 'tr';

		// Register existing "Uncategorized" in Turkish.
		$unc = get_term_by( 'slug', 'uncategorized', 'category' );
		Lingobridge_WPML_Mock::set( array( 'element_id' => $unc->term_taxonomy_id, 'element_type' => 'tax_category', 'trid' => 0, 'language_code' => 'tr', 'source_language_code' => null ) );

		$parent_cat = wp_insert_term( 'Hizmetler', 'category', array( 'description' => '<p>Tüm <strong>hizmetlerimiz</strong></p>' ) );
		$child_cat  = wp_insert_term( 'Web Tasarım', 'category', array( 'parent' => $parent_cat['term_id'] ) );
		update_option( 'wpseo_taxonomy_meta', array( 'category' => array( $parent_cat['term_id'] => array( 'wpseo_title' => 'Hizmetler %%sep%% %%sitename%%', 'wpseo_desc' => 'Tüm hizmetlerimiz burada.', 'wpseo_noindex' => 'default' ) ) ) );

		$about = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Hakkımızda',
				'post_name'    => 'hakkimizda',
				'post_content' => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Biz kimiz?</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Konya'da <a href=\"https://example.test/iletisim\">web ajansıyız</a>. [gallery ids=\"1,2\"]</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:search {\"label\":\"Ara\",\"buttonText\":\"Bul\"} /-->",
			)
		);
		update_post_meta( $about, '_yoast_wpseo_title', '%%title%% %%sep%% Konya Web Ajansı' );
		update_post_meta( $about, '_yoast_wpseo_metadesc', 'Konya merkezli web tasarım ve SEO ajansı.' );
		update_post_meta( $about, '_yoast_wpseo_focuskw', 'konya web ajansı' );
		update_post_meta( $about, '_yoast_wpseo_canonical', get_permalink( $about ) );
		update_post_meta( $about, '_yoast_wpseo_meta-robots-noindex', '0' );
		update_post_meta( $about, 'translated_note', 'Bu not çevrilmeli' );
		update_post_meta( $about, 'ignored_field', 'kopyalanmamalı' );
		update_post_meta( $about, 'copied_field', 'kopyalanmalı' );
		update_post_meta( $about, '_wp_page_template', 'templates/full-width.php' );

		$team = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Ekibimiz',
				'post_parent'  => $about,
				'post_content' => "Klasik editör paragrafı.\n\nİkinci paragraf <em>vurgulu</em>.",
			)
		);

		$elementor_data = array(
			array(
				'id'       => 'a1',
				'elType'   => 'container',
				'settings' => array( 'background_color' => '#fff' ),
				'elements' => array(
					array( 'id' => 'b1', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Hizmetlerimiz', 'header_size' => 'h2' ) ),
					array( 'id' => 'b2', 'elType' => 'widget', 'widgetType' => 'text-editor', 'settings' => array( 'editor' => '<p>Web tasarım ve <strong>SEO</strong> hizmeti veriyoruz.</p>' ) ),
					array( 'id' => 'b3', 'elType' => 'widget', 'widgetType' => 'button', 'settings' => array( 'text' => 'Teklif al', 'link' => array( 'url' => 'https://example.test/teklif' ) ) ),
					array( 'id' => 'b4', 'elType' => 'widget', 'widgetType' => 'accordion', 'settings' => array( 'tabs' => array( array( 'tab_title' => 'Ne kadar sürer?', 'tab_content' => '<p>İki hafta.</p>' ) ) ) ),
				),
			),
		);
		$services       = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Hizmetler',
			)
		);
		update_post_meta( $services, '_elementor_edit_mode', 'builder' );
		update_post_meta( $services, '_elementor_data', wp_slash( wp_json_encode( $elementor_data ) ) );
		update_post_meta( $services, '_elementor_page_settings', array( 'hide_title' => 'yes' ) );
		update_post_meta( $services, '_elementor_css', array( 'status' => 'file' ) );
		$wpdb->insert(
			$wpdb->prefix . 'aioseo_posts',
			array(
				'post_id'     => $services,
				'title'       => '#post_title #separator_sa #site_title',
				'description' => 'Konya web tasarım hizmetleri.',
				'keyphrases'  => wp_json_encode( array( 'focus' => array( 'keyphrase' => 'web tasarım', 'score' => 80 ), 'additional' => array( array( 'keyphrase' => 'seo hizmeti' ) ) ) ),
				'og_title'    => 'Hizmetlerimiz',
				'seo_score'   => 77,
				'created'     => current_time( 'mysql', true ),
				'updated'     => current_time( 'mysql', true ),
			)
		);
		update_post_meta( $services, '_aioseo_description', 'Konya web tasarım hizmetleri.' );

		$post = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Yeni sitemiz yayında',
				'post_content'  => '<!-- wp:paragraph --><p>Yeni sitemizi duyurmaktan mutluluk duyuyoruz.</p><!-- /wp:paragraph -->',
				'post_category' => array( $child_cat['term_id'] ),
				'post_date'     => '2026-01-15 10:00:00',
			)
		);
		update_post_meta( $post, '_yoast_wpseo_primary_category', $child_cat['term_id'] );

		$broken = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Bozuk sayfa',
				'post_content' => '<p>BREAK bu sayfa <b>çevrilemez</b></p>',
			)
		);

		$menu = wp_create_nav_menu( 'Ana menü' );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $about, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		$about_item = wp_get_nav_menu_items( $menu )[0]->ID;
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $team, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $about_item, 'menu-item-status' => 'publish' ) );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Blog yazıları', 'menu-item-url' => 'https://example.com/blog', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $parent_cat['term_id'], 'menu-item-object' => 'category', 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) );

		self::$ids = array(
			'about'      => $about,
			'team'       => $team,
			'services'   => $services,
			'post'       => $post,
			'broken'     => $broken,
			'parent_cat' => $parent_cat['term_id'],
			'child_cat'  => $child_cat['term_id'],
			'menu'       => $menu,
		);

		update_option( 'lingobridge_settings', array_merge( \Lingobridge\Settings::defaults(), array( 'protected_terms' => "Konya\nSEO" ) ) );
	}

	private function run_job( int $job_id ): void {
		$runner = new Runner();
		for ( $i = 0; $i < 20; $i++ ) {
			$runner->run_job( $job_id, microtime( true ) + 30 );
			$job = JobRepository::get( $job_id );
			if ( 'running' !== $job['status'] ) {
				return;
			}
		}
	}

	public function test_full_site_translation() {
		$ids    = self::$ids;
		$job_id = JobService::start( array( 'langs' => array( 'en', 'de' ) ), 1 );
		$this->assertIsInt( $job_id );
		$this->run_job( $job_id );

		$job    = JobRepository::get( $job_id );
		$counts = JobRepository::counts( $job_id );
		$this->assertSame( 'done', $job['status'], print_r( JobRepository::items( $job_id, 'error' ), true ) );
		// 3 categories (incl. Uncategorized) + 5 posts + 1 menu = 9 units × 2 languages; the broken page fails twice.
		$this->assertSame( 18, $counts['total'] );
		$this->assertSame( 2, $counts['error'] );
		$this->assertSame( 16, $counts['done'] );

		// Broken page: nothing written, message explains.
		$this->assertSame( 0, Wpml::translation_id( $ids['broken'], 'page', 'en' ) );
		$err = JobRepository::items( $job_id, 'error' )[0];
		$this->assertStringContainsString( 'placeholders', $err['message'] );

		// Gutenberg page.
		$en_about = Wpml::translation_id( $ids['about'], 'page', 'en' );
		$this->assertGreaterThan( 0, $en_about );
		$p = get_post( $en_about );
		$this->assertSame( '[EN]Hakkımızda', $p->post_title );
		$this->assertSame( 'draft', $p->post_status );
		$this->assertSame( 'enhakkimizda', $p->post_name );
		$this->assertStringContainsString( '<!-- wp:heading -->', $p->post_content );
		$this->assertStringContainsString( '<h2 class="wp-block-heading">[EN]Biz kimiz?</h2>', $p->post_content );
		$this->assertStringContainsString( 'href="https://example.test/iletisim"', $p->post_content );
		$this->assertStringContainsString( '[gallery ids="1,2"]', $p->post_content );
		$this->assertStringContainsString( 'Konya', $p->post_content );
		$this->assertStringContainsString( '"label":"[EN]Ara"', $p->post_content );
		$blocks = parse_blocks( $p->post_content );
		$this->assertSame( 'core/heading', $blocks[0]['blockName'] );
		$this->assertSame( 'en', Wpml::post_language( $en_about ) );
		$this->assertSame( Wpml::trid( $ids['about'], 'post_page' ), Wpml::trid( $en_about, 'post_page' ) );

		// Yoast.
		$this->assertSame( '%%title%% %%sep%% Konya [EN]Web Ajansı', get_post_meta( $en_about, '_yoast_wpseo_title', true ) );
		$this->assertSame( 'Konya [EN]merkezli web tasarım ve SEO [EN]ajansı.', get_post_meta( $en_about, '_yoast_wpseo_metadesc', true ) );
		$this->assertSame( '[EN]konya web ajansı', get_post_meta( $en_about, '_yoast_wpseo_focuskw', true ) );
		$this->assertSame( '', get_post_meta( $en_about, '_yoast_wpseo_canonical', true ), 'Self canonical must not point to the source.' );
		$this->assertSame( '0', get_post_meta( $en_about, '_yoast_wpseo_meta-robots-noindex', true ) );

		// Custom fields per WPML settings.
		$this->assertSame( '[EN]Bu not çevrilmeli', get_post_meta( $en_about, 'translated_note', true ) );
		$this->assertSame( '', get_post_meta( $en_about, 'ignored_field', true ) );
		$this->assertSame( 'kopyalanmalı', get_post_meta( $en_about, 'copied_field', true ) );
		$this->assertSame( 'templates/full-width.php', get_post_meta( $en_about, '_wp_page_template', true ) );

		// Hierarchy: child page under translated parent.
		$en_team = Wpml::translation_id( $ids['team'], 'page', 'en' );
		$this->assertSame( $en_about, (int) get_post( $en_team )->post_parent );
		$this->assertStringContainsString( "[EN]Klasik editör paragrafı.\n\nİkinci paragraf <em>[EN]vurgulu</em>.", get_post( $en_team )->post_content );

		// Elementor.
		$de_services = Wpml::translation_id( $ids['services'], 'page', 'de' );
		$data        = json_decode( get_post_meta( $de_services, '_elementor_data', true ), true );
		$widgets     = $data[0]['elements'];
		$this->assertSame( '[DE]Hizmetlerimiz', $widgets[0]['settings']['title'] );
		$this->assertSame( 'h2', $widgets[0]['settings']['header_size'] );
		$this->assertSame( '<p>[DE]Web tasarım ve <strong>SEO</strong> [DE]hizmeti veriyoruz.</p>', $widgets[1]['settings']['editor'] );
		$this->assertSame( '[DE]Teklif al', $widgets[2]['settings']['text'] );
		$this->assertSame( 'https://example.test/teklif', $widgets[2]['settings']['link']['url'] );
		$this->assertSame( '[DE]Ne kadar sürer?', $widgets[3]['settings']['tabs'][0]['tab_title'] );
		$this->assertSame( 'builder', get_post_meta( $de_services, '_elementor_edit_mode', true ) );
		$this->assertSame( array( 'hide_title' => 'yes' ), get_post_meta( $de_services, '_elementor_page_settings', true ) );
		$this->assertSame( '', get_post_meta( $de_services, '_elementor_css', true ) );

		// AIOSEO.
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aioseo_posts WHERE post_id = %d", $de_services ), ARRAY_A );
		$this->assertNotNull( $row );
		$this->assertSame( '#post_title #separator_sa #site_title', $row['title'] );
		$this->assertStringContainsString( 'Konya', $row['description'] );
		$this->assertStringContainsString( '[DE]', $row['description'] );
		$kp = json_decode( $row['keyphrases'], true );
		$this->assertSame( '[DE]web tasarım', $kp['focus']['keyphrase'] );
		$this->assertArrayNotHasKey( 'score', $kp['focus'] );
		$this->assertSame( '[DE]seo hizmeti', $kp['additional'][0]['keyphrase'] );
		$this->assertSame( '0', (string) $row['seo_score'] );
		$this->assertSame( '[DE]Hizmetlerimiz', $row['og_title'] );

		// Categories: hierarchy, slug, description, Yoast term meta; post assignment and primary category.
		$en_parent = Wpml::translation_id( $ids['parent_cat'], 'category', 'en' );
		$en_child  = Wpml::translation_id( $ids['child_cat'], 'category', 'en' );
		$this->assertGreaterThan( 0, $en_child );
		$this->assertSame( $en_parent, (int) get_term( $en_child, 'category' )->parent );
		$this->assertSame( '[EN]Web Tasarım', get_term( $en_child, 'category' )->name );
		$this->assertSame( '[EN]Tüm <strong>[EN]hizmetlerimiz</strong>', get_term( $en_parent, 'category' )->description );
		$tax_meta = get_option( 'wpseo_taxonomy_meta' );
		$this->assertSame( '[EN]Hizmetler %%sep%% %%sitename%%', $tax_meta['category'][ $en_parent ]['wpseo_title'] );
		$this->assertSame( 'default', $tax_meta['category'][ $en_parent ]['wpseo_noindex'] );

		$en_post = Wpml::translation_id( $ids['post'], 'post', 'en' );
		$this->assertSame( array( $en_child ), wp_get_post_categories( $en_post ) );
		$this->assertSame( (string) $en_child, (string) get_post_meta( $en_post, '_yoast_wpseo_primary_category', true ) );
		$this->assertSame( '2026-01-15 10:00:00', get_post( $en_post )->post_date );

		// Menu.
		$de_menu = Wpml::translation_id( $ids['menu'], 'nav_menu', 'de' );
		$this->assertGreaterThan( 0, $de_menu );
		$this->assertSame( 'Ana menü (DE)', wp_get_nav_menu_object( $de_menu )->name );
		$items = wp_get_nav_menu_items( $de_menu, array( 'post_status' => 'any' ) );
		$this->assertCount( 4, $items );
		$by_type = array();
		foreach ( $items as $it ) {
			$by_type[ $it->type ][] = $it;
		}
		$de_about = Wpml::translation_id( $ids['about'], 'page', 'de' );
		$de_team  = Wpml::translation_id( $ids['team'], 'page', 'de' );
		$objects  = array_map( static fn( $i ) => (int) $i->object_id, $by_type['post_type'] );
		$this->assertContains( $de_about, $objects );
		$this->assertContains( $de_team, $objects );
		$team_item  = array_values( array_filter( $by_type['post_type'], static fn( $i ) => (int) $i->object_id === $de_team ) )[0];
		$about_item = array_values( array_filter( $by_type['post_type'], static fn( $i ) => (int) $i->object_id === $de_about ) )[0];
		$this->assertSame( (int) $about_item->ID, (int) $team_item->menu_item_parent );
		$this->assertSame( '[DE]Blog yazıları', $by_type['custom'][0]->title );
		$this->assertSame( 'https://example.com/blog', $by_type['custom'][0]->url );
		$this->assertSame( Wpml::translation_id( $ids['parent_cat'], 'category', 'de' ), (int) $by_type['taxonomy'][0]->object_id );

		// Publish all drafts.
		$published = JobService::publish( $job_id );
		$this->assertSame( 8, $published );
		$this->assertSame( 'publish', get_post_status( $en_about ) );
	}

	/**
	 * @depends test_full_site_translation
	 */
	public function test_existing_translations_are_kept_updated_or_protected() {
		$ids = self::$ids;

		// Skip mode: nothing changes, nothing is sent.
		Lingobridge_Fake_Provider::$calls = array();
		$job                              = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false ), 1 );
		$this->run_job( $job );
		$c = JobRepository::counts( $job );
		$this->assertSame( 3, $c['skipped'] );
		$this->assertSame( 1, $c['error'] ); // The broken page is still broken.

		// Outdated mode: source edited → translation updated; hand-edited translation kept.
		$en_about = Wpml::translation_id( $ids['about'], 'page', 'en' );
		$en_team  = Wpml::translation_id( $ids['team'], 'page', 'en' );
		wp_update_post( array( 'ID' => $ids['about'], 'post_title' => 'Hakkımızda ve vizyon' ) );
		wp_update_post( array( 'ID' => $ids['team'], 'post_content' => 'Yeni ekip metni.' ) );
		wp_update_post( array( 'ID' => $en_team, 'post_content' => 'Hand-written English text.' ) );

		$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'existing' => 'outdated' ), 1 );
		$this->run_job( $job );
		$this->assertSame( '[EN]Hakkımızda ve vizyon', get_post( $en_about )->post_title );
		$this->assertSame( 'publish', get_post_status( $en_about ), 'An update keeps the status of the existing translation.' );
		$this->assertSame( 'Hand-written English text.', get_post( $en_team )->post_content );
		$messages = wp_list_pluck( JobRepository::items( $job, 'skipped' ), 'message' );
		$this->assertContains( 'The translation was edited by hand, so it was kept.', $messages );
	}

	/**
	 * @depends test_full_site_translation
	 */
	public function test_auth_error_pauses_job_and_resume_finishes_it() {
		$ids = self::$ids;
		wp_delete_post( Wpml::translation_id( $ids['post'], 'post', 'de' ), true );
		// New text, so translation memory cannot answer and the provider is called.
		wp_update_post( array( 'ID' => $ids['post'], 'post_title' => 'Yeni sitemiz yayında: ikinci duyuru' ) );
		$job = JobService::start( array( 'langs' => array( 'de' ), 'post_types' => array( 'post' ), 'taxonomies' => array(), 'menus' => false ), 1 );

		Lingobridge_Fake_Provider::$fail_next = ProviderError::AUTH;
		$this->run_job( $job );
		$row = JobRepository::get( $job );
		$this->assertSame( 'paused', $row['status'] );
		$this->assertStringContainsString( 'forced auth', $row['message'] );
		$this->assertSame( 1, JobRepository::counts( $job )['pending'] );

		JobService::control( $job, 'resume' );
		$this->run_job( $job );
		$this->assertSame( 'done', JobRepository::get( $job )['status'] );
		$this->assertGreaterThan( 0, Wpml::translation_id( $ids['post'], 'post', 'de' ) );
	}

	public function test_rate_limit_is_retried_later() {
		$ids = self::$ids;
		$job = JobService::start( array( 'langs' => array( 'de' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'existing' => 'overwrite' ), 1 );
		Lingobridge_Fake_Provider::$fail_next = ProviderError::RATE_LIMIT;
		( new Runner() )->run_job( $job, microtime( true ) + 1 );
		$items   = JobRepository::items( $job );
		$waiting = array_values( array_filter( $items, static fn( $i ) => 'pending' === $i['status'] && (int) $i['attempts'] > 0 ) );
		$this->assertCount( 1, $waiting );
		$this->assertGreaterThan( gmdate( 'Y-m-d H:i:s' ), $waiting[0]['available_at'] );
		JobService::control( $job, 'cancel' );
	}

	/**
	 * @depends test_full_site_translation
	 */
	public function test_trial_always_translates_from_the_original() {
		$ids      = self::$ids;
		$en_about = Wpml::translation_id( $ids['about'], 'page', 'en' );
		$item     = JobService::trial( $en_about, 'de', array( 'existing' => 'overwrite' ), 1 );
		$this->assertSame( 'done', $item['status'], (string) $item['message'] );
		$this->assertSame( $ids['about'], (int) $item['object_id'] );
		$de = Wpml::translation_id( $ids['about'], 'page', 'de' );
		$this->assertStringStartsWith( '[DE]', get_post( $de )->post_title );
		$this->assertStringNotContainsString( '[EN]', get_post( $de )->post_title );
	}

	public function test_rest_routes_require_capability() {
		\Lingobridge\Secrets::set( 'openai', 'sk-test-key-for-checks' );
		wp_set_current_user( 0 );
		$res = rest_do_request( new WP_REST_Request( 'GET', '/lingobridge/v1/environment' ) );
		$this->assertSame( 401, $res->get_status() );
		wp_set_current_user( 1 );
		$res = rest_do_request( new WP_REST_Request( 'GET', '/lingobridge/v1/environment' ) );
		$this->assertSame( 200, $res->get_status() );
		$data = $res->get_data();
		$this->assertTrue( $data['ready'], print_r( $data['checks'], true ) );
		$this->assertSame( 'tr', $data['source'] );
		\Lingobridge\Secrets::delete( 'openai' );
	}

	public function test_secrets_are_encrypted_at_rest() {
		\Lingobridge\Secrets::set( 'openai', 'sk-test-1234567890abcdef' );
		$raw = get_option( 'lingobridge_secrets' );
		$this->assertStringNotContainsString( 'sk-test', (string) $raw['openai'] );
		$this->assertSame( 'sk-test-1234567890abcdef', \Lingobridge\Secrets::get( 'openai' ) );
		$this->assertSame( '••••cdef', \Lingobridge\Secrets::hint( 'openai' ) );
		\Lingobridge\Secrets::delete( 'openai' );
	}
}
