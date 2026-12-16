<?php
/**
 * Storage of jobs and job items.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Jobs;

defined( 'ABSPATH' ) || exit;

/**
 * Jobs and their items in custom tables, with atomic claiming so two runners never
 * translate the same item.
 */
final class JobRepository {

	const PHASE_TERMS   = 1;
	const PHASE_POSTS   = 2;
	const PHASE_MENUS   = 3;
	const PHASE_STRINGS = 4;

	/**
	 * Seconds an item stays reserved for the process working on it.
	 */
	const ITEM_LOCK = 600;

	/**
	 * Jobs table.
	 *
	 * @return string
	 */
	public static function jobs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lingobridge_jobs';
	}

	/**
	 * Items table.
	 *
	 * @return string
	 */
	public static function items_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lingobridge_job_items';
	}

	/**
	 * Current UTC time in MySQL format.
	 *
	 * @param int $offset Seconds to add.
	 * @return string
	 */
	private static function now( int $offset = 0 ): string {
		return gmdate( 'Y-m-d H:i:s', time() + $offset );
	}

	/**
	 * Create a job with its items.
	 *
	 * @param string                                                             $source  Source language.
	 * @param string[]                                                           $langs   Target languages.
	 * @param array<string,mixed>                                                $options Options.
	 * @param array<int,array{type:string,id:int,sub:string,phase:int,sort:int}> $units Units to translate.
	 * @param int                                                                $user_id Creator.
	 * @return int Job id.
	 */
	public static function create( string $source, array $langs, array $options, array $units, int $user_id ): int {
		global $wpdb;
		$now = self::now();
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::jobs_table(),
			array(
				'status'      => 'running',
				'source_lang' => $source,
				'langs'       => implode( ',', $langs ),
				'options'     => wp_json_encode( $options ),
				'created_by'  => $user_id,
				'created_at'  => $now,
				'updated_at'  => $now,
			)
		);
		$job_id = (int) $wpdb->insert_id;
		if ( ! $job_id ) {
			return 0;
		}

		$table = self::items_table();
		$rows  = array();
		foreach ( $langs as $lang ) {
			foreach ( $units as $unit ) {
				$rows[] = $wpdb->prepare( '(%d,%d,%d,%s,%d,%s,%s,%s,%s,%s)', $job_id, $unit['phase'], $unit['sort'], $unit['type'], $unit['id'], $unit['sub'], $lang, 'pending', $now, $now );
			}
		}
		foreach ( array_chunk( $rows, 300 ) as $chunk ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( "INSERT IGNORE INTO {$table} (job_id, phase, sort, object_type, object_id, object_sub, lang, status, available_at, updated_at) VALUES " . implode( ',', $chunk ) );
		}
		return $job_id;
	}

	/**
	 * Load a job.
	 *
	 * @param int $job_id Job id.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $job_id ): ?array {
		global $wpdb;
		$table = self::jobs_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $job_id ), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return null;
		}
		$row['id']         = (int) $row['id'];
		$row['created_by'] = (int) $row['created_by'];
		$row['options']    = json_decode( (string) $row['options'], true );
		$row['options']    = is_array( $row['options'] ) ? $row['options'] : array();
		$row['langs']      = array_values( array_filter( explode( ',', (string) $row['langs'] ) ) );
		return $row;
	}

	/**
	 * Recent jobs.
	 *
	 * @param int $limit   Limit.
	 * @param int $creator Only jobs started by this user; 0 for everybody's.
	 * @return array<int,array<string,mixed>>
	 */
	public static function recent( int $limit = 20, int $creator = 0 ): array {
		global $wpdb;
		$table = self::jobs_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $creator > 0 ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE created_by = %d ORDER BY id DESC LIMIT %d", $creator, $limit ) );
		} else {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} ORDER BY id DESC LIMIT %d", $limit ) );
		}
		// phpcs:enable
		return array_values( array_filter( array_map( static fn( $id ) => self::get( (int) $id ), (array) $ids ) ) );
	}

	/**
	 * Jobs that still have work.
	 *
	 * @return int[]
	 */
	public static function running_ids(): array {
		global $wpdb;
		$table = self::jobs_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( 'intval', (array) $wpdb->get_col( "SELECT id FROM {$table} WHERE status = 'running' ORDER BY id ASC" ) );
	}

	/**
	 * Change job status.
	 *
	 * @param int         $job_id  Job id.
	 * @param string      $status  Status.
	 * @param string|null $message Message (null keeps it).
	 * @param string[]    $from    Only change the job when it is in one of these statuses; empty for any.
	 * @return bool Whether the job was changed.
	 */
	public static function set_status( int $job_id, string $status, ?string $message = null, array $from = array() ): bool {
		global $wpdb;
		$data = array(
			'status'     => $status,
			'updated_at' => self::now(),
		);
		if ( null !== $message ) {
			$data['message'] = $message;
		}
		if ( in_array( $status, array( 'done', 'cancelled' ), true ) ) {
			$data['finished_at'] = self::now();
		}
		// One statement per expected status: somebody may pause or stop the job at the same moment.
		foreach ( $from ? $from : array( '' ) as $expected ) {
			$where = array( 'id' => $job_id );
			if ( '' !== $expected ) {
				$where['status'] = $expected;
			}
			if ( $wpdb->update( self::jobs_table(), $data, $where ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				return true;
			}
		}
		return false;
	}

	/**
	 * Current status of a job, read from the database.
	 *
	 * @param int $job_id Job id.
	 * @return string Empty when the job is gone.
	 */
	public static function status( int $job_id ): string {
		global $wpdb;
		$table = self::jobs_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE id = %d", $job_id ) );
	}

	/**
	 * Seconds until a running job has an item that can be claimed.
	 *
	 * @return int 0 when work is available now or nothing is left.
	 */
	public static function seconds_until_work(): int {
		global $wpdb;
		$table = self::items_table();
		$wait  = null;
		foreach ( self::running_ids() as $job_id ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$next = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT MIN( IF( status = 'running', GREATEST( locked_until, available_at ), available_at ) ) FROM {$table}
					WHERE job_id = %d AND status IN ( 'pending', 'running' )
					AND phase = ( SELECT MIN(phase) FROM {$table} WHERE job_id = %d AND status IN ( 'pending', 'running' ) )",
					$job_id,
					$job_id
				)
			);
			// phpcs:enable
			$seconds = null === $next ? 0 : max( 0, (int) strtotime( $next . ' UTC' ) - time() );
			$wait    = null === $wait ? $seconds : min( $wait, $seconds );
		}
		return (int) $wait;
	}

	/**
	 * Atomically claim up to $limit items of the lowest unfinished phase.
	 *
	 * @param int $job_id Job id.
	 * @param int $limit  Max items.
	 * @return array<int,array<string,mixed>>
	 */
	public static function claim( int $job_id, int $limit ): array {
		global $wpdb;
		$table = self::items_table();
		$now   = self::now();

		// Phases run in order: terms before posts (posts need translated categories), posts before menus, site texts last.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$phase = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MIN(phase) FROM {$table} WHERE job_id = %d AND ( status = 'pending' OR status = 'running' )",
				$job_id
			)
		);
		if ( null === $phase ) {
			return array();
		}
		$token = wp_generate_password( 32, false );
		$wpdb->query(
			$wpdb->prepare(
				// An expired lock means the previous run died on this item (memory, fatal error, time limit).
				// It counts double, so an item that keeps crashing the server is given up after three tries.
				"UPDATE {$table} SET attempts = attempts + IF( status = 'running', 2, 0 ), status = 'running', lock_token = %s, locked_until = %s, updated_at = %s
				WHERE job_id = %d AND phase = %d AND available_at <= %s
				AND ( status = 'pending' OR ( status = 'running' AND locked_until < %s ) )
				ORDER BY sort ASC, id ASC LIMIT %d",
				$token,
				self::now( self::ITEM_LOCK ),
				$now,
				$job_id,
				(int) $phase,
				$now,
				$now,
				$limit
			)
		);
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE lock_token = %s ORDER BY sort ASC, id ASC", $token ), ARRAY_A );
		// phpcs:enable
		return (array) $rows;
	}

	/**
	 * Finish an item.
	 *
	 * @param int    $item_id   Item id.
	 * @param string $status    done | skipped | error.
	 * @param int    $result_id Translated object id.
	 * @param string $message   Message.
	 */
	public static function finish_item( int $item_id, string $status, int $result_id = 0, string $message = '' ): void {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::items_table(),
			array(
				'status'       => $status,
				'result_id'    => $result_id,
				'message'      => mb_substr( $message, 0, 2000 ),
				'lock_token'   => '',
				'locked_until' => '0000-00-00 00:00:00',
				'updated_at'   => self::now(),
			),
			array( 'id' => $item_id )
		);
	}

	/**
	 * Put an item back in the queue after a temporary failure.
	 *
	 * @param int    $item_id Item id.
	 * @param int    $delay   Seconds.
	 * @param string $message Message.
	 * @param bool   $count   Whether this counts as an attempt.
	 */
	public static function retry_later( int $item_id, int $delay, string $message, bool $count = true ): void {
		global $wpdb;
		$table = self::items_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'pending', attempts = attempts + %d, available_at = %s, lock_token = '', locked_until = '0000-00-00 00:00:00', message = %s, updated_at = %s WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$count ? 1 : 0,
				self::now( $delay ),
				mb_substr( $message, 0, 2000 ),
				self::now(),
				$item_id
			)
		);
	}

	/**
	 * Put a claimed item back without counting an attempt (the job was paused or the key is wrong).
	 *
	 * @param int $item_id Item id.
	 */
	public static function release_item( int $item_id ): void {
		self::retry_later( $item_id, 0, '', false );
	}

	/**
	 * Keep an item reserved while a long translation is still running.
	 *
	 * @param int $item_id Item id.
	 */
	public static function extend_lock( int $item_id ): void {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::items_table(),
			array( 'locked_until' => self::now( self::ITEM_LOCK ) ),
			array(
				'id'     => $item_id,
				'status' => 'running',
			)
		);
	}

	/**
	 * Requeue failed items.
	 *
	 * @param int $job_id Job id.
	 * @return int Number of items requeued.
	 */
	public static function retry_failed( int $job_id ): int {
		global $wpdb;
		$table = self::items_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'pending', attempts = 0, available_at = %s, message = '' WHERE job_id = %d AND status = 'error'", self::now(), $job_id ) );
	}

	/**
	 * Counts per status.
	 *
	 * @param int $job_id Job id.
	 * @return array<string,int>
	 */
	public static function counts( int $job_id ): array {
		global $wpdb;
		$table = self::items_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM {$table} WHERE job_id = %d GROUP BY status", $job_id ), ARRAY_A );
		$out  = array(
			'pending' => 0,
			'running' => 0,
			'done'    => 0,
			'skipped' => 0,
			'error'   => 0,
		);
		foreach ( (array) $rows as $row ) {
			$out[ $row['status'] ] = (int) $row['n'];
		}
		$out['total'] = array_sum( $out );
		return $out;
	}

	/**
	 * Items of a job.
	 *
	 * @param int    $job_id Job id.
	 * @param string $status Optional status filter.
	 * @param int    $limit  Limit.
	 * @param int    $offset Offset.
	 * @return array<int,array<string,mixed>>
	 */
	public static function items( int $job_id, string $status = '', int $limit = 100, int $offset = 0 ): array {
		global $wpdb;
		$table = self::items_table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( 'pending' === $status ) {
			// The item being worked on right now is still "waiting" for the reader of the report.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d AND status IN ( 'pending', 'running' ) ORDER BY phase, sort, id LIMIT %d OFFSET %d", $job_id, $limit, $offset ), ARRAY_A );
		} elseif ( '' !== $status ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d AND status = %s ORDER BY phase, sort, id LIMIT %d OFFSET %d", $job_id, $status, $limit, $offset ), ARRAY_A );
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d ORDER BY phase, sort, id LIMIT %d OFFSET %d", $job_id, $limit, $offset ), ARRAY_A );
		}
		// phpcs:enable
		return (array) $rows;
	}

	/**
	 * Delete a job and its items.
	 *
	 * @param int $job_id Job id.
	 */
	public static function delete( int $job_id ): void {
		global $wpdb;
		$wpdb->delete( self::items_table(), array( 'job_id' => $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( self::jobs_table(), array( 'id' => $job_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
