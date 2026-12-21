<?php
/**
 * Works through job items.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Jobs;

use Lingobridge\Content\Context;
use Lingobridge\Content\Links;
use Lingobridge\Installer;
use Lingobridge\Logger;
use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\Registry;
use Lingobridge\Providers\Request;
use Lingobridge\Settings;
use Lingobridge\Translation\Memory;
use Lingobridge\Translation\NullMemory;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Writer\MenuWriter;
use Lingobridge\Writer\PostWriter;
use Lingobridge\Writer\MediaWriter;
use Lingobridge\Writer\StringWriter;
use Lingobridge\Writer\TermWriter;
use Lingobridge\Writer\UnitFailed;
use Lingobridge\Writer\WriteResult;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

/**
 * Processes items within a time budget. Safe to call from cron, Action Scheduler,
 * WP-CLI or the progress screen at the same time: items are claimed atomically.
 */
final class Runner {

	const LOCK_OPTION  = 'lingobridge_runner_lock';
	const LOCK_TTL     = 180;
	const MAX_ATTEMPTS = 5;

	/**
	 * Value this process wrote into the runner lock, empty when it does not hold it.
	 *
	 * @var string
	 */
	private $lock_value = '';

	/**
	 * Whether another process was already running.
	 *
	 * @var bool
	 */
	private $busy = false;

	/**
	 * Seconds to wait before the next background run.
	 *
	 * @return int
	 */
	public function next_delay(): int {
		$delay = JobRepository::seconds_until_work();
		// Another process is working: look again later instead of queueing run after run.
		return $this->busy ? max( 30, $delay ) : $delay;
	}

	/**
	 * Advance one job for up to $budget seconds, under the same lock as run_all(). Used by the progress
	 * screen, so a request for one job never moves other users' jobs.
	 *
	 * @param int $job_id Job id.
	 * @param int $budget Seconds.
	 * @return bool Whether the job still has work.
	 */
	public function run_one( int $job_id, int $budget ): bool {
		if ( ! Wpml::is_active() ) {
			return false;
		}
		$this->busy = ! $this->lock( $budget + self::LOCK_TTL );
		if ( $this->busy ) {
			return 'running' === JobRepository::status( $job_id );
		}
		try {
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( $budget + 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			$this->run_job( $job_id, microtime( true ) + $budget );
		} finally {
			$this->unlock();
		}
		return 'running' === JobRepository::status( $job_id );
	}

	/**
	 * Run all running jobs for up to $budget seconds.
	 *
	 * @param int $budget Seconds.
	 * @return bool Whether work remains.
	 */
	public function run_all( int $budget ): bool {
		if ( ! Wpml::is_active() ) {
			return false;
		}
		$this->busy = ! $this->lock( $budget + self::LOCK_TTL );
		if ( $this->busy ) {
			return ! empty( JobRepository::running_ids() );
		}
		try {
			$deadline = microtime( true ) + $budget;
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( $budget + 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			foreach ( JobRepository::running_ids() as $job_id ) {
				if ( microtime( true ) >= $deadline ) {
					break;
				}
				$this->run_job( $job_id, $deadline );
			}
		} finally {
			$this->unlock();
		}
		return ! empty( JobRepository::running_ids() );
	}

	/**
	 * Run one job until the deadline.
	 *
	 * @param int   $job_id   Job id.
	 * @param float $deadline Unix time with microseconds.
	 */
	public function run_job( int $job_id, float $deadline ): void {
		$job = JobRepository::get( $job_id );
		if ( ! $job || 'running' !== $job['status'] ) {
			return;
		}

		$previous_user = get_current_user_id();
		$user          = get_userdata( $job['created_by'] );
		if ( ! $user || ! ( user_can( $user, Installer::CAPABILITY ) || user_can( $user, 'manage_options' ) ) ) {
			JobRepository::set_status( $job_id, 'paused', __( 'The user who started this translation can no longer translate. Start it again from your account.', 'lingobridge' ) );
			return;
		}
		// Work as the user who started the job, so content filtering and permissions match their own saves.
		wp_set_current_user( $user->ID );

		try {
			$provider = Registry::make( (string) ( $job['options']['provider'] ?? Settings::get( 'provider' ) ) );
		} catch ( ProviderError $e ) {
			JobRepository::set_status( $job_id, 'paused', $e->getMessage() );
			wp_set_current_user( $previous_user );
			return;
		}
		$memory = new NullMemory();
		if ( ! empty( $job['options']['use_memory'] ) ) {
			// "Translate everything again" must not hand back the old wording: only texts translated by this job are reused.
			$memory = new Memory( 'overwrite' === ( $job['options']['existing'] ?? '' ) ? (string) $job['created_at'] : '' );
		}
		$pipeline = new Pipeline( $provider, $memory, Settings::protected_terms() );
		$writers  = array(
			'post'    => new PostWriter( $pipeline ),
			'term'    => new TermWriter( $pipeline ),
			'menu'    => new MenuWriter( $pipeline ),
			'strings' => new StringWriter( $pipeline ),
			'media'   => new MediaWriter( $pipeline ),
		);

		try {
			while ( microtime( true ) < $deadline ) {
				// Somebody may have paused or stopped the job while the last item was translated.
				if ( 'running' !== JobRepository::status( $job_id ) ) {
					return;
				}
				$items = JobRepository::claim( $job_id, 1 );
				if ( empty( $items ) ) {
					if ( JobRepository::counts( $job_id )['pending'] > 0 || Links::finish( $job_id, (string) $job['source_lang'], $deadline ) ) {
						break;
					}
					return; // Out of time: the next run goes on.
				}
				$item                  = $items[0];
				$pipeline->on_progress = function () use ( $item ): void {
					JobRepository::extend_lock( (int) $item['id'] );
					$this->extend_lock();
				};
				if ( ! $this->process( $job, $item, $writers ) ) {
					return; // Job stopped.
				}
			}
			// Time may have run out right after the last item: its links are repaired before the job is done.
			if ( 0 === JobRepository::counts( $job_id )['pending'] && ! Links::finish( $job_id, (string) $job['source_lang'], $deadline ) ) {
				return;
			}
			$this->maybe_finish( $job );
		} finally {
			wp_set_current_user( $previous_user );
		}
	}

	/**
	 * Process one item.
	 *
	 * @param array<string,mixed>  $job     Job.
	 * @param array<string,mixed>  $item    Item row.
	 * @param array<string,object> $writers Writers.
	 * @return bool False when the job had to stop.
	 */
	private function process( array $job, array $item, array $writers ): bool {
		$item_id = (int) $item['id'];
		$lang    = (string) $item['lang'];
		$type    = (string) $item['object_type'];
		$id      = (int) $item['object_id'];

		if ( (int) $item['attempts'] >= self::MAX_ATTEMPTS ) {
			JobRepository::finish_item( $item_id, 'error', 0, __( 'This item stopped the server several times (memory or time limit), so it was skipped. The PHP error log has the details.', 'lingobridge' ) );
			return true;
		}

		$source  = (string) $job['source_lang'];
		$request = new Request( $source, $lang, Wpml::language_name( $source ), Wpml::language_name( $lang ), (string) Settings::get( 'site_context' ), (string) Settings::get( 'formality' ) );
		$ctx     = new Context( $source, $lang, $job['options'] );

		try {
			if ( 'post' === $type ) {
				if ( ! current_user_can( 'edit_post', $id ) ) {
					JobRepository::finish_item( $item_id, 'error', 0, __( 'You are not allowed to edit this item.', 'lingobridge' ) );
					return true;
				}
				$result = $writers['post']->translate( $id, $ctx, $request );
			} elseif ( 'term' === $type ) {
				if ( ! TermWriter::can_edit( (string) $item['object_sub'] ) ) {
					JobRepository::finish_item( $item_id, 'error', 0, __( 'You are not allowed to edit this item.', 'lingobridge' ) );
					return true;
				}
				$result = $writers['term']->translate( $id, (string) $item['object_sub'], $ctx, $request );
			} elseif ( 'menu' === $type ) {
				if ( ! current_user_can( 'edit_theme_options' ) ) {
					JobRepository::finish_item( $item_id, 'error', 0, __( 'You are not allowed to edit this item.', 'lingobridge' ) );
					return true;
				}
				$result = $writers['menu']->translate( $id, $ctx, $request );
			} elseif ( 'media' === $type ) {
				if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) ) {
					JobRepository::finish_item( $item_id, 'error', 0, __( 'You are not allowed to edit this item.', 'lingobridge' ) );
					return true;
				}
				$result = $writers['media']->translate( $id, $ctx, $request );
			} elseif ( 'strings' === $type ) {
				if ( ! current_user_can( 'manage_options' ) ) {
					JobRepository::finish_item( $item_id, 'error', 0, __( 'You are not allowed to edit this item.', 'lingobridge' ) );
					return true;
				}
				$result = $writers['strings']->translate( $id, $ctx, $request );
			} else {
				JobRepository::finish_item( $item_id, 'error', 0, 'Unknown item type.' );
				return true;
			}
			JobRepository::finish_item( $item_id, WriteResult::DONE === $result->status ? 'done' : 'skipped', $result->target_id, $result->message );
		} catch ( UnitFailed $e ) {
			JobRepository::finish_item( $item_id, 'error', 0, $e->getMessage() );
			Logger::log( sprintf( 'Item %d (%s %d → %s) failed: %s', $item_id, $type, $id, $lang, $e->getMessage() ) );
		} catch ( ProviderError $e ) {
			if ( $e->is_fatal() ) {
				JobRepository::release_item( $item_id );
				JobRepository::set_status( (int) $job['id'], 'paused', $e->getMessage(), array( 'running' ) );
				return false;
			}
			$attempts = (int) $item['attempts'] + 1;
			if ( $e->is_retryable() && $attempts < self::MAX_ATTEMPTS ) {
				$delay = max( $e->retry_after, (int) min( 600, 30 * pow( 2, $attempts - 1 ) ) );
				JobRepository::retry_later( $item_id, $delay, $e->getMessage() );
				return true;
			}
			JobRepository::finish_item( $item_id, 'error', 0, $e->getMessage() );
		} catch ( \Throwable $e ) {
			JobRepository::finish_item( $item_id, 'error', 0, $e->getMessage() );
			Logger::log( sprintf( 'Item %d crashed: %s in %s:%d', $item_id, $e->getMessage(), $e->getFile(), $e->getLine() ) );
		}
		return true;
	}

	/**
	 * Mark a job done when nothing is left.
	 *
	 * @param array<string,mixed> $job Job.
	 */
	private function maybe_finish( array $job ): void {
		$job_id = (int) $job['id'];
		$counts = JobRepository::counts( $job_id );
		if ( $counts['pending'] > 0 || $counts['running'] > 0 ) {
			return;
		}
		if ( ! JobRepository::set_status( $job_id, 'done', null, array( 'running' ) ) ) {
			return; // Paused, stopped or finished by another process in the meantime.
		}
		if ( $counts['done'] > 0 && empty( $job['options']['trial'] ) ) {
			update_option( 'lingobridge_completed_jobs', (int) get_option( 'lingobridge_completed_jobs', 0 ) + 1 );
		}
		// Elementor regenerates CSS files for the new pages.
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		/**
		 * Fires when a translation job has finished.
		 *
		 * @param int               $job_id Job id.
		 * @param array<string,int> $counts Item counts.
		 */
		do_action( 'lingobridge_job_finished', $job_id, $counts );
	}

	/**
	 * Take the runner lock. The value is "expiry|token", so a process can only extend or release its own lock.
	 *
	 * @param int $ttl Seconds.
	 * @return bool
	 */
	private function lock( int $ttl ): bool {
		global $wpdb;
		$value = ( time() + $ttl ) . '|' . wp_generate_password( 12, false );
		// add_option() overwrites an existing row when two processes race, so the row is inserted directly.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$taken = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK_OPTION, $value ) );
		if ( ! $taken ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$current = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK_OPTION ) );
			// Stale lock from a crashed run: take it over only if nobody else did in the meantime.
			$taken = '' !== $current && (int) $current < time() && $this->replace_lock( $current, $value );
		}
		if ( $taken ) {
			$this->lock_value = $value;
		}
		return (bool) $taken;
	}

	/**
	 * Swap the lock value when it still is what we expect.
	 *
	 * @param string $from Expected value.
	 * @param string $to   New value.
	 * @return bool
	 */
	private function replace_lock( string $from, string $to ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->update(
			$wpdb->options,
			array( 'option_value' => $to ),
			array(
				'option_name'  => self::LOCK_OPTION,
				'option_value' => $from,
			)
		);
	}

	/**
	 * Keep the runner lock while a long item is still being translated.
	 */
	private function extend_lock(): void {
		if ( '' === $this->lock_value ) {
			return;
		}
		$token = substr( $this->lock_value, (int) strpos( $this->lock_value, '|' ) );
		$value = ( time() + self::LOCK_TTL ) . $token;
		if ( $value !== $this->lock_value && $this->replace_lock( $this->lock_value, $value ) ) {
			$this->lock_value = $value;
		}
	}

	/**
	 * Release the runner lock if it is still ours.
	 */
	private function unlock(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete(
			$wpdb->options,
			array(
				'option_name'  => self::LOCK_OPTION,
				'option_value' => $this->lock_value,
			)
		);
		$this->lock_value = '';
	}
}
