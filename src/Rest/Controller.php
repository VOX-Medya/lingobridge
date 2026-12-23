<?php
/**
 * REST API used by the admin screens.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Rest;

use Lingobridge\Admin\Donation;
use Lingobridge\Environment;
use Lingobridge\Installer;
use Lingobridge\Jobs\Inventory;
use Lingobridge\Jobs\JobRepository;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\Registry;
use Lingobridge\Wpml\Wpml;
use Lingobridge\Writer\MediaWriter;
use Lingobridge\Writer\StringWriter;

defined( 'ABSPATH' ) || exit;

/**
 * Routes under /wp-json/lingobridge/v1. Every route requires the lingobridge_translate capability
 * (administrators have it) and the REST nonce sent by the admin screens. A job belongs to the user who
 * started it: only that user and site administrators (manage_options) see it or control it.
 */
final class Controller {

	const NS = 'lingobridge/v1';

	/**
	 * Register routes.
	 */
	public static function register(): void {
		$perm     = array( self::class, 'can' );
		$job_perm = array( self::class, 'can_job' );

		register_rest_route(
			self::NS,
			'/environment',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'environment' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			self::NS,
			'/inventory',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'inventory' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			self::NS,
			'/jobs',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'list_jobs' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'create_job' ),
					'permission_callback' => $perm,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/jobs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'job' ),
				'permission_callback' => $job_perm,
				'args'                => array(
					'id'   => array( 'sanitize_callback' => 'absint' ),
					'tick' => array( 'sanitize_callback' => 'rest_sanitize_boolean' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/jobs/(?P<id>\d+)/action',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'job_action' ),
				'permission_callback' => $job_perm,
				'args'                => array(
					'id'     => array( 'sanitize_callback' => 'absint' ),
					'action' => array(
						'required' => true,
						'enum'     => array( 'pause', 'resume', 'cancel', 'retry', 'delete', 'publish' ),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/jobs/(?P<id>\d+)/items',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'job_items' ),
				'permission_callback' => $job_perm,
				'args'                => array(
					'id'     => array( 'sanitize_callback' => 'absint' ),
					'status' => array(
						'default' => '',
						'enum'    => array( '', 'pending', 'running', 'done', 'skipped', 'error' ),
					),
					'page'   => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/trial',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'trial' ),
				'permission_callback' => $perm,
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'lang'    => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'posts' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			self::NS,
			'/provider/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'test_provider' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			self::NS,
			'/donation/dismiss',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'dismiss_donation' ),
				'permission_callback' => $perm,
			)
		);
		MemoryController::register();
	}

	/**
	 * Permission check.
	 *
	 * @return bool
	 */
	public static function can(): bool {
		return current_user_can( Installer::CAPABILITY ) || current_user_can( 'manage_options' );
	}

	/**
	 * Permission check of the routes of one job: the general check, and the job must be the user's own
	 * unless the user is a site administrator. Somebody else's job answers like a missing one.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public static function can_job( \WP_REST_Request $request ) {
		if ( ! self::can() ) {
			return false;
		}
		$job = JobRepository::get( absint( $request['id'] ) );
		if ( ! $job || ! JobService::can_access( $job, get_current_user_id() ) ) {
			return new \WP_Error( 'lingobridge_no_job', __( 'Job not found.', 'lingobridge' ), array( 'status' => 404 ) );
		}
		return true;
	}

	/**
	 * GET /environment.
	 *
	 * @return \WP_REST_Response
	 */
	public static function environment(): \WP_REST_Response {
		$types = array();
		foreach ( Wpml::is_active() ? Wpml::translatable_post_types() : array() as $type ) {
			$obj     = get_post_type_object( $type );
			$types[] = array(
				'name'  => $type,
				'label' => $obj ? $obj->labels->name : $type,
			);
		}
		$taxes = array();
		foreach ( Wpml::is_active() ? Wpml::translatable_taxonomies() : array() as $tax ) {
			$obj     = get_taxonomy( $tax );
			$taxes[] = array(
				'name'  => $tax,
				'label' => $obj ? $obj->labels->name : $tax,
			);
		}
		return rest_ensure_response(
			array(
				'checks'     => Environment::checks(),
				'ready'      => Environment::ready(),
				'source'     => Wpml::is_active() ? Wpml::default_language() : '',
				'languages'  => Wpml::is_active() ? array_values( Wpml::languages() ) : array(),
				'post_types' => $types,
				'taxonomies' => $taxes,
				'strings'    => StringWriter::available(),
				'media'      => MediaWriter::available(),
			)
		);
	}

	/**
	 * POST /inventory.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function inventory( \WP_REST_Request $request ): \WP_REST_Response {
		$scope                  = JobService::scope( (array) $request->get_json_params() );
		$units                  = JobService::allowed_units( Inventory::units( $scope['source'], $scope ), get_current_user_id() );
		$summary                = Inventory::summary( $units );
		$summary['languages']   = count( $scope['langs'] );
		$summary['total_chars'] = $summary['chars'] * max( 1, count( $scope['langs'] ) );
		return rest_ensure_response( $summary );
	}

	/**
	 * POST /jobs.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_job( \WP_REST_Request $request ) {
		$job_id = JobService::start( (array) $request->get_json_params(), get_current_user_id() );
		if ( is_wp_error( $job_id ) ) {
			$job_id->add_data( array( 'status' => 400 ) );
			return $job_id;
		}
		return rest_ensure_response( self::job_payload( $job_id ) );
	}

	/**
	 * GET /jobs: the user's own jobs, or every job for a site administrator.
	 *
	 * @return \WP_REST_Response
	 */
	public static function list_jobs(): \WP_REST_Response {
		$user = get_current_user_id();
		$out  = array();
		foreach ( JobRepository::recent( 30, JobService::sees_all_jobs( $user ) ? 0 : $user ) as $job ) {
			$out[] = self::job_payload( (int) $job['id'] );
		}
		return rest_ensure_response( $out );
	}

	/**
	 * GET /jobs/{id}. With tick=1 it also advances this job (and no other) for a few seconds, so progress
	 * continues while the screen is open even when background processing is unreliable.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function job( \WP_REST_Request $request ) {
		$job_id = (int) $request['id'];
		$job    = JobRepository::get( $job_id );
		if ( ! $job ) {
			return new \WP_Error( 'lingobridge_no_job', __( 'Job not found.', 'lingobridge' ), array( 'status' => 404 ) );
		}
		if ( $request['tick'] && 'running' === $job['status'] ) {
			// Only this job: a tick from one user must not move other users' jobs.
			( new Runner() )->run_one( $job_id, 8 );
		}
		return rest_ensure_response( self::job_payload( $job_id ) );
	}

	/**
	 * POST /jobs/{id}/action.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function job_action( \WP_REST_Request $request ) {
		$res = JobService::control( (int) $request['id'], (string) $request['action'] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( 'delete' !== $request['action'] ) {
			$res['job'] = self::job_payload( (int) $request['id'] );
		}
		return rest_ensure_response( $res );
	}

	/**
	 * GET /jobs/{id}/items.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function job_items( \WP_REST_Request $request ): \WP_REST_Response {
		$per  = 50;
		$page = max( 1, (int) $request['page'] );
		$rows = JobRepository::items( (int) $request['id'], (string) $request['status'], $per, ( $page - 1 ) * $per );
		return rest_ensure_response( array_map( array( self::class, 'item_payload' ), $rows ) );
	}

	/**
	 * POST /trial.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function trial( \WP_REST_Request $request ) {
		$item = JobService::trial( (int) $request['post_id'], (string) $request['lang'], (array) $request->get_json_params(), get_current_user_id() );
		if ( is_wp_error( $item ) ) {
			$item->add_data( array( 'status' => 400 ) );
			return $item;
		}
		return rest_ensure_response( self::item_payload( $item ) );
	}

	/**
	 * GET /posts: pages and posts for the trial picker.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function posts( \WP_REST_Request $request ): \WP_REST_Response {
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$types  = Wpml::is_active() ? Wpml::translatable_post_types() : array( 'page', 'post' );
		$query  = new \WP_Query(
			array(
				'post_type'        => $types,
				'post_status'      => array( 'publish', 'private', 'draft' ),
				's'                => $search,
				'posts_per_page'   => 20,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Leaves out Elementor's site settings ("kit").
				'meta_query'       => array(
					'relation' => 'OR',
					array(
						'key'     => '_elementor_template_type',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_elementor_template_type',
						'value'   => 'kit',
						'compare' => '!=',
					),
				),
				'orderby'          => '' === $search ? 'menu_order date' : 'relevance',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$out = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$type  = get_post_type_object( $post->post_type );
			$out[] = array(
				'id'        => $post->ID,
				'title'     => '' !== $post->post_title ? $post->post_title : '#' . $post->ID,
				'type'      => $type ? $type->labels->singular_name : $post->post_type,
				'post_type' => $post->post_type,
			);
		}
		return rest_ensure_response( $out );
	}

	/**
	 * POST /provider/test.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function test_provider() {
		try {
			Registry::make()->test_connection();
		} catch ( ProviderError $e ) {
			return new \WP_Error( 'lingobridge_provider', $e->getMessage(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * POST /donation/dismiss.
	 *
	 * @return \WP_REST_Response
	 */
	public static function dismiss_donation(): \WP_REST_Response {
		Donation::dismiss( get_current_user_id() );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Job as sent to the browser.
	 *
	 * @param int $job_id Job id.
	 * @return array<string,mixed>
	 */
	public static function job_payload( int $job_id ): array {
		$job = JobRepository::get( $job_id );
		if ( ! $job ) {
			return array();
		}
		$counts   = JobRepository::counts( $job_id );
		$finished = $counts['done'] + $counts['skipped'] + $counts['error'];
		$langs    = Wpml::is_active() ? Wpml::languages() : array();
		return array(
			'id'         => $job_id,
			'status'     => $job['status'],
			'message'    => (string) $job['message'],
			'source'     => $job['source_lang'],
			'langs'      => array_map(
				static fn( $c ) => array(
					'code' => $c,
					'name' => $langs[ $c ]['native_name'] ?? $c,
				),
				$job['langs']
			),
			'trial'      => ! empty( $job['options']['trial'] ),
			'counts'     => $counts,
			'progress'   => $counts['total'] ? (int) floor( 100 * $finished / $counts['total'] ) : 100,
			'created_at' => (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) strtotime( $job['created_at'] . ' UTC' ) ),
			'errors'     => array_map( array( self::class, 'item_payload' ), JobRepository::items( $job_id, 'error', 10 ) ),
			'donate'     => Donation::payload( get_current_user_id() ),
		);
	}

	/**
	 * Item as sent to the browser. Names and links of things the current user may not edit are left out.
	 *
	 * @param array<string,mixed> $item Item row.
	 * @return array<string,mixed>
	 */
	public static function item_payload( array $item ): array {
		if ( empty( $item ) ) {
			return array();
		}
		$type   = (string) $item['object_type'];
		$id     = (int) $item['object_id'];
		$result = (int) $item['result_id'];
		$title  = '';
		$edit   = '';
		$view   = '';
		if ( ! JobService::user_can_edit_unit( get_current_user_id(), $type, $id, (string) $item['object_sub'] ) ) {
			$title = '#' . $id;
		} elseif ( 'post' === $type ) {
			$title = get_the_title( $id );
			$title = '' !== $title ? $title : '#' . $id;
			if ( $result ) {
				$edit = (string) get_edit_post_link( $result, 'raw' );
				$view = (string) Wpml::in_language(
					(string) $item['lang'],
					static fn() => 'publish' === get_post_status( $result ) ? get_permalink( $result ) : get_preview_post_link( $result )
				);
			}
		} elseif ( 'term' === $type ) {
			$term  = get_term( $id, (string) $item['object_sub'] );
			$title = $term instanceof \WP_Term ? $term->name : '#' . $id;
			if ( $result ) {
				$edit = (string) get_edit_term_link( $result, (string) $item['object_sub'] );
			}
		} elseif ( 'media' === $type ) {
			$title = (string) get_the_title( $id );
			if ( '' === trim( $title ) ) {
				$title = wp_basename( (string) get_attached_file( $id ) );
			}
			if ( $result ) {
				$edit = (string) get_edit_post_link( $result, 'raw' );
			}
		} elseif ( 'strings' === $type ) {
			$title = StringWriter::group_title( (string) $item['object_sub'] );
			$edit  = admin_url( 'admin.php?page=wpml-string-translation/menu/string-translation.php&context=' . rawurlencode( (string) $item['object_sub'] ) );
		} elseif ( 'menu' === $type ) {
			$menu  = wp_get_nav_menu_object( $id );
			$title = $menu ? $menu->name : '#' . $id;
			if ( $result ) {
				$edit = admin_url( 'nav-menus.php?action=edit&menu=' . $result );
			}
		}
		// The translation may belong to somebody else, for example one the job kept instead of writing over it.
		if ( $result && in_array( $type, array( 'post', 'media' ), true ) && ! current_user_can( 'edit_post', $result ) ) {
			$edit = '';
			$view = '';
		}
		return array(
			'id'       => (int) $item['id'],
			'job_id'   => (int) ( $item['job_id'] ?? 0 ),
			'type'     => $type,
			'sub'      => (string) $item['object_sub'],
			'title'    => html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ),
			'lang'     => (string) $item['lang'],
			'status'   => (string) $item['status'],
			'message'  => (string) $item['message'],
			'edit_url' => $edit,
			'view_url' => $view,
		);
	}
}
