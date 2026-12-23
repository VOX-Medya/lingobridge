<?php
/**
 * Starts and controls jobs.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Jobs;

use Lingobridge\Settings;
use Lingobridge\Writer\PostWriter;
use Lingobridge\Wpml\Wpml;
use Lingobridge\Writer\MediaWriter;
use Lingobridge\Writer\StringWriter;

defined( 'ABSPATH' ) || exit;

/**
 * Validates job requests coming from the wizard, REST or WP-CLI.
 */
final class JobService {

	/**
	 * Marks drafts made by the one-page trial, so "Publish all drafts" of the site job includes them.
	 */
	const TRIAL_META = '_lingobridge_trial';

	/**
	 * Normalise and validate a scope.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function scope( array $input ): array {
		$source = Wpml::default_language();
		$active = array_keys( Wpml::languages() );
		$langs  = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $input['langs'] ?? array() ) ), array_diff( $active, array( $source ) ) ) );

		$all_types = Wpml::translatable_post_types();
		$types     = isset( $input['post_types'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $input['post_types'] ), $all_types ) ) : $all_types;
		$all_taxes = Wpml::translatable_taxonomies();
		$taxes     = isset( $input['taxonomies'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $input['taxonomies'] ), $all_taxes ) ) : $all_taxes;

		$settings = Settings::all();
		$statuses = isset( $input['statuses'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $input['statuses'] ), array( 'publish', 'private', 'future', 'draft', 'pending' ) ) ) : (array) $settings['source_statuses'];

		return array(
			'source'     => $source,
			'langs'      => $langs,
			'post_types' => $types,
			'taxonomies' => $taxes,
			'menus'      => ! isset( $input['menus'] ) || ! empty( $input['menus'] ),
			'strings'    => ( ! isset( $input['strings'] ) || ! empty( $input['strings'] ) ) && StringWriter::available(),
			'media'      => ( ! isset( $input['media'] ) || ! empty( $input['media'] ) ) && MediaWriter::available(),
			'statuses'   => $statuses ? $statuses : array( 'publish' ),
		);
	}

	/**
	 * Options stored with a job.
	 *
	 * @param array<string,mixed> $input Raw input (may override settings).
	 * @return array<string,mixed>
	 */
	public static function options( array $input ): array {
		$s       = Settings::all();
		$choices = array(
			'post_status' => array( 'draft', 'publish', 'source' ),
			'existing'    => array( 'skip', 'outdated', 'overwrite' ),
			'slug_mode'   => array( 'translate', 'transliterate', 'english', 'keep' ),
		);
		$out     = array(
			'provider'   => (string) $s['provider'],
			'use_memory' => (bool) $s['use_memory'],
		);
		foreach ( $choices as $key => $allowed ) {
			$value       = isset( $input[ $key ] ) ? (string) $input[ $key ] : (string) $s[ $key ];
			$out[ $key ] = in_array( $value, $allowed, true ) ? $value : (string) $s[ $key ];
		}
		return $out;
	}

	/**
	 * Whether a user sees and controls every job, not only their own. Site administrators do.
	 *
	 * @param int $user_id User.
	 */
	public static function sees_all_jobs( int $user_id ): bool {
		return $user_id > 0 && user_can( $user_id, 'manage_options' );
	}

	/**
	 * Whether a user may look at and control a job: the user who started it, or a site administrator.
	 * The job runs as the user who started it, so nobody else may set it going again.
	 *
	 * @param array<string,mixed> $job     Job row.
	 * @param int                 $user_id User.
	 */
	public static function can_access( array $job, int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}
		return (int) ( $job['created_by'] ?? 0 ) === $user_id || self::sees_all_jobs( $user_id );
	}

	/**
	 * Whether a user may edit the object of a job item, with the same checks the runner makes before writing.
	 *
	 * @param int    $user_id User.
	 * @param string $type    post | term | menu | media | strings.
	 * @param int    $id      Object id.
	 * @param string $sub     Post type, taxonomy or string group.
	 */
	public static function user_can_edit_unit( int $user_id, string $type, int $id, string $sub ): bool {
		switch ( $type ) {
			case 'post':
				return user_can( $user_id, 'edit_post', $id );
			case 'term':
				$taxonomy = get_taxonomy( $sub );
				return $taxonomy && user_can( $user_id, $taxonomy->cap->edit_terms );
			case 'menu':
				return user_can( $user_id, 'edit_theme_options' );
			case 'media':
				return user_can( $user_id, 'upload_files' ) && user_can( $user_id, 'edit_post', $id );
			case 'strings':
				return user_can( $user_id, 'manage_options' );
		}
		return false;
	}

	/**
	 * Leaves out what the user may not edit, so a job never holds (or reports) other people's content.
	 *
	 * @param array<int,array<string,mixed>> $units   Units from Inventory::units().
	 * @param int                            $user_id User.
	 * @return array<int,array<string,mixed>>
	 */
	public static function allowed_units( array $units, int $user_id ): array {
		if ( self::sees_all_jobs( $user_id ) ) {
			// Site administrators may edit everything; the runner still checks every item before writing it.
			return $units;
		}
		// One query per 500 posts instead of one per post for the edit_post checks below.
		$post_ids = array_map( 'intval', wp_list_pluck( array_filter( $units, static fn( array $u ): bool => in_array( $u['type'], array( 'post', 'media' ), true ) ), 'id' ) );
		foreach ( array_chunk( $post_ids, 500 ) as $chunk ) {
			_prime_post_caches( $chunk, false, true );
		}
		return array_values(
			array_filter(
				$units,
				static fn( array $u ): bool => self::user_can_edit_unit( $user_id, (string) $u['type'], (int) $u['id'], (string) ( $u['sub'] ?? '' ) )
			)
		);
	}

	/**
	 * Start a site translation job.
	 *
	 * @param array<string,mixed> $input   Input.
	 * @param int                 $user_id User.
	 * @return int|\WP_Error Job id.
	 */
	public static function start( array $input, int $user_id ) {
		if ( ! Wpml::is_active() ) {
			return new \WP_Error( 'lingobridge_no_wpml', __( 'WPML is not active.', 'lingobridge' ) );
		}
		$scope = self::scope( $input );
		if ( empty( $scope['langs'] ) ) {
			return new \WP_Error( 'lingobridge_no_langs', __( 'Choose at least one language.', 'lingobridge' ) );
		}
		$units = Inventory::units( $scope['source'], $scope );
		if ( ! empty( $input['post_ids'] ) ) {
			$wanted = array_map( 'intval', (array) $input['post_ids'] );
			$units  = array_values( array_filter( $units, static fn( $u ) => 'post' === $u['type'] && in_array( (int) $u['id'], $wanted, true ) ) );
		}
		$units = self::allowed_units( $units, $user_id );
		if ( empty( $units ) ) {
			return new \WP_Error( 'lingobridge_nothing', __( 'There is nothing to translate in the chosen content types.', 'lingobridge' ) );
		}
		$job_id = JobRepository::create( $scope['source'], $scope['langs'], array_merge( self::options( $input ), array( 'scope' => $scope ) ), $units, $user_id );
		if ( ! $job_id ) {
			return new \WP_Error( 'lingobridge_db', __( 'The job could not be saved.', 'lingobridge' ) );
		}
		Scheduler::schedule();
		return $job_id;
	}

	/**
	 * Translate one post into one language right away (trial translation).
	 *
	 * @param int                 $post_id Post.
	 * @param string              $lang    Language.
	 * @param array<string,mixed> $input   Options.
	 * @param int                 $user_id User.
	 * @return array<string,mixed>|\WP_Error Item row.
	 */
	public static function trial( int $post_id, string $lang, array $input, int $user_id ) {
		// Always translate from the original, never from another translation.
		$post_id = $post_id ? Wpml::original_post( $post_id ) : 0;
		$post    = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, Wpml::translatable_post_types(), true ) || ! Inventory::is_content( $post_id ) ) {
			return new \WP_Error( 'lingobridge_bad_post', __( 'Choose a page or post that WPML translates.', 'lingobridge' ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new \WP_Error( 'lingobridge_forbidden', __( 'You are not allowed to edit this item.', 'lingobridge' ) );
		}
		$source = Wpml::post_language( $post_id );
		if ( ! in_array( $lang, array_keys( Wpml::languages() ), true ) || $lang === $source ) {
			return new \WP_Error( 'lingobridge_bad_lang', __( 'Choose a target language.', 'lingobridge' ) );
		}
		$units  = array(
			array(
				'type'  => 'post',
				'id'    => $post_id,
				'sub'   => $post->post_type,
				'phase' => JobRepository::PHASE_POSTS,
				'sort'  => 0,
			),
		);
		$job_id = JobRepository::create( $source, array( $lang ), array_merge( self::options( $input ), array( 'trial' => true ) ), $units, $user_id );
		$runner = new Runner();
		$runner->run_job( $job_id, microtime( true ) + 1 );
		$items = JobRepository::items( $job_id );
		$item  = $items[0] ?? array();
		if ( isset( $item['status'] ) && in_array( $item['status'], array( 'pending', 'running' ), true ) ) {
			// Temporary provider trouble; let the background runner finish it.
			Scheduler::schedule( 30 );
		}
		if ( 'done' === ( $item['status'] ?? '' ) && 'draft' === get_post_status( (int) $item['result_id'] ) ) {
			update_post_meta( (int) $item['result_id'], self::TRIAL_META, 1 );
		}
		$item['job_id'] = $job_id;
		return $item;
	}

	/**
	 * Apply a control action.
	 *
	 * @param int    $job_id Job id.
	 * @param string $action pause | resume | cancel | retry | delete | publish.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function control( int $job_id, string $action ) {
		$job = JobRepository::get( $job_id );
		if ( ! $job ) {
			return new \WP_Error( 'lingobridge_no_job', __( 'Job not found.', 'lingobridge' ), array( 'status' => 404 ) );
		}
		switch ( $action ) {
			case 'pause':
				// The item being translated right now is finished; the runner stops before the next one.
				JobRepository::set_status( $job_id, 'paused', '', array( 'running' ) );
				break;
			case 'resume':
				if ( JobRepository::set_status( $job_id, 'running', '', array( 'paused' ) ) ) {
					Scheduler::schedule();
				}
				break;
			case 'cancel':
				JobRepository::set_status( $job_id, 'cancelled', null, array( 'running', 'paused' ) );
				break;
			case 'retry':
				// A stopped job still has items nobody wants any more; retrying would start them all.
				if ( 'cancelled' === $job['status'] ) {
					return new \WP_Error( 'lingobridge_stopped', __( 'This job was stopped. Start a new translation instead; finished items are kept.', 'lingobridge' ) );
				}
				$n = JobRepository::retry_failed( $job_id );
				if ( $n > 0 ) {
					// Only from a finished or paused job: a stop that came in meanwhile wins.
					if ( JobRepository::set_status( $job_id, 'running', '', array( 'done', 'paused' ) ) ) {
						Scheduler::schedule();
					}
				}
				break;
			case 'delete':
				JobRepository::delete( $job_id );
				return array( 'deleted' => true );
			case 'publish':
				return array( 'published' => self::publish( $job_id ) );
			default:
				return new \WP_Error( 'lingobridge_bad_action', __( 'Unknown action.', 'lingobridge' ) );
		}
		return array( 'status' => JobRepository::get( $job_id )['status'] ?? '' );
	}

	/**
	 * Publish draft translations created by a job.
	 *
	 * @param int $job_id Job id.
	 * @return int Number published.
	 */
	public static function publish( int $job_id ): int {
		$count  = 0;
		$offset = 0;
		do {
			$items = JobRepository::items( $job_id, '', 200, $offset );
			foreach ( $items as $item ) {
				$target = (int) $item['result_id'];
				if ( 'post' !== $item['object_type'] || ! $target ) {
					continue;
				}
				// A page tried out in the wizard is skipped by the site job, but its draft belongs to the same translation.
				$is_trial = 'skipped' === $item['status'] && get_post_meta( $target, self::TRIAL_META, true );
				if ( 'done' !== $item['status'] && ! $is_trial ) {
					continue;
				}
				$source = get_post( (int) $item['object_id'] );
				if ( 'draft' === get_post_status( $target ) && current_user_can( 'publish_post', $target ) && $source && in_array( $source->post_status, array( 'publish', 'future' ), true ) ) {
					PostWriter::set_post_status( $target, 'publish' );
					delete_post_meta( $target, self::TRIAL_META );
					++$count;
				}
			}
			$offset += 200;
			$more    = 200 === count( $items );
		} while ( $more );
		return $count;
	}
}
