<?php
/**
 * WP-CLI commands.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Cli;

use Lingobridge\Jobs\JobRepository;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;

defined( 'ABSPATH' ) || exit;

/**
 * Translate a WPML site from the command line.
 */
final class Command {

	/**
	 * Translate the site into one or more languages and wait until it is done.
	 *
	 * ## OPTIONS
	 *
	 * --langs=<codes>
	 * : Comma separated WPML language codes, e.g. en,de.
	 *
	 * [--post-types=<types>]
	 * : Comma separated post types. Default: all types WPML translates.
	 *
	 * [--taxonomies=<taxonomies>]
	 * : Comma separated taxonomies. Default: all taxonomies WPML translates.
	 *
	 * [--[no-]menus]
	 * : Translate menus. On by default; use --no-menus to leave them out.
	 *
	 * [--[no-]strings]
	 * : Translate site texts of WPML String Translation (SEO templates, field labels, widget titles, tagline, forms). On by default.
	 *
	 * [--[no-]media]
	 * : Translate the title, alternative text and caption of the images the pages use (WPML Media Translation). On by default.
	 *
	 * [--status=<status>]
	 * : draft, publish or source. Default from settings.
	 *
	 * [--existing=<mode>]
	 * : skip, outdated or overwrite. Default from settings.
	 *
	 * Add the global --user flag: the translation runs with the permissions of that account.
	 * The command ends with exit code 1 when the job was paused or something failed.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lingobridge translate --langs=en,de --user=admin
	 *
	 * @param array<int,string>    $args  Positional.
	 * @param array<string,string> $assoc Options.
	 */
	public function translate( array $args, array $assoc ): void {
		if ( ! get_current_user_id() ) {
			\WP_CLI::error( 'Run this as an administrator, e.g. add --user=admin.' );
		}
		$input = array(
			'langs'   => array_filter( array_map( 'trim', explode( ',', (string) ( $assoc['langs'] ?? '' ) ) ) ),
			'menus'   => (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'menus', true ),
			'strings' => (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'strings', true ),
			'media'   => (bool) \WP_CLI\Utils\get_flag_value( $assoc, 'media', true ),
		);
		if ( isset( $assoc['post-types'] ) ) {
			$input['post_types'] = array_filter( array_map( 'trim', explode( ',', $assoc['post-types'] ) ) );
		}
		if ( isset( $assoc['taxonomies'] ) ) {
			$input['taxonomies'] = array_filter( array_map( 'trim', explode( ',', $assoc['taxonomies'] ) ) );
		}
		if ( isset( $assoc['status'] ) ) {
			$input['post_status'] = $assoc['status'];
		}
		if ( isset( $assoc['existing'] ) ) {
			$input['existing'] = $assoc['existing'];
		}

		$job_id = JobService::start( $input, get_current_user_id() );
		if ( is_wp_error( $job_id ) ) {
			\WP_CLI::error( $job_id->get_error_message() );
		}
		\WP_CLI::log( sprintf( 'Job %d started.', $job_id ) );
		if ( ! $this->wait( (int) $job_id ) ) {
			\WP_CLI::halt( 1 );
		}
		\WP_CLI::success( 'Done.' );
	}

	/**
	 * Process all running jobs until they are finished.
	 *
	 * @param array<int,string>    $args  Positional.
	 * @param array<string,string> $assoc Options.
	 */
	public function run( array $args, array $assoc ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		$ok = true;
		foreach ( JobRepository::running_ids() as $job_id ) {
			$ok = $this->wait( $job_id ) && $ok;
		}
		if ( ! $ok ) {
			\WP_CLI::halt( 1 );
		}
		\WP_CLI::success( 'No running jobs left.' );
	}

	/**
	 * Show job status.
	 *
	 * ## OPTIONS
	 *
	 * [<id>]
	 * : Job id. Default: list recent jobs.
	 *
	 * @param array<int,string>    $args  Positional.
	 * @param array<string,string> $assoc Options.
	 */
	public function status( array $args, array $assoc ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		$jobs = isset( $args[0] ) ? array_filter( array( JobRepository::get( (int) $args[0] ) ) ) : JobRepository::recent( 10 );
		$rows = array();
		foreach ( $jobs as $job ) {
			$c      = JobRepository::counts( (int) $job['id'] );
			$rows[] = array(
				'id'      => $job['id'],
				'status'  => $job['status'],
				'langs'   => implode( ',', $job['langs'] ),
				'done'    => $c['done'],
				'skipped' => $c['skipped'],
				'error'   => $c['error'],
				'waiting' => $c['pending'] + $c['running'],
				'message' => $job['message'],
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'status', 'langs', 'done', 'skipped', 'error', 'waiting', 'message' ) );
	}

	/**
	 * Run a job to the end, printing progress.
	 *
	 * @param int $job_id Job id.
	 * @return bool Whether everything was translated.
	 */
	private function wait( int $job_id ): bool {
		$runner = new Runner();
		do {
			$runner->run_job( $job_id, microtime( true ) + 30 );
			$job = JobRepository::get( $job_id );
			$c   = JobRepository::counts( $job_id );
			\WP_CLI::log( sprintf( 'Job %d: %d translated, %d skipped, %d failed, %d waiting', $job_id, $c['done'], $c['skipped'], $c['error'], $c['pending'] + $c['running'] ) );
			if ( $job && 'running' === $job['status'] && $c['pending'] + $c['running'] > 0 ) {
				sleep( max( 1, min( 30, $runner->next_delay() ) ) );
			}
		} while ( $job && 'running' === $job['status'] );

		if ( $job && 'paused' === $job['status'] ) {
			\WP_CLI::warning( 'Paused: ' . $job['message'] );
			return false;
		}
		if ( $c['error'] > 0 ) {
			foreach ( JobRepository::items( $job_id, 'error', 10 ) as $item ) {
				\WP_CLI::warning( sprintf( '%s %d → %s: %s', $item['object_type'], $item['object_id'], $item['lang'], $item['message'] ) );
			}
			return false;
		}
		return (bool) $job;
	}
}
