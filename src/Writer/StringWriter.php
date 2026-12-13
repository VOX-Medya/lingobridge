<?php
/**
 * Translates site texts kept by WPML String Translation: SEO title templates, breadcrumb
 * texts, ACF field labels, widget titles and the site tagline.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Content\Adapters\RankMathAdapter;
use Lingobridge\Content\Adapters\YoastAdapter;
use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Translation\Pipeline;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * One job unit is one string group (WPML "domain") in one language. Strings are read from
 * WPML's tables and written only through String Translation's own function, so its caches,
 * status flags and package carriers stay correct.
 */
final class StringWriter {

	/**
	 * Where this plugin remembers what it wrote: "string id:language" => [source hash, written hash].
	 */
	const RECORDS = 'lingobridge_string_records';

	/**
	 * Name written to WPML's translation_service column (varchar 16).
	 */
	const SERVICE = 'lingobridge';

	/**
	 * WPML's ICL_TM_COMPLETE status.
	 */
	const COMPLETE = 10;

	/**
	 * Group name prefixes and names that hold texts visitors read.
	 *
	 * @var string[]
	 */
	private const PREFIXES = array( 'admin_texts_', 'acf-field-group-', 'acf-post-type-labels-', 'acf-taxonomy-labels-', 'elementor-site-settings-', 'wpforms-', 'ninja-forms-' );

	/**
	 * Exact group names that hold texts visitors read.
	 *
	 * @var string[]
	 */
	private const GROUPS = array( 'WP', 'Widgets', 'block-widget', 'WordPress' );

	/**
	 * Placeholders that are kept as they are: Yoast %%vars%%, AIOSEO #tags, %s and {tokens} of
	 * WooCommerce emails and form plugins such as {site_title}, {field:name}, {field_id="1"} or {date format="m/d/Y"}.
	 */
	private const PLACEHOLDERS = array( YoastAdapter::VARS, RankMathAdapter::VARS, '/#[a-z][a-z0-9_]*/', '/%(?:\d+\$)?[sd]/', '/\{[a-z_][a-z0-9_:\-]*(?:[\s=][^{}]*)?\}/i' );

	/**
	 * Groups that are never translated: formats and slugs would break the site.
	 *
	 * @var string[]
	 */
	private const NEVER_GROUPS = array( 'admin_texts_date_format', 'admin_texts_time_format', 'admin_texts_links_updated_date_format' );

	/**
	 * Patterns of string names that are never translated: names, separators, addresses.
	 *
	 * @var string[]
	 */
	private const NEVER_NAMES = array(
		'/^Blog Title$/',
		'/^site_name$/',
		'/\](?:website_name|alternate_website_name|company_name|company_alternate_name|org-legal-name|person_name|breadcrumbs-sep)$/',
		'/(?:image|_url|-url|logo|_id|-id)$/i',
		'/\](?:separator|title_separator)$/',
	);

	/**
	 * Pipeline.
	 *
	 * @var Pipeline
	 */
	private $pipeline;

	/**
	 * Constructor.
	 *
	 * @param Pipeline $pipeline Pipeline.
	 */
	public function __construct( Pipeline $pipeline ) {
		$this->pipeline = $pipeline;
	}

	/**
	 * Whether WPML String Translation is active.
	 *
	 * @return bool
	 */
	public static function available(): bool {
		return defined( 'WPML_ST_VERSION' ) && function_exists( 'icl_add_string_translation' );
	}

	/**
	 * Whether a string group holds texts visitors read.
	 *
	 * @param string $group Group (WPML context).
	 * @return bool
	 */
	public static function is_site_group( string $group ): bool {
		if ( in_array( $group, self::NEVER_GROUPS, true ) ) {
			return false;
		}
		if ( in_array( $group, self::GROUPS, true ) ) {
			return true;
		}
		foreach ( self::PREFIXES as $prefix ) {
			if ( 0 === strpos( $group, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Readable name of a string group for the job report.
	 *
	 * @param string $group Group (WPML context).
	 * @return string
	 */
	public static function group_title( string $group ): string {
		$known = array(
			'admin_texts_wpseo_titles' => __( 'Yoast SEO: title templates and breadcrumbs', 'lingobridge' ),
			'admin_texts_wpseo_social' => __( 'Yoast SEO: social sharing', 'lingobridge' ),
			'WP'                       => __( 'Site title and tagline', 'lingobridge' ),
			'Widgets'                  => __( 'Widget titles', 'lingobridge' ),
			'block-widget'             => __( 'Widget titles', 'lingobridge' ),
			'WordPress'                => __( 'Product attribute and taxonomy names', 'lingobridge' ),
		);
		if ( isset( $known[ $group ] ) ) {
			return $known[ $group ];
		}
		if ( 0 === strpos( $group, 'acf-field-group-' ) ) {
			/* translators: %s: ACF field group key */
			return sprintf( __( 'Field labels: %s', 'lingobridge' ), substr( $group, 16 ) );
		}
		if ( 0 === strpos( $group, 'acf-post-type-labels-' ) || 0 === strpos( $group, 'acf-taxonomy-labels-' ) ) {
			/* translators: %s: content type or taxonomy key */
			return sprintf( __( 'Content type names: %s', 'lingobridge' ), substr( $group, (int) strpos( $group, '-labels-' ) + 8 ) );
		}
		if ( 0 === strpos( $group, 'elementor-site-settings-' ) ) {
			return __( 'Elementor site settings (tagline)', 'lingobridge' );
		}
		if ( preg_match( '/^(wpforms|ninja-forms)-(\d+)$/', $group, $m ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- WPML's own table, read only.
			$title = (string) $wpdb->get_var( $wpdb->prepare( "SELECT title FROM {$wpdb->prefix}icl_string_packages WHERE kind_slug = %s AND name = %s", $m[1], $m[2] ) );
			/* translators: %s: form name */
			return sprintf( __( 'Form: %s', 'lingobridge' ), '' !== $title ? $title : '#' . $m[2] );
		}
		if ( 0 === strpos( $group, 'admin_texts_woocommerce' ) ) {
			/* translators: %s: settings option name */
			return sprintf( __( 'Shop settings: %s', 'lingobridge' ), substr( $group, 24 ) );
		}
		if ( 0 === strpos( $group, 'admin_texts_' ) ) {
			/* translators: %s: settings option name */
			return sprintf( __( 'Plugin settings: %s', 'lingobridge' ), substr( $group, 12 ) );
		}
		return $group;
	}

	/**
	 * Whether a single string may be sent for translation.
	 *
	 * @param string $name  String name.
	 * @param string $value Source text.
	 * @param string $group Group (WPML context), if known.
	 * @return bool
	 */
	public static function is_text( string $name, string $value, string $group = '' ): bool {
		$value = trim( $value );
		// The "WordPress" group also holds address slugs; only the names of taxonomies and product attributes are text.
		if ( 'WordPress' === $group && ! preg_match( '/^taxonomy (?:singular|general) name: /', $name ) ) {
			return false;
		}
		// Plugin settings also hold keywords such as "yes", "left" or "sc-dash": one lower-case word is not sent.
		if ( 0 === strpos( $group, 'admin_texts_' ) && preg_match( '/^[a-z0-9_-]+$/', $value ) ) {
			return false;
		}
		if ( '' === $value || is_numeric( $value ) || is_email( $value ) || preg_match( '#^(?:https?:)?//\S+$#i', $value ) ) {
			return false;
		}
		foreach ( self::NEVER_NAMES as $pattern ) {
			if ( preg_match( $pattern, $name ) ) {
				return false;
			}
		}
		// Only template tags and separators, e.g. "%%title%% %%sep%% %%sitename%%" or "#site_title".
		$rest = preg_replace( self::PLACEHOLDERS, '', wp_strip_all_tags( $value ) );
		return (bool) preg_match( '/\p{L}/u', (string) $rest );
	}

	/**
	 * String groups in the source language, one unit each.
	 *
	 * @param string $source Source language.
	 * @return array<int,array{id:int,group:string,count:int,chars:int}> Id is the group's first string id.
	 */
	public static function groups( string $source ): array {
		global $wpdb;
		if ( ! self::available() ) {
			return array();
		}
		self::register_forms();
		// Only the site groups: a site can hold tens of thousands of theme and plugin strings.
		$where = array();
		$args  = array( $source );
		foreach ( self::PREFIXES as $prefix ) {
			$where[] = 'context LIKE %s';
			$args[]  = $wpdb->esc_like( $prefix ) . '%';
		}
		foreach ( self::GROUPS as $name ) {
			$where[] = 'context = %s';
			$args[]  = $name;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- WPML's own table, read only; no API lists strings by group. The placeholders are built above.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, context, name, value FROM {$wpdb->prefix}icl_strings WHERE language = %s AND type <> 'LINK' AND ( " . implode( ' OR ', $where ) . ' ) ORDER BY id', $args ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$group = (string) $row['context'];
			if ( ! self::is_site_group( $group ) || ! self::is_text( (string) $row['name'], (string) $row['value'], $group ) || self::is_carried( (int) $row['id'], $source ) || ! self::form_exists( $group ) ) {
				continue;
			}
			if ( ! isset( $out[ $group ] ) ) {
				$out[ $group ] = array(
					'id'    => (int) $row['id'],
					'group' => $group,
					'count' => 0,
					'chars' => 0,
				);
			}
			++$out[ $group ]['count'];
			$out[ $group ]['chars'] += mb_strlen( (string) $row['value'] );
		}
		return array_values( $out );
	}

	/**
	 * Translate the strings of one group into one language.
	 *
	 * @param int     $anchor  Id of the group's first string.
	 * @param Context $ctx     Context.
	 * @param Request $request Request.
	 * @return WriteResult
	 * @throws UnitFailed When String Translation is gone or the provider failed.
	 */
	public function translate( int $anchor, Context $ctx, Request $request ): WriteResult {
		global $wpdb;
		if ( ! self::available() ) {
			throw new UnitFailed( __( 'WPML String Translation is not active.', 'lingobridge' ) );
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WPML's own tables, read only; writes go through icl_add_string_translation().
		$group = (string) $wpdb->get_var( $wpdb->prepare( "SELECT context FROM {$wpdb->prefix}icl_strings WHERE id = %d", $anchor ) );
		if ( '' === $group ) {
			throw new UnitFailed( __( 'These site texts no longer exist.', 'lingobridge' ) );
		}
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, name, value FROM {$wpdb->prefix}icl_strings WHERE context = %s AND language = %s AND type <> 'LINK' ORDER BY id", $group, $ctx->source ), ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		$records  = self::records();
		$mode     = (string) $ctx->option( 'existing', 'skip' );
		$segments = array();
		$sources  = array();
		$kept     = 0;
		foreach ( $rows as $row ) {
			$id    = (int) $row['id'];
			$value = (string) $row['value'];
			if ( ! self::is_text( (string) $row['name'], $value, $group ) || self::is_carried( $id, $ctx->source ) ) {
				continue;
			}
			// WPML keeps the translation of a carried string on its carrier: read and remember it there.
			$where    = self::carrier( $id ) ? self::carrier( $id ) : $id;
			$existing = self::existing( $where, $ctx->target );
			if ( ! self::wanted( $value, $existing, $records[ $where . ':' . $ctx->target ] ?? null, $mode ) ) {
				++$kept;
				continue;
			}
			$sources[ 's' . $id ] = array( $id, $value, $where, $existing );
			$segments[]           = new Segment( 's' . $id, $value, HtmlField::guess_format( $value ), self::note( $group, (string) $row['name'] ), 0, self::PLACEHOLDERS );
		}

		if ( ! $segments ) {
			return new WriteResult( WriteResult::SKIPPED, 0, $kept ? __( 'These site texts are already translated.', 'lingobridge' ) : __( 'Nothing to translate in these site texts.', 'lingobridge' ) );
		}

		$result = $this->pipeline->translate( $segments, $request );
		if ( ! $result->ok() ) {
			throw new UnitFailed( $result->error_summary( array( 's' => __( 'Site text', 'lingobridge' ) ) ) );
		}

		$written = 0;
		$mine    = array();
		foreach ( $sources as $key => $source ) {
			$text = (string) ( $result->translations[ $key ] ?? '' );
			// A translation equal to the source (a brand name, "OK") is written too, or it would be sent again on every run.
			if ( '' === trim( $text ) ) {
				continue;
			}
			// Somebody may have edited the translation while the service was working: decide again.
			$now = self::existing( $source[2], $ctx->target );
			if ( ( $now['value'] ?? null ) !== ( $source[3]['value'] ?? null ) && ! self::wanted( $source[1], $now, $records[ $source[2] . ':' . $ctx->target ] ?? null, $mode ) ) {
				++$kept;
				continue;
			}
			// String Translation's own writer: it follows package carriers, sets the status and clears its caches.
			if ( icl_add_string_translation( $source[0], $ctx->target, $text, self::COMPLETE, null, self::SERVICE ) ) {
				// Remember the value as WPML stored it, so a change WPML makes while saving is no hand edit.
				$stored                                  = self::existing( $source[2], $ctx->target );
				$mine[ $source[2] . ':' . $ctx->target ] = array( md5( $source[1] ), md5( (string) ( $stored['value'] ?? $text ) ) );
				++$written;
			}
		}
		if ( $mine ) {
			// Merge with the records as they are now: another run may have added its own meanwhile.
			wp_cache_delete( self::RECORDS, 'options' );
			update_option( self::RECORDS, array_merge( self::records(), $mine ), false );
		}
		if ( $written ) {
			// String Translation serves these texts from translation files it rebuilds at the end of the
			// request; rebuild them now so the site shows the new texts even if this request is cut short.
			do_action( 'wpml_st_translation_files_process_queue' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own action.
		}

		if ( ! $written ) {
			return new WriteResult( WriteResult::SKIPPED, 0, __( 'Nothing to translate in these site texts.', 'lingobridge' ) );
		}
		/* translators: 1: number of texts translated, 2: string group */
		$message = sprintf( _n( '%1$d text translated in “%2$s”.', '%1$d texts translated in “%2$s”.', $written, 'lingobridge' ), $written, $group );
		if ( $kept ) {
			/* translators: %d: number of texts left as they were */
			$message .= ' ' . sprintf( _n( '%d existing translation was kept.', '%d existing translations were kept.', $kept, 'lingobridge' ), $kept );
		}
		return new WriteResult( WriteResult::DONE, 0, $message );
	}

	/**
	 * Whether a string needs a new translation under the job's rule for existing ones.
	 *
	 * @param string                        $value    Source text.
	 * @param array<string,mixed>|null      $existing Translation row, if any.
	 * @param array{0:string,1:string}|null $record   What this plugin wrote, if anything.
	 * @param string                        $mode     skip, outdated or overwrite.
	 * @return bool
	 */
	public static function wanted( string $value, $existing, $record, string $mode ): bool {
		if ( ! $existing || '' === trim( (string) $existing['value'] ) ) {
			return true;
		}
		if ( 'overwrite' === $mode ) {
			return true;
		}
		if ( 'outdated' !== $mode || ! is_array( $record ) ) {
			return false; // Translated by hand, by WPML or by another tool: left alone.
		}
		if ( md5( (string) $existing['value'] ) !== $record[1] ) {
			return false; // Changed by hand after this plugin wrote it.
		}
		return md5( $value ) !== $record[0];
	}

	/**
	 * Whether WPML stores this string's translation on another string that this job translates
	 * in its own group (the site tagline is carried by Elementor's site settings, for example).
	 * When the carrier is not part of the job, the string is translated here and WPML stores it on the carrier.
	 *
	 * @param int    $id     String id.
	 * @param string $source Source language of the job.
	 * @return bool
	 */
	private static function is_carried( int $id, string $source ): bool {
		global $wpdb;
		$carrier = self::carrier( $id );
		if ( ! $carrier ) {
			return false;
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT context, name, value, language FROM {$wpdb->prefix}icl_strings WHERE id = %d", $carrier ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- WPML's own table, read only.
		return is_array( $row ) && $source === $row['language'] && self::is_site_group( (string) $row['context'] ) && self::is_text( (string) $row['name'], (string) $row['value'] );
	}

	/**
	 * Whether the form of a form group still exists. String Translation keeps the texts of a
	 * deleted form until someone removes them; those are not worth translating.
	 *
	 * @param string $group Group.
	 * @return bool
	 */
	private static function form_exists( string $group ): bool {
		global $wpdb;
		static $known = array();
		if ( ! preg_match( '/^(wpforms|ninja-forms)-(\d+)$/', $group, $m ) ) {
			return true;
		}
		if ( ! isset( $known[ $group ] ) ) {
			if ( 'wpforms' === $m[1] ) {
				$known[ $group ] = 'wpforms' === get_post_type( (int) $m[2] );
			} else {
				$table = $wpdb->prefix . 'nf3_forms';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Ninja Forms' own table, read only; the name is built from the prefix.
				$known[ $group ] = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", (int) $m[2] ) );
			}
		}
		return (bool) $known[ $group ];
	}

	/**
	 * Forms saved before their WPML addon was active have no texts in String Translation yet.
	 * Ask the WPForms and Ninja Forms addons to register them; forms already registered are kept.
	 *
	 * @return void
	 */
	public static function register_forms(): void {
		static $done = false;
		global $wpdb;
		if ( $done ) {
			return;
		}
		$done = true;
		if ( has_action( 'wpml_forms_bulk_registration_wpforms' ) ) {
			$ids = get_posts(
				array(
					'post_type'   => 'wpforms',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
				)
			);
			if ( $ids ) {
				do_action( 'wpml_forms_bulk_registration_wpforms', array_map( 'intval', $ids ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The WPML addon's own action.
			}
		}
		if ( has_action( 'wpml_forms_bulk_registration_ninja-forms' ) ) {
			$table = $wpdb->prefix . 'nf3_forms';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Ninja Forms' own table, read only; the name is built from the prefix.
			$ids = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ? (array) $wpdb->get_col( "SELECT id FROM {$table}" ) : array();
			if ( $ids ) {
				do_action( 'wpml_forms_bulk_registration_ninja-forms', array_map( 'intval', $ids ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.ValidHookName.UseUnderscores -- The WPML addon's own action.
			}
		}
	}

	/**
	 * Id of the string WPML stores this string's translations on, 0 when it is the string itself.
	 *
	 * @param int $id String id.
	 * @return int
	 */
	private static function carrier( int $id ): int {
		if ( ! class_exists( '\WPML_ST_Package_String_Carriers' ) || ! is_callable( array( '\WPML_ST_Package_String_Carriers', 'get' ) ) ) {
			return 0;
		}
		$carrier = \WPML_ST_Package_String_Carriers::get()->forStringId( $id );
		return is_array( $carrier ) && (int) $carrier['carrier'] !== $id ? (int) $carrier['carrier'] : 0;
	}

	/**
	 * Stored translation of a string, if any.
	 *
	 * @param int    $id   String id.
	 * @param string $lang Language.
	 * @return array<string,mixed>|null
	 */
	private static function existing( int $id, string $lang ) {
		global $wpdb;
		// WPML's own table, read only; String Translation has no reader that returns hand edits and status.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT value, status FROM {$wpdb->prefix}icl_string_translations WHERE string_id = %d AND language = %s", $id, $lang ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Note for the translator.
	 *
	 * @param string $group Group.
	 * @param string $name  String name.
	 * @return string
	 */
	private static function note( string $group, string $name ): string {
		if ( 0 === strpos( $group, 'admin_texts_wpseo' ) ) {
			return 'SEO title or breadcrumb text of the whole site; keep %%placeholders%%';
		}
		if ( 0 === strpos( $group, 'admin_texts_aioseo' ) ) {
			return 'SEO title template of the whole site; keep #placeholders';
		}
		if ( 0 === strpos( $group, 'acf-' ) ) {
			return 'label of a form field or option, short';
		}
		if ( 0 === strpos( $group, 'wpforms-' ) || 0 === strpos( $group, 'ninja-forms-' ) ) {
			return 'label, button or message of a form; keep {placeholders}';
		}
		if ( 0 === strpos( $group, 'admin_texts_woocommerce' ) ) {
			return 'text of an online shop (emails, checkout); keep {placeholders} and [tags]';
		}
		if ( 'WordPress' === $group ) {
			return 'name of a product attribute or category type, short';
		}
		if ( 'site_description' === $name || 'Tagline' === $name ) {
			return 'site tagline, short';
		}
		return 'short interface text of the website';
	}

	/**
	 * Stored records.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function records(): array {
		$records = get_option( self::RECORDS, array() );
		return is_array( $records ) ? $records : array();
	}
}
