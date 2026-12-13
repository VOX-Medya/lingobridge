<?php
/**
 * Keeps jobs running in the background.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Jobs;

defined( 'ABSPATH' ) || exit;

/**
 * Uses Action Scheduler when another plugin (WooCommerce, many others) ships it, otherwise WP-Cron.
 * The progress screen also nudges the runner, so jobs advance even where WP-Cron is disabled.
 */
final class Scheduler {

	const HOOK  = 'lingobridge_run_jobs';
	const GROUP = 'lingobridge';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( self::HOOK, array( self::class, 'run' ) );
	}

	/**
	 * Ask for a run soon.
	 *
	 * @param int $delay Seconds.
	 */
	public static function schedule( int $delay = 0 ): void {
		if ( function_exists( 'as_schedule_single_action' ) && function_exists( 'as_get_scheduled_actions' ) && did_action( 'action_scheduler_init' ) ) {
			if ( ! self::has_pending_action() ) {
				as_schedule_single_action( time() + $delay, self::HOOK, array(), self::GROUP );
			}
			return;
		}
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + $delay, self::HOOK );
		}
		if ( $delay <= 1 && function_exists( 'spawn_cron' ) && ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) ) {
			spawn_cron();
		}
	}

	/**
	 * Whether a run is already waiting in Action Scheduler.
	 *
	 * The action that is being executed right now must not count: as_has_scheduled_action()
	 * reports it too, and then the follow-up run would never be scheduled.
	 *
	 * @return bool
	 */
	private static function has_pending_action(): bool {
		$ids = as_get_scheduled_actions(
			array(
				'hook'     => self::HOOK,
				'group'    => self::GROUP,
				'status'   => 'pending',
				'per_page' => 1,
			),
			'ids'
		);
		return ! empty( $ids );
	}

	/**
	 * Background entry point.
	 */
	public static function run(): void {
		$runner = new Runner();
		$more   = $runner->run_all( 25 );
		if ( $more ) {
			self::schedule( max( 1, $runner->next_delay() ) );
		}
	}

	/**
	 * Which background mechanism is used.
	 *
	 * @return string action-scheduler | wp-cron | none
	 */
	public static function mechanism(): string {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			return 'action-scheduler';
		}
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return 'none';
		}
		return 'wp-cron';
	}
}
