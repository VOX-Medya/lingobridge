<?php
/**
 * Regression tests for the 2026-12 review: job control, locks, permissions, links, updates, uninstall.
 * Runs on its own content and cleans up after itself.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Content\Context;
use Lingobridge\Jobs\Inventory;
use Lingobridge\Jobs\JobRepository;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Wpml\Wpml;
use Lingobridge\Writer\PostWriter;
use PHPUnit\Framework\TestCase;

class JobEngineTest extends TestCase {

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function setUp(): void {
		global $wpdb;
		wp_set_current_user( 1 );
		Lingobridge_WPML_Mock::$current       = 'tr';
		Lingobridge_Fake_Provider::$fail_next = '';
		$wpdb->query( "DELETE FROM {$wpdb->prefix}lingobridge_jobs" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}lingobridge_job_items" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}lingobridge_tm" );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name = 'lingobridge_runner_lock'" );
	}

	protected function tearDown(): void {
		remove_all_actions( 'lingobridge_post_translated' );
		wp_set_current_user( 1 );
		foreach ( $this->posts as $id ) {
			foreach ( array( 'en', 'de' ) as $lang ) {
				$t = Wpml::translation_id( $id, (string) get_post_type( $id ), $lang );
				if ( $t ) {
					wp_delete_post( $t, true );
				}
			}
			wp_delete_post( $id, true );
		}
	}

	private function page( string $title, array $args = array() ): int {
		$id            = (int) wp_insert_post( wp_slash( array_merge( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => "<p>$title metni.</p>" ), $args ) ) );
		$this->posts[] = $id;
		return $id;
	}

	private function start( array $ids, array $input = array(), int $user = 1 ): int {
		$job = JobService::start( array_merge( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'post_ids' => $ids ), $input ), $user );
		$this->assertIsInt( $job );
		return $job;
	}

	private function run_job( int $job ): void {
		( new Runner() )->run_job( $job, microtime( true ) + 30 );
	}

	/**
	 * @dataProvider stop_actions
	 */
	public function test_stopping_takes_effect_before_the_next_item( string $action, string $status ) {
		$job = $this->start( array( $this->page( 'Bir' ), $this->page( 'İki' ), $this->page( 'Üç' ) ) );
		add_action( 'lingobridge_post_translated', static fn() => JobService::control( $job, $action ) );
		$this->run_job( $job );
		$counts = JobRepository::counts( $job );
		$this->assertSame( array( 1, 2, 0 ), array( $counts['done'], $counts['pending'], $counts['running'] ) );
		$this->assertSame( $status, JobRepository::status( $job ) );
	}

	public function stop_actions(): array {
		return array( array( 'pause', 'paused' ), array( 'cancel', 'cancelled' ) );
	}

	public function test_stopping_at_the_last_item_is_not_overwritten() {
		$job = $this->start( array( $this->page( 'Tek' ) ) );
		add_action( 'lingobridge_post_translated', static fn() => JobService::control( $job, 'cancel' ) );
		$this->run_job( $job );
		$this->assertSame( 'cancelled', JobRepository::status( $job ) );
	}

	public function test_finished_or_stopped_jobs_cannot_be_paused_or_resumed() {
		$job = $this->start( array( $this->page( 'Tek' ) ) );
		$this->run_job( $job );
		$this->assertSame( 'done', JobRepository::status( $job ) );
		JobService::control( $job, 'pause' );
		JobService::control( $job, 'resume' );
		JobService::control( $job, 'cancel' );
		$this->assertSame( 'done', JobRepository::status( $job ) );
	}

	public function test_an_item_that_keeps_killing_the_process_is_given_up() {
		global $wpdb;
		$job   = $this->start( array( $this->page( 'Çöken' ) ) );
		$table = JobRepository::items_table();
		for ( $i = 0; $i < 4; $i++ ) {
			// The process dies after claiming: the item stays "running" until its lock expires.
			$this->assertCount( 1, JobRepository::claim( $job, 1 ) );
			$wpdb->query( "UPDATE {$table} SET locked_until = '2020-01-01 00:00:00' WHERE job_id = {$job}" );
		}
		$calls = count( Lingobridge_Fake_Provider::$calls );
		$this->run_job( $job );
		$this->assertCount( $calls, Lingobridge_Fake_Provider::$calls, 'Nothing more is sent to the service.' );
		$this->assertSame( 1, JobRepository::counts( $job )['error'] );
		$this->assertSame( 'done', JobRepository::status( $job ) );
	}

	public function test_runner_lock_belongs_to_one_process() {
		$method = static function ( Runner $r, string $name, ...$args ) {
			$m = new ReflectionMethod( $r, $name );
			$m->setAccessible( true );
			return $m->invoke( $r, ...$args );
		};
		$a = new Runner();
		$b = new Runner();
		$this->assertTrue( $method( $a, 'lock', 60 ) );
		$this->assertFalse( $method( $b, 'lock', 60 ) );
		$method( $b, 'unlock' ); // Must not remove the lock of $a.
		$this->assertFalse( $method( $b, 'lock', 60 ) );
		$method( $a, 'extend_lock' );
		$this->assertFalse( $method( $b, 'lock', 60 ) );
		$method( $a, 'unlock' );
		$this->assertTrue( $method( $a, 'lock', -5 ) ); // Expired at once.
		$this->assertTrue( $method( $b, 'lock', 60 ) );
		$method( $b, 'unlock' );
	}

	public function test_waiting_time_of_delayed_items() {
		$job = $this->start( array( $this->page( 'Bekleyen' ) ) );
		$this->assertSame( 0, JobRepository::seconds_until_work() );
		Lingobridge_Fake_Provider::$fail_next = 'rate_limit';
		$this->run_job( $job );
		$this->assertGreaterThan( 20, ( new Runner() )->next_delay() );
		$this->assertLessThanOrEqual( 30, ( new Runner() )->next_delay() );
	}

	public function test_trial_draft_is_published_with_the_site_and_does_not_count_as_a_job() {
		$before = (int) get_option( 'lingobridge_completed_jobs', 0 );
		$page   = $this->page( 'Deneme sayfası' );
		$other  = $this->page( 'Öteki sayfa' );
		$item   = JobService::trial( $page, 'en', array(), 1 );
		$this->assertSame( 'done', $item['status'] );
		$this->assertSame( $before, (int) get_option( 'lingobridge_completed_jobs', 0 ) );
		$job = $this->start( array( $page, $other ) );
		$this->run_job( $job );
		$this->assertSame( 1, JobRepository::counts( $job )['skipped'] );
		$this->assertSame( $before + 1, (int) get_option( 'lingobridge_completed_jobs', 0 ) );
		$this->assertSame( 2, JobService::publish( $job ) );
		$this->assertSame( 'publish', get_post_status( (int) $item['result_id'] ) );
	}

	public function test_publishing_needs_the_publish_capability() {
		add_role( 'lb_test_role', 'x', array( 'read' => true, 'edit_posts' => true, 'edit_pages' => true, 'edit_others_pages' => true, 'edit_published_pages' => true, 'lingobridge_translate' => true ) );
		$user = wp_insert_user( array( 'user_login' => 'lb' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'lb_test_role' ) );
		wp_set_current_user( $user );
		$item = JobService::trial( $this->page( 'Yetki' ), 'en', array( 'post_status' => 'publish' ), $user );
		$this->assertSame( 'done', $item['status'] );
		$this->assertSame( 'draft', get_post_status( (int) $item['result_id'] ) );
		$this->assertNotSame( '', $item['message'] );
		$this->assertFalse( Lingobridge\Writer\TermWriter::can_edit( 'category' ) );
		wp_set_current_user( 1 );
		$this->assertTrue( Lingobridge\Writer\TermWriter::can_edit( 'category' ) );
		wp_delete_user( $user );
		remove_role( 'lb_test_role' );
	}

	public function test_page_with_an_unknown_builder_template_can_be_updated() {
		$page = $this->page( 'Şablonlu' );
		update_post_meta( $page, '_wp_page_template', 'elementor_header_footer' );
		foreach ( array( 1, 2 ) as $round ) {
			$job = $this->start( array( $page ), array( 'existing' => 'overwrite' ) );
			$this->run_job( $job );
			$this->assertSame( 1, JobRepository::counts( $job )['done'], (string) ( JobRepository::items( $job )[0]['message'] ?? '' ) );
			$en = Wpml::translation_id( $page, 'page', 'en' );
			$this->assertSame( 'elementor_header_footer', get_post_meta( $en, '_wp_page_template', true ) );
		}
		JobService::publish( $job );
		$this->assertSame( 'publish', get_post_status( $en ) );
		$this->assertSame( 'elementor_header_footer', get_post_meta( $en, '_wp_page_template', true ) );
	}

	public function test_outdated_mode_sees_custom_fields_and_ignores_links_rewritten_by_wpml() {
		$page = $this->page( 'Güncellenen', array( 'post_content' => '<p>Metin <a href="https://example.test/iletisim/">burada</a></p>' ) );
		update_post_meta( $page, 'translated_note', 'Eski not' );
		update_post_meta( $page, 'rank_math_title', 'Eski başlık' );
		$this->run_job( $this->start( array( $page ) ) );
		$en = Wpml::translation_id( $page, 'page', 'en' );
		$this->assertSame( '[EN]Eski başlık', get_post_meta( $en, 'rank_math_title', true ), 'Rank Math texts are translated even while the plugin is off.' );

		// WPML does this when the translation is published.
		wp_update_post( wp_slash( array( 'ID' => $en, 'post_content' => str_replace( 'example.test/iletisim/', 'example.test/en/contact/', get_post( $en )->post_content ) ) ) );
		$this->run_job( $this->start( array( $page ), array( 'existing' => 'outdated' ) ) );
		$this->assertSame( '[EN]Eski not', get_post_meta( $en, 'translated_note', true ) );

		update_post_meta( $page, 'translated_note', 'Yeni not' );
		$this->run_job( $this->start( array( $page ), array( 'existing' => 'outdated' ) ) );
		$this->assertSame( '[EN]Yeni not', get_post_meta( $en, 'translated_note', true ) );

		update_post_meta( $en, 'translated_note', 'Edited by hand' );
		update_post_meta( $page, 'translated_note', 'Daha yeni not' );
		$this->run_job( $this->start( array( $page ), array( 'existing' => 'outdated' ) ) );
		$this->assertSame( 'Edited by hand', get_post_meta( $en, 'translated_note', true ) );
	}

	public function test_translating_again_asks_the_service_again() {
		$page = $this->page( 'Yeniden' );
		$this->run_job( $this->start( array( $page ) ) );
		Lingobridge_Fake_Provider::$calls = array();
		sleep( 1 ); // Memory entries carry seconds.
		$this->run_job( $this->start( array( $page ), array( 'existing' => 'overwrite' ) ) );
		$this->assertNotEmpty( Lingobridge_Fake_Provider::$calls );
	}

	public function test_footnotes_stay_valid_json() {
		$page = $this->page( 'Dipnotlu' );
		update_post_meta( $page, 'footnotes', wp_slash( wp_json_encode( array( array( 'content' => 'Kaynak: <a href="https://x.example/">"Kitap"</a>', 'id' => 'abc-1' ) ) ) ) );
		$this->run_job( $this->start( array( $page ) ) );
		$notes = json_decode( get_post_meta( Wpml::translation_id( $page, 'page', 'en' ), 'footnotes', true ), true );
		$this->assertSame( 'abc-1', $notes[0]['id'] );
		$this->assertStringContainsString( '[EN]Kaynak', $notes[0]['content'] );
		$this->assertStringContainsString( 'href="https://x.example/"', $notes[0]['content'] );
	}

	public function test_structured_custom_field_is_copied_not_translated() {
		$page = $this->page( 'Yapılı' );
		$json = '{"etiket":"Merhaba","sayi":3}';
		update_post_meta( $page, 'translated_note', $json );
		$this->run_job( $this->start( array( $page ) ) );
		$this->assertSame( $json, get_post_meta( Wpml::translation_id( $page, 'page', 'en' ), 'translated_note', true ) );
	}

	public function test_links_to_drafts_use_the_address_after_publishing() {
		global $wp_rewrite;
		$old = get_option( 'permalink_structure' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$parent = $this->page( 'Üst' );
		$id     = $this->page( 'Taslak', array( 'post_status' => 'draft', 'post_name' => 'taslak-sayfa', 'post_parent' => $parent ) );
		$link   = Context::permalink( $id );
		$wp_rewrite->set_permalink_structure( $old );
		$this->assertStringEndsWith( '/ust/taslak-sayfa/', $link );
		$this->assertSame( 'draft', get_post( $id )->post_status );
	}

	public function test_links_in_elementor_and_fields_lead_to_the_translated_page() {
		global $wp_rewrite;
		$old = get_option( 'permalink_structure' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules();
		$first = $this->page( 'Birinci', array( 'post_name' => 'lb-birinci' ) );
		$later = $this->page( 'Sonraki', array( 'post_name' => 'lb-sonraki' ) );
		$never = $this->page( 'Hiç', array( 'post_name' => 'lb-hic', 'post_status' => 'publish' ) );
		$link  = home_url( '/lb-sonraki/' );
		update_post_meta( $first, 'translated_note', '<a class="x" href="' . $link . '#alt">Git</a> <a href="' . home_url( '/lb-hic/' ) . '">Hiç</a> <a href="https://example.com/a">Dış</a>' );
		update_post_meta( $first, '_elementor_edit_mode', 'builder' );
		update_post_meta(
			$first,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					array(
						array( 'elType' => 'widget', 'widgetType' => 'button', 'settings' => array( 'text' => 'Git', 'link' => array( 'url' => $link, 'is_external' => '' ), 'image' => array( 'id' => 5, 'url' => $link ) ) ),
						array( 'elType' => 'widget', 'widgetType' => 'e-button', 'settings' => array( 'link' => array( '$$type' => 'link', 'value' => array( 'destination' => array( '$$type' => 'url', 'value' => $link ) ) ) ) ),
					)
				)
			)
		);
		$this->run_job( $this->start( array( $first, $later ) ) );
		$en     = Wpml::translation_id( $first, 'page', 'en' );
		$target = Context::permalink( Wpml::translation_id( $later, 'page', 'en' ) );
		$note   = get_post_meta( $en, 'translated_note', true );
		$data   = json_decode( get_post_meta( $en, '_elementor_data', true ), true );
		$wp_rewrite->set_permalink_structure( $old );
		$this->assertStringContainsString( 'enlb-sonraki', str_replace( 'ensonraki', 'enlb-sonraki', $target ) );
		$this->assertStringContainsString( '<a class="x" href="' . $target . '#alt">', $note );
		$this->assertStringContainsString( 'href="' . home_url( '/lb-hic/' ) . '"', $note, 'No translation yet: the working address stays.' );
		$this->assertStringContainsString( 'href="https://example.com/a"', $note );
		$this->assertSame( $target, $data[0]['settings']['link']['url'] );
		$this->assertSame( $link, $data[0]['settings']['image']['url'], 'Media files are not links.' );
		$this->assertSame( $target, $data[1]['settings']['link']['value']['destination']['value'] );
		$this->assertNotSame( '', get_post_meta( $en, Lingobridge\Content\Links::META, true ), 'Remembered for the next job.' );
	}

	public function test_retry_does_not_wake_a_stopped_job() {
		$job = $this->start( array( $this->page( 'Durdurulan' ) ) );
		JobService::control( $job, 'cancel' );
		$this->assertWPErrorCode( 'lingobridge_stopped', JobService::control( $job, 'retry' ) );
		$this->assertSame( 'cancelled', JobRepository::status( $job ) );
	}

	public function test_retry_runs_failed_items_again() {
		$page = $this->page( 'Tekrar', array( 'post_content' => '<p>BREAK <b>olmaz</b></p>' ) );
		$job  = $this->start( array( $page ) );
		$this->run_job( $job );
		$this->assertSame( 1, JobRepository::counts( $job )['error'] );
		wp_update_post( array( 'ID' => $page, 'post_content' => '<p>Olur <b>artık</b></p>' ) );
		JobService::control( $job, 'retry' );
		$this->assertSame( 'running', JobRepository::status( $job ) );
		$this->run_job( $job );
		$this->assertSame( 1, JobRepository::counts( $job )['done'] );
	}

	public function test_elementor_kit_is_not_content() {
		$page = $this->page( 'Default Kit' );
		$this->assertTrue( Inventory::is_content( $page ) );
		update_post_meta( $page, '_elementor_template_type', 'kit' );
		$this->assertFalse( Inventory::is_content( $page ) );
		$this->assertWPErrorCode( 'lingobridge_bad_post', JobService::trial( $page, 'en', array(), 1 ) );
	}

	private function assertWPErrorCode( string $code, $value ): void {
		$this->assertInstanceOf( WP_Error::class, $value );
		$this->assertSame( $code, $value->get_error_code() );
	}

	public function test_wpml_without_setup_blocks_the_wizard() {
		$filter = static fn( $v, $key ) => 'setup_complete' === $key ? false : $v;
		add_filter( 'wpml_setting', $filter, 20, 2 );
		$checks = array_column( Lingobridge\Environment::checks(), 'status', 'id' );
		remove_filter( 'wpml_setting', $filter, 20 );
		$this->assertSame( 'error', $checks['wpml'] );
		$this->assertSame( 'ok', array_column( Lingobridge\Environment::checks(), 'status', 'id' )['wpml'] );
	}

	/**
	 * Last on purpose: removes all data of the plugin and installs it again.
	 */
	public function test_uninstall_removes_everything_when_asked() {
		global $wpdb;
		$page = $this->page( 'Silinecek' );
		$this->run_job( $this->start( array( $page ) ) );
		$en    = Wpml::translation_id( $page, 'page', 'en' );
		$saved = get_option( 'lingobridge_settings' );
		defined( 'WP_UNINSTALL_PLUGIN' ) || define( 'WP_UNINSTALL_PLUGIN', 'lingobridge/lingobridge.php' );

		update_option( 'lingobridge_settings', array_merge( Lingobridge\Settings::defaults(), array( 'delete_data' => false ) ) );
		require WP_PLUGIN_DIR . '/lingobridge/uninstall.php';
		$this->assertNotSame( '', get_post_meta( $en, '_lingobridge_source_hash', true ) );

		update_option( 'lingobridge_settings', array_merge( Lingobridge\Settings::defaults(), array( 'delete_data' => true ) ) );
		lingobridge_uninstall_site();
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_lingobridge%'" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->termmeta} WHERE meta_key LIKE '\\_lingobridge%'" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'lingobridge%'" ) );
		$this->assertNull( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}lingobridge_jobs'" ) );
		$this->assertInstanceOf( WP_Post::class, get_post( $en ), 'Translations stay.' );

		Lingobridge\Installer::install();
		if ( $saved ) {
			update_option( 'lingobridge_settings', $saved );
		}
	}

	public function test_report_shows_the_item_in_progress_as_waiting(): void {
		global $wpdb;
		$job = $this->start( array( $this->page( 'Bir' ), $this->page( 'İki' ) ) );
		$id  = (int) JobRepository::items( $job )[0]['id'];
		$wpdb->update( $wpdb->prefix . 'lingobridge_job_items', array( 'status' => 'running' ), array( 'id' => $id ) );
		$this->assertCount( 2, JobRepository::items( $job, 'pending' ) );
	}

	public function test_report_names_untitled_and_deleted_pages(): void {
		$page = $this->page( 'Silinecek' );
		$job  = $this->start( array( $page ) );
		wp_delete_post( $page, true );
		$item = \Lingobridge\Rest\Controller::item_payload( JobRepository::items( $job )[0] );
		$this->assertSame( '#' . $page, $item['title'] );
	}

	public function test_page_search_tells_the_post_type(): void {
		$page    = $this->page( 'Benzersizsayfa' );
		$request = new WP_REST_Request( 'GET', '/lingobridge/v1/posts' );
		$request->set_param( 'search', 'Benzersizsayfa' );
		$data = \Lingobridge\Rest\Controller::posts( $request )->get_data();
		$this->assertSame( array( $page, 'page' ), array( $data[0]['id'], $data[0]['post_type'] ) );
	}

	public function test_settings_screen_confirms_saving_and_never_prints_a_key(): void {
		require_once ABSPATH . 'wp-admin/includes/template.php';
		\Lingobridge\Secrets::set( 'openai', 'sk-test-0123456789abcdef' );
		add_settings_error( 'general', 'settings_updated', 'Saved-notice', 'success' );
		ob_start();
		\Lingobridge\Admin\Admin::page_settings();
		$html = (string) ob_get_clean();
		\Lingobridge\Secrets::set( 'openai', '' );
		$this->assertStringContainsString( 'Saved-notice', $html );
		$this->assertStringNotContainsString( 'sk-test-0123456789abcdef', $html );
		$this->assertSame( 1, substr_count( $html, 'name="lingobridge_settings[_form]"' ) );
		foreach ( array( 'provider', 'custom_base_url', 'libre_base_url', 'allow_local', 'site_context', 'protected_terms', 'formality', 'post_status', 'existing', 'slug_mode', 'source_statuses', 'use_memory', 'debug', 'delete_data' ) as $field ) {
			$this->assertStringContainsString( 'name="lingobridge_settings[' . $field . ']', $html );
		}
	}

	public function test_a_stop_during_retry_is_kept(): void {
		global $wpdb;
		$job = $this->start( array( $this->page( 'Yarış', array( 'post_content' => '<p>BREAK <b>olmaz</b></p>' ) ) ) );
		$this->run_job( $job );
		$stop = static function ( $sql ) use ( $job, $wpdb ) {
			if ( false !== strpos( $sql, "SET status = 'pending', attempts = 0" ) ) {
				$wpdb->update( $wpdb->prefix . 'lingobridge_jobs', array( 'status' => 'cancelled' ), array( 'id' => $job ) );
			}
			return $sql;
		};
		add_filter( 'query', $stop );
		JobService::control( $job, 'retry' );
		remove_filter( 'query', $stop );
		$this->assertSame( 'cancelled', JobRepository::status( $job ) );
	}

	public function test_links_are_repaired_when_time_runs_out_at_the_last_item(): void {
		global $wp_rewrite;
		$old = get_option( 'permalink_structure' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules();
		$first = $this->page( 'İlk', array( 'post_name' => 'lb-ilk' ) );
		$last  = $this->page( 'Son', array( 'post_name' => 'lb-son' ) );
		update_post_meta( $first, 'translated_note', '<a href="' . home_url( '/lb-son/' ) . '">Son</a>' );
		$job = $this->start( array( $first, $last ) );
		// The last item takes the rest of the time.
		add_action(
			'lingobridge_post_translated',
			static function ( $target, $source ) use ( $last ) {
				if ( (int) $source === $last ) {
					usleep( 1200000 );
				}
			},
			10,
			2
		);
		( new Runner() )->run_job( $job, microtime( true ) + 1 );
		$en     = Wpml::translation_id( $first, 'page', 'en' );
		$target = Context::permalink( Wpml::translation_id( $last, 'page', 'en' ) );
		$note   = (string) get_post_meta( $en, 'translated_note', true );
		$status = JobRepository::status( $job );
		$wp_rewrite->set_permalink_structure( $old );
		$this->assertTrue( 'done' !== $status || false !== strpos( $note, $target ), "Job $status before its links were repaired: $note" );
		$this->run_job( $job );
		$this->assertSame( 'done', JobRepository::status( $job ) );
		$this->assertStringContainsString( 'href="' . $target . '"', (string) get_post_meta( $en, 'translated_note', true ) );
	}

	public function test_outdated_mode_keeps_translated_menus(): void {
		$page = $this->page( 'Menüdeki' );
		$menu = wp_create_nav_menu( 'Deneme menü ' . wp_rand() );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $page, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		$menu_job = static fn( string $existing ) => JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => true, 'existing' => $existing ), 1 );
		$this->run_job( $menu_job( 'skip' ) );
		$en = Wpml::translation_id( $menu, 'nav_menu', 'en' );
		$this->assertGreaterThan( 0, $en );
		wp_update_nav_menu_item( $en, 0, array( 'menu-item-title' => 'Elle eklendi', 'menu-item-url' => 'https://example.com/', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
		$this->run_job( $menu_job( 'outdated' ) );
		$titles = wp_list_pluck( (array) wp_get_nav_menu_items( $en ), 'title' );
		wp_delete_nav_menu( $menu );
		wp_delete_nav_menu( $en );
		$this->assertContains( 'Elle eklendi', $titles );
	}

	public function test_virtual_menu_items_are_not_copied(): void {
		$menu = wp_create_nav_menu( 'Dil seçicili menü ' . wp_rand() );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Katalog', 'menu-item-url' => 'https://example.com/katalog/', 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
		// What WPML's language switcher adds to every menu it reads.
		$switcher = static function ( $items ) {
			$items[] = (object) array(
				'ID'               => 'wpml-ls-6-tr',
				'db_id'            => 0,
				'type'             => 'wpml_ls_menu_item',
				'object'           => 'wpml_ls_menu_item',
				'object_id'        => 0,
				'menu_item_parent' => 0,
				'menu_order'       => 99,
				'title'            => 'TR',
				'url'              => home_url( '/' ),
				'target'           => '',
				'attr_title'       => '',
				'description'      => '',
				'classes'          => array( 'wpml-ls-item' ),
				'xfn'              => '',
			);
			return $items;
		};
		add_filter( 'wp_get_nav_menu_items', $switcher );
		$this->run_job( JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => true, 'existing' => 'skip' ), 1 ) );
		remove_filter( 'wp_get_nav_menu_items', $switcher );
		$en    = Wpml::translation_id( $menu, 'nav_menu', 'en' );
		$types = wp_list_pluck( (array) wp_get_nav_menu_items( $en ), 'type' );
		$this->assertGreaterThan( 0, $en );
		$this->assertSame( array( 'custom' ), $types );

		// A broken copy saved by an older version is removed by "update outdated ones"; the rest stays.
		wp_update_nav_menu_item( $en, 0, array( 'menu-item-title' => '', 'menu-item-type' => 'wpml_ls_menu_item', 'menu-item-object' => 'wpml_ls_menu_item', 'menu-item-status' => 'publish' ) );
		$this->assertCount( 2, (array) wp_get_nav_menu_items( $en ) );
		$this->run_job( JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => true, 'existing' => 'outdated' ), 1 ) );
		$types = wp_list_pluck( (array) wp_get_nav_menu_items( $en ), 'type' );
		wp_delete_nav_menu( $menu );
		wp_delete_nav_menu( $en );
		$this->assertSame( array( 'custom' ), $types );
	}

	/**
	 * Elementor page with a few headings.
	 */
	private function elementor_page( string $title ): int {
		$page = $this->page( $title );
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$els = array();
		foreach ( array( 'Biz kimiz?', 'Hamur makineleri üretiyoruz.', 'Konya merkezli fabrika' ) as $i => $text ) {
			$els[] = array( 'id' => 'h' . $i, 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => $text ) );
		}
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( $els ) ) );
		return $page;
	}

	public function test_written_translations_are_kept_out_of_wpml_page_builder_rebuilds(): void {
		if ( ! class_exists( 'WPML_PB_Last_Translation_Edit_Mode' ) ) {
			eval( 'class WPML_PB_Last_Translation_Edit_Mode { public static $native = array(); public static function set_native_editor( $id ) { self::$native[] = (int) $id; } }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		}
		$seen = null;
		add_action(
			'save_post',
			static function ( $id ) use ( &$seen ) {
				if ( 'en' === Wpml::post_language( (int) $id ) ) {
					$seen = apply_filters( 'wpml_pb_is_editing_translation_with_native_editor', false, $id );
				}
			}
		);
		$page = $this->elementor_page( 'Yerel düzenleyici' );
		$this->run_job( $this->start( array( $page ) ) );
		$en = Wpml::translation_id( $page, 'page', 'en' );
		$this->assertContains( $en, WPML_PB_Last_Translation_Edit_Mode::$native );
		$this->assertTrue( $seen, 'WPML sees the save as an edit with the WordPress editor.' );
		$this->assertFalse( apply_filters( 'wpml_pb_is_editing_translation_with_native_editor', false, $en ), 'Only while this plugin writes.' );
	}

	public function test_translation_reverted_by_wpml_is_repaired_from_memory(): void {
		$page = $this->elementor_page( 'Geri dönen' );
		$this->run_job( $this->start( array( $page ) ) );
		$en = Wpml::translation_id( $page, 'page', 'en' );
		$this->assertStringContainsString( '[EN]Biz kimiz?', get_post_meta( $en, '_elementor_data', true ) );

		// What WPML's page builder integration did on the live site: the original copied over the translation.
		update_post_meta( $en, '_elementor_data', wp_slash( get_post_meta( $page, '_elementor_data', true ) ) );
		$this->assertTrue( PostWriter::holds_original_text( $page, $en ) );

		Lingobridge_Fake_Provider::$calls = array();
		$job = $this->start( array( $page ), array( 'existing' => 'outdated' ) );
		$this->run_job( $job );
		$this->assertSame( 1, JobRepository::counts( $job )['done'] );
		$this->assertStringContainsString( '[EN]Biz kimiz?', get_post_meta( $en, '_elementor_data', true ) );
		$this->assertSame( array(), Lingobridge_Fake_Provider::$calls, 'Repaired from translation memory, the service is not paid again.' );
		$this->assertFalse( PostWriter::holds_original_text( $page, $en ) );
	}

	public function test_hand_edited_elementor_translation_is_still_kept(): void {
		$page = $this->elementor_page( 'Elle düzenlenen' );
		$this->run_job( $this->start( array( $page ) ) );
		$en   = Wpml::translation_id( $page, 'page', 'en' );
		$data = str_replace( '[EN]Biz kimiz?', 'Who we are', get_post_meta( $en, '_elementor_data', true ) );
		update_post_meta( $en, '_elementor_data', wp_slash( $data ) );
		wp_update_post( array( 'ID' => $page, 'post_title' => 'Elle düzenlenen 2' ) );
		$job = $this->start( array( $page ), array( 'existing' => 'outdated' ) );
		$this->run_job( $job );
		$this->assertSame( 1, JobRepository::counts( $job )['skipped'] );
		$this->assertStringContainsString( 'Who we are', get_post_meta( $en, '_elementor_data', true ) );
	}
}
