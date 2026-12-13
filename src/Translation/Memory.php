<?php
/**
 * Database-backed translation memory.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Translation;

defined( 'ABSPATH' ) || exit;

/**
 * Translation memory in the {prefix}lingobridge_tm table.
 */
final class Memory implements MemoryStore {

	/**
	 * Only entries saved at or after this time are reused (UTC, MySQL format); empty for all.
	 *
	 * @var string
	 */
	private $since;

	/**
	 * Constructor.
	 *
	 * @param string $since Oldest entry to reuse (UTC, MySQL format), empty for all.
	 */
	public function __construct( string $since = '' ) {
		$this->since = $since;
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lingobridge_tm';
	}

	/**
	 * Key for a masked segment.
	 *
	 * @param string $text      Masked text.
	 * @param string $source    Source code.
	 * @param string $target    Target code.
	 * @param string $format    Segment format.
	 * @param string $formality Formality asked from the service; "default" adds nothing.
	 * @return string
	 */
	public static function key( string $text, string $source, string $target, string $format, string $formality = 'default' ): string {
		$tone = in_array( $formality, array( 'more', 'less' ), true ) ? '|' . $formality : '';
		return hash( 'sha256', strtolower( $source ) . '|' . strtolower( $target ) . $tone . '|' . $format . '|' . $text );
	}

	/**
	 * {@inheritDoc}
	 */
	public function find( array $keys ): array {
		global $wpdb;
		$keys = array_values( array_unique( array_filter( $keys ) ) );
		if ( empty( $keys ) ) {
			return array();
		}
		$found = array();
		foreach ( array_chunk( $keys, 200 ) as $chunk ) {
			$placeholders = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
			$table        = self::table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT hash, target_text FROM {$table} WHERE ( created_at >= %s OR provider = 'manual' ) AND hash IN ({$placeholders})", array_merge( array( '' !== $this->since ? $this->since : '1970-01-01 00:00:00' ), $chunk ) ), ARRAY_A );
			foreach ( (array) $rows as $row ) {
				$found[ $row['hash'] ] = (string) $row['target_text'];
			}
		}
		return $found;
	}

	/**
	 * {@inheritDoc}
	 */
	public function save( string $key, string $source, string $target, string $text, string $result, string $provider ): void {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (hash, source_lang, target_lang, source_text, target_text, provider, created_at) VALUES (%s, %s, %s, %s, %s, %s, %s) ON DUPLICATE KEY UPDATE target_text = IF(provider = 'manual', target_text, VALUES(target_text)), created_at = IF(provider = 'manual', created_at, VALUES(created_at)), provider = IF(provider = 'manual', provider, VALUES(provider))", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$key,
				substr( $source, 0, 20 ),
				substr( $target, 0, 20 ),
				$text,
				$result,
				substr( $provider, 0, 40 ),
				current_time( 'mysql', true )
			)
		);
	}

	/**
	 * Number of stored segments.
	 *
	 * @return int
	 */
	public static function count(): int {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Empty the memory.
	 */
	public static function clear(): void {
		global $wpdb;
		$table = self::table();
		$wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * List memory entries, newest first.
	 *
	 * @param array $args Pagination, search and language filters.
	 * @return array
	 */
	public static function page( array $args ): array {
		global $wpdb;
		$table  = self::table();
		$page   = max( 1, (int) ( $args['page'] ?? 1 ) );
		$per    = max( 1, min( 100, (int) ( $args['per_page'] ?? 20 ) ) );
		$where  = array( '1 = %d' );
		$values = array( 1 );
		$search = (string) ( $args['search'] ?? '' );
		if ( '' !== $search ) {
			$where[]  = '(source_text LIKE %s OR target_text LIKE %s)';
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$values[] = $like;
			$values[] = $like;
		}
		foreach ( array(
			'source' => 'source_lang',
			'target' => 'target_lang',
		) as $key => $column ) {
			if ( ! empty( $args[ $key ] ) ) {
				$where[]  = $column . ' = %s';
				$values[] = (string) $args[ $key ];
			}
		}
		$where = implode( ' AND ', $where );
		// The WHERE clause is built from fixed fragments with placeholders; the values are passed below.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where}", $values ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$items = $wpdb->get_results( $wpdb->prepare( "SELECT id, source_lang, target_lang, source_text, target_text, provider, created_at FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $values, array( $per, ( $page - 1 ) * $per ) ) ), ARRAY_A );
		foreach ( $items as &$item ) {
			$item['id'] = (int) $item['id'];
		}
		unset( $item );
		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * Language pairs and their entry counts.
	 *
	 * @return array
	 */
	public static function pairs(): array {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT source_lang, target_lang, COUNT(*) AS count FROM {$table} WHERE 1 = %d GROUP BY source_lang, target_lang ORDER BY source_lang, target_lang", 1 ), ARRAY_A );
		foreach ( $rows as &$row ) {
			$row['count'] = (int) $row['count'];
		}
		unset( $row );
		return $rows;
	}

	/**
	 * Get one entry.
	 *
	 * @param int $id Entry id.
	 * @return array|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, source_lang, target_lang, source_text, target_text, provider, created_at FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		if ( $row ) {
			$row['id'] = (int) $row['id'];
		}
		return $row;
	}

	/**
	 * Change only the translation and provider.
	 *
	 * @param int    $id   Entry id.
	 * @param string $text Masked translation.
	 * @return bool
	 */
	public static function update_target( int $id, string $text ): bool {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return false !== $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET target_text = %s, provider = %s WHERE id = %d", $text, 'manual', $id ) );
	}

	/**
	 * Delete one entry.
	 *
	 * @param int $id Entry id.
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return 1 === $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", $id ) );
	}
}
