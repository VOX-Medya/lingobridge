<?php
/**
 * Regression tests for the WordPress.org review of 2026-12-16: a job belongs to the user who started it.
 * Other translators can neither see it nor control it; site administrators can do both.
 *
 * @package Lingobridge\Tests
 */

use Lingobridge\Jobs\JobRepository;
use Lingobridge\Content\Links;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Wpml\Wpml;
use PHPUnit\Framework\TestCase;

class JobAccessTest extends TestCase {

	const ROLE = 'lb_access_translator';

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Users to delete.
	 *
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		global $wpdb;
		wp_set_current_user( 1 );
		Lingobridge_WPML_Mock::$current       = 'tr';
		Lingobridge_Fake_Provider::$fail_next = '';
		$wpdb->query( "DELETE FROM {$wpdb->prefix}lingobridge_jobs" );
		$wpdb->query( "DELETE FROM {$wpdb->prefix}lingobridge_job_items" );
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name = 'lingobridge_runner_lock'" );
		// Edits and publishes their own pages, translates, nothing else: no other people's pages, no menus, no settings.
		add_role(
			self::ROLE,
			'Translator',
			array(
				'read'                  => true,
				'edit_pages'            => true,
				'edit_published_pages'  => true,
				'publish_pages'         => true,
				'lingobridge_translate' => true,
			)
		);
	}

	protected function tearDown(): void {
		wp_set_current_user( 1 );
		foreach ( $this->posts as $id ) {
			$t = Wpml::translation_id( $id, (string) get_post_type( $id ), 'en' );
			if ( $t ) {
				wp_delete_post( $t, true );
			}
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		remove_role( self::ROLE );
	}

	private function translator(): int {
		$id            = (int) wp_insert_user(
			array(
				'user_login' => 'lbaccess' . wp_rand(),
				'user_pass'  => wp_generate_password(),
				'role'       => self::ROLE,
			)
		);
		$this->users[] = $id;
		return $id;
	}

	private function page( string $title, int $author, string $status = 'publish' ): int {
		$id            = (int) wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => $status,
					'post_author'  => $author,
					'post_title'   => $title,
					'post_content' => "<p>$title metni.</p>",
				)
			)
		);
		$this->posts[] = $id;
		return $id;
	}

	private function start( array $ids, int $user ): int {
		$job = JobService::start(
			array(
				'langs'      => array( 'en' ),
				'post_types' => array( 'page' ),
				'taxonomies' => array(),
				'menus'      => false,
				'strings'    => false,
				'media'      => false,
				'post_ids'   => $ids,
			),
			$user
		);
		$this->assertIsInt( $job );
		return $job;
	}

	private function call( int $user, string $method, string $path, array $body = array() ): WP_REST_Response {
		wp_set_current_user( $user );
		$request = new WP_REST_Request( $method, '/lingobridge/v1' . $path );
		if ( 'GET' === $method ) {
			$request->set_query_params( $body );
		} else {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		$response = rest_do_request( $request );
		wp_set_current_user( 1 );
		return $response;
	}

	private function listed( int $user ): array {
		$response = $this->call( $user, 'GET', '/jobs' );
		$this->assertSame( 200, $response->get_status() );
		return array_map( static fn( $job ) => (int) $job['id'], $response->get_data() );
	}

	public function test_another_translators_job_cannot_be_seen_or_controlled(): void {
		$alice = $this->translator();
		$bob   = $this->translator();
		$job   = $this->start( array( $this->page( 'Alice sayfası', $alice ) ), $alice );
		JobRepository::set_status( $job, 'paused' );

		$this->assertSame( 404, $this->call( $bob, 'GET', "/jobs/$job" )->get_status() );
		$this->assertSame( 404, $this->call( $bob, 'GET', "/jobs/$job", array( 'tick' => 1 ) )->get_status() );
		$this->assertSame( 404, $this->call( $bob, 'GET', "/jobs/$job/items" )->get_status() );
		$this->assertSame( 404, $this->call( $bob, 'GET', "/jobs/$job/items", array( 'status' => 'error' ) )->get_status() );
		foreach ( array( 'pause', 'resume', 'cancel', 'retry', 'delete', 'publish' ) as $action ) {
			$this->assertSame( 404, $this->call( $bob, 'POST', "/jobs/$job/action", array( 'action' => $action ) )->get_status(), $action );
			$this->assertSame( 'paused', JobRepository::status( $job ), $action );
		}
		$this->assertNotContains( $job, $this->listed( $bob ) );
		$this->assertSame( 1, JobRepository::counts( $job )['total'] );

		// The owner still has the job.
		$this->assertSame( 200, $this->call( $alice, 'GET', "/jobs/$job" )->get_status() );
		$this->assertSame( 200, $this->call( $alice, 'GET', "/jobs/$job/items" )->get_status() );
		$this->assertContains( $job, $this->listed( $alice ) );
		$this->assertSame( 200, $this->call( $alice, 'POST', "/jobs/$job/action", array( 'action' => 'cancel' ) )->get_status() );
		$this->assertSame( 'cancelled', JobRepository::status( $job ) );
	}

	public function test_a_translator_cannot_control_an_administrators_job(): void {
		$bob = $this->translator();
		$job = $this->start( array( $this->page( 'Yönetici sayfası', 1 ) ), 1 );
		JobRepository::set_status( $job, 'paused' );
		$this->assertSame( 404, $this->call( $bob, 'POST', "/jobs/$job/action", array( 'action' => 'resume' ) )->get_status() );
		$this->assertSame( 'paused', JobRepository::status( $job ) );
		$this->assertSame( 404, $this->call( $bob, 'GET', "/jobs/$job" )->get_status() );
		$this->assertNotContains( $job, $this->listed( $bob ) );
	}

	public function test_a_missing_job_answers_like_a_foreign_one(): void {
		$bob = $this->translator();
		$this->assertSame( 404, $this->call( $bob, 'GET', '/jobs/999999' )->get_status() );
		$this->assertSame( 404, $this->call( 1, 'GET', '/jobs/999999' )->get_status() );
	}

	public function test_job_list_holds_own_jobs_and_administrators_see_all(): void {
		$alice = $this->translator();
		$bob   = $this->translator();
		$a     = $this->start( array( $this->page( 'Alice', $alice ) ), $alice );
		$b     = $this->start( array( $this->page( 'Bob', $bob ) ), $bob );
		$admin = $this->start( array( $this->page( 'Yönetici', 1 ) ), 1 );

		$this->assertSame( array( $a ), $this->listed( $alice ) );
		$this->assertSame( array( $b ), $this->listed( $bob ) );
		$this->assertSame( array( $admin, $b, $a ), $this->listed( 1 ) );
	}

	public function test_an_administrator_controls_every_job(): void {
		$alice = $this->translator();
		$job   = $this->start( array( $this->page( 'Alice', $alice ) ), $alice );
		$this->assertSame( 200, $this->call( 1, 'GET', "/jobs/$job" )->get_status() );
		$this->assertSame( 200, $this->call( 1, 'GET', "/jobs/$job/items" )->get_status() );
		$this->assertSame( 200, $this->call( 1, 'POST', "/jobs/$job/action", array( 'action' => 'pause' ) )->get_status() );
		$this->assertSame( 'paused', JobRepository::status( $job ) );
		$this->assertSame( 200, $this->call( 1, 'POST', "/jobs/$job/action", array( 'action' => 'delete' ) )->get_status() );
		$this->assertNull( JobRepository::get( $job ) );
	}

	public function test_names_of_items_the_user_cannot_edit_are_not_shown(): void {
		$alice  = $this->translator();
		$secret = $this->page( 'Gizli yönetici taslağı', 1, 'draft' );
		$own    = $this->page( 'Alice kendi sayfası', $alice );
		// A job of Alice that holds a page she cannot edit: for example one started before her rights were taken away.
		$job = JobRepository::create(
			'tr',
			array( 'en' ),
			array(),
			array(
				array( 'type' => 'post', 'id' => $secret, 'sub' => 'page', 'phase' => JobRepository::PHASE_POSTS, 'sort' => 0 ),
				array( 'type' => 'post', 'id' => $own, 'sub' => 'page', 'phase' => JobRepository::PHASE_POSTS, 'sort' => 1 ),
				array( 'type' => 'strings', 'id' => 0, 'sub' => 'admin_texts_blogname', 'phase' => JobRepository::PHASE_STRINGS, 'sort' => 2 ),
			),
			$alice
		);
		foreach ( JobRepository::items( $job ) as $item ) {
			JobRepository::finish_item( (int) $item['id'], 'error', 0, 'Failed.' );
		}

		$items = array();
		foreach ( $this->call( $alice, 'GET', "/jobs/$job/items" )->get_data() as $row ) {
			$items[ $row['type'] . ':' . $row['sub'] . ':' . $row['title'] ] = $row;
		}
		$this->assertArrayHasKey( "post:page:#$secret", $items );
		$this->assertSame( '', $items[ "post:page:#$secret" ]['edit_url'] );
		$this->assertArrayHasKey( 'post:page:Alice kendi sayfası', $items );
		$this->assertArrayHasKey( 'strings:admin_texts_blogname:#0', $items );

		$errors = wp_list_pluck( $this->call( $alice, 'GET', "/jobs/$job" )->get_data()['errors'], 'title' );
		$this->assertNotContains( 'Gizli yönetici taslağı', $errors );
		$this->assertContains( 'Alice kendi sayfası', $errors );

		// The administrator sees every name.
		$titles = wp_list_pluck( $this->call( 1, 'GET', "/jobs/$job/items" )->get_data(), 'title' );
		$this->assertContains( 'Gizli yönetici taslağı', $titles );
	}

	public function test_links_to_a_translation_the_user_cannot_edit_are_not_shown(): void {
		$alice = $this->translator();
		$own   = $this->page( 'Alice kendi sayfası', $alice );
		// A translation of her page that the administrator made and kept as a private draft.
		$other = $this->page( 'Yöneticinin çevirisi', 1, 'draft' );
		$job   = JobRepository::create(
			'tr',
			array( 'en' ),
			array(),
			array( array( 'type' => 'post', 'id' => $own, 'sub' => 'page', 'phase' => JobRepository::PHASE_POSTS, 'sort' => 0 ) ),
			$alice
		);
		JobRepository::finish_item( (int) JobRepository::items( $job )[0]['id'], 'skipped', $other, 'Kept.' );

		$row = $this->call( $alice, 'GET', "/jobs/$job/items" )->get_data()[0];
		$this->assertSame( 'Alice kendi sayfası', $row['title'] );
		$this->assertSame( '', $row['edit_url'] );
		$this->assertSame( '', $row['view_url'] );
		$row = $this->call( 1, 'GET', "/jobs/$job/items" )->get_data()[0];
		$this->assertNotSame( '', $row['edit_url'] );
	}

	public function test_a_translators_job_holds_only_what_they_may_edit(): void {
		$alice  = $this->translator();
		$own    = $this->page( 'Alice kendi sayfası', $alice );
		$others = $this->page( 'Yöneticinin sayfası', 1 );
		$draft  = $this->page( 'Yöneticinin taslağı', 1, 'draft' );
		$input  = array(
			'langs'      => array( 'en' ),
			'post_types' => array( 'page' ),
			'taxonomies' => array( 'category' ),
			'menus'      => true,
			'strings'    => true,
			'media'      => true,
			'statuses'   => array( 'publish', 'draft' ),
		);

		$response = $this->call( $alice, 'POST', '/jobs', $input );
		$this->assertSame( 200, $response->get_status() );
		$job   = (int) $response->get_data()['id'];
		$items = JobRepository::items( $job, '', 1000 );
		$ids   = array_map( 'intval', wp_list_pluck( $items, 'object_id' ) );
		$this->assertContains( $own, $ids );
		$this->assertNotContains( $others, $ids );
		$this->assertNotContains( $draft, $ids );
		foreach ( $items as $item ) {
			$this->assertSame( 'post', $item['object_type'] );
			$this->assertTrue( user_can( $alice, 'edit_post', (int) $item['object_id'] ) );
		}

		// The count shown before starting matches what the job holds.
		$summary = $this->call( $alice, 'POST', '/inventory', $input )->get_data();
		$this->assertSame( count( $items ), (int) $summary['posts'] );
		$this->assertSame( 0, (int) $summary['terms'] + (int) $summary['menus'] + (int) $summary['strings'] + (int) $summary['media'] );

		// The administrator's job of the same scope still covers everything.
		$admin_job = JobService::start( $input, 1 );
		$this->assertIsInt( $admin_job );
		$admin_ids = array_map( 'intval', wp_list_pluck( JobRepository::items( $admin_job, '', 1000 ), 'object_id' ) );
		$this->assertContains( $others, $admin_ids );
		$this->assertContains( $draft, $admin_ids );
	}

	public function test_a_translator_with_nothing_to_edit_gets_an_error_not_a_job(): void {
		$bob = $this->translator();
		$this->page( 'Yöneticinin sayfası', 1 );
		$response = $this->call(
			$bob,
			'POST',
			'/jobs',
			array(
				'langs'      => array( 'en' ),
				'post_types' => array( 'page' ),
				'taxonomies' => array(),
				'menus'      => false,
				'strings'    => false,
				'media'      => false,
			)
		);
		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( array(), $this->listed( $bob ) );
	}

	/**
	 * Review of 2026-12-21: the link repair at the end of a job, a trial, a tick or a retry must not change
	 * translations the job's creator may not edit.
	 */
	public function test_link_repair_leaves_translations_the_user_cannot_edit(): void {
		global $wp_rewrite;
		$old = get_option( 'permalink_structure' );
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules();
		try {
			$alice = $this->translator();
			$admin = $this->page( 'Yönetici kaynak', 1 );
			$this->run_job( $this->start( array( $admin ), 1 ) );
			$foreign = Wpml::translation_id( $admin, 'page', 'en' );
			$this->assertGreaterThan( 0, $foreign );
			$this->assertFalse( user_can( $alice, 'edit_post', $foreign ) );

			// The administrator's translation links to a page of Alice that has no translation yet.
			$target = $this->page( 'Alice hedef', $alice );
			$note   = '<a href="' . get_permalink( $target ) . '">Hedef</a>';
			update_post_meta( $foreign, 'lb_note', $note );
			update_post_meta( $foreign, Links::META, '0' );

			// Alice's job translates the target, so the link could now be repaired, but it is not her page.
			$this->run_job( $this->start( array( $target ), $alice ) );
			$this->assertSame( 'done', JobRepository::status( (int) JobRepository::recent( 1, $alice )[0]['id'] ) );
			$this->assertSame( $note, get_post_meta( $foreign, 'lb_note', true ), 'Job' );
			$this->assertSame( '0', get_post_meta( $foreign, Links::META, true ), 'Job: marker kept' );

			// A trial, a tick and a retry of Alice leave it alone too.
			$trial = $this->call( $alice, 'POST', '/trial', array( 'post_id' => $this->page( 'Alice deneme', $alice ), 'lang' => 'en' ) );
			$this->assertSame( 200, $trial->get_status() );
			$job = $this->start( array( $this->page( 'Alice üçüncü', $alice ) ), $alice );
			$this->assertSame( 200, $this->call( $alice, 'GET', "/jobs/$job", array( 'tick' => 1 ) )->get_status() );
			$this->assertSame( 200, $this->call( $alice, 'POST', "/jobs/$job/action", array( 'action' => 'retry' ) )->get_status() );
			$this->assertSame( $note, get_post_meta( $foreign, 'lb_note', true ), 'Trial, tick, retry' );
			$this->assertSame( '0', get_post_meta( $foreign, Links::META, true ), 'Trial, tick, retry: marker kept' );

			// The administrator's next job repairs it.
			$this->run_job( $this->start( array( $this->page( 'Yönetici ikinci', 1 ) ), 1 ) );
			$this->assertStringContainsString( \Lingobridge\Content\Context::permalink( Wpml::translation_id( $target, 'page', 'en' ) ), (string) get_post_meta( $foreign, 'lb_note', true ) );
			$this->assertSame( '', get_post_meta( $foreign, Links::META, true ) );
		} finally {
			$wp_rewrite->set_permalink_structure( $old );
			$wp_rewrite->flush_rules();
		}
	}

	public function test_link_repair_ends_when_every_marked_post_is_skipped(): void {
		$alice   = $this->translator();
		$foreign = array();
		for ( $i = 0; $i < 25; $i++ ) {
			$foreign[] = $this->page( "Yönetici $i", 1 );
			update_post_meta( end( $foreign ), Links::META, '0' );
		}
		wp_set_current_user( $alice );
		$this->assertTrue( Links::finish( 999, 'tr', microtime( true ) + 10 ) );
		wp_set_current_user( 1 );
		foreach ( $foreign as $id ) {
			$this->assertSame( '0', get_post_meta( $id, Links::META, true ) );
		}
	}

	public function test_a_tick_advances_only_the_requested_job(): void {
		$alice = $this->translator();
		$bob   = $this->translator();
		$a     = $this->start( array( $this->page( 'Alice bekleyen', $alice ) ), $alice );
		$b     = $this->start( array( $this->page( 'Bob ilerleyen', $bob ) ), $bob );
		$this->assertSame( 'running', JobRepository::status( $a ) );
		$this->assertSame( 200, $this->call( $bob, 'GET', "/jobs/$b", array( 'tick' => 1 ) )->get_status() );
		$this->assertSame( 0, JobRepository::counts( $b )['pending'] );
		$this->assertSame( 1, JobRepository::counts( $a )['pending'], "Bob's tick moved Alice's job." );
	}

	private function run_job( int $job ): void {
		( new Runner() )->run_job( $job, microtime( true ) + 30 );
	}
}
