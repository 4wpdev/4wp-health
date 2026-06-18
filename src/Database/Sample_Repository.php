<?php
/**
 * Persist and query normalized health metric samples.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Database;

use ForWP\Health\Sync\Metric_Registry;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD for wp_forwp_health_samples.
 */
final class Sample_Repository {

	/**
	 * Upsert one daily sample (one row per user / metric / day).
	 *
	 * @param int    $user_id          WordPress user ID (author).
	 * @param string $provider         Provider slug.
	 * @param string $metric_key       Normalized metric key.
	 * @param string $bucket_date      Calendar date Y-m-d (UTC).
	 * @param string $bucket_start     Day start datetime UTC.
	 * @param string $bucket_end       Bucket end datetime UTC.
	 * @param string $recorded_at      Primary timestamp for charts (UTC).
	 * @param float  $value            Numeric value.
	 * @param string $unit             Unit label.
	 * @param string $source_data_type Google data type name.
	 */
	public function upsert(
		int $user_id,
		string $provider,
		string $metric_key,
		string $bucket_date,
		string $bucket_start,
		string $bucket_end,
		string $recorded_at,
		float $value,
		string $unit,
		string $source_data_type
	): void {
		global $wpdb;

		$table = Schema::table_name();
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table}
				(user_id, provider, metric_key, bucket_date, bucket_start, bucket_end, recorded_at, value, unit, source_data_type, synced_at)
				VALUES (%d, %s, %s, %s, %s, %s, %s, %f, %s, %s, %s)
				ON DUPLICATE KEY UPDATE
					bucket_start = VALUES(bucket_start),
					bucket_end = VALUES(bucket_end),
					recorded_at = VALUES(recorded_at),
					value = VALUES(value),
					unit = VALUES(unit),
					source_data_type = VALUES(source_data_type),
					synced_at = VALUES(synced_at)",
				$user_id,
				$provider,
				$metric_key,
				$bucket_date,
				$bucket_start,
				$bucket_end,
				$recorded_at,
				$value,
				$unit,
				$source_data_type,
				$now
			)
		);
	}

	/**
	 * Query samples for a user in a date range.
	 *
	 * @param int         $user_id  WordPress user ID.
	 * @param string|null $provider Provider slug filter.
	 * @param string      $from     Date Y-m-d (inclusive).
	 * @param string      $to       Date Y-m-d (inclusive).
	 * @return array<int, array<string, mixed>>
	 */
	public function query( int $user_id, ?string $provider, string $from, string $to ): array {
		global $wpdb;

		$table = Schema::table_name();

		if ( is_string( $provider ) && '' !== $provider ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT metric_key, bucket_date, bucket_start, bucket_end, recorded_at, value, unit, provider, synced_at
					FROM {$table}
					WHERE user_id = %d AND provider = %s
					AND bucket_date >= %s AND bucket_date <= %s
					ORDER BY recorded_at DESC, metric_key ASC",
					$user_id,
					$provider,
					$from,
					$to
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT metric_key, bucket_date, bucket_start, bucket_end, recorded_at, value, unit, provider, synced_at
					FROM {$table}
					WHERE user_id = %d
					AND bucket_date >= %s AND bucket_date <= %s
					ORDER BY recorded_at DESC, metric_key ASC",
					$user_id,
					$from,
					$to
				),
				ARRAY_A
			);
		}

		return $this->map_rows( $rows );
	}

	/**
	 * Admin list table query with author filter.
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array{items: array<int, array<string, mixed>>, total: int}
	 */
	public function query_admin_list( array $args ): array {
		global $wpdb;

		$table    = Schema::table_name();
		$per_page = max( 1, min( 100, (int) ( $args['per_page'] ?? 20 ) ) );
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$offset   = ( $page - 1 ) * $per_page;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['user_id'] ) ) {
			$where[]  = 'user_id = %d';
			$params[] = (int) $args['user_id'];
		}

		if ( ! empty( $args['metric_key'] ) ) {
			$where[]  = 'metric_key = %s';
			$params[] = (string) $args['metric_key'];
		}

		if ( ! empty( $args['metric_group'] ) ) {
			$keys = Metric_Registry::keys_for_group( (string) $args['metric_group'] );
			if ( empty( $keys ) ) {
				return array(
					'items' => array(),
					'total' => 0,
				);
			}
			$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$where[]      = "metric_key IN ({$placeholders})";
			foreach ( $keys as $key ) {
				$params[] = $key;
			}
		}

		$where_sql = implode( ' AND ', $where );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = (int) $wpdb->get_var(
			empty( $params )
				? "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}"
				: $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}", ...$params )
		);

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, metric_key, bucket_date, recorded_at, value, unit, provider, synced_at
				FROM {$table}
				WHERE {$where_sql}
				ORDER BY recorded_at DESC, id DESC
				LIMIT %d OFFSET %d",
				...$list_params
			),
			ARRAY_A
		);

		$items = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$metric_key = (string) $row['metric_key'];
				$items[]    = array(
					'id'           => (int) $row['id'],
					'user_id'      => (int) $row['user_id'],
					'metric_key'   => $metric_key,
					'metric_group' => Metric_Registry::get_group( $metric_key ),
					'bucket_date'  => (string) $row['bucket_date'],
					'recorded_at'  => (string) $row['recorded_at'],
					'value'        => (float) $row['value'],
					'unit'         => (string) $row['unit'],
					'provider'     => (string) $row['provider'],
					'synced_at'    => (string) $row['synced_at'],
				);
			}
		}

		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * Summary stats for admin dashboard.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array{count: int, last_synced_at: string, metrics: string[]}
	 */
	public function get_summary( int $user_id ): array {
		global $wpdb;

		$table = Schema::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE user_id = %d",
				$user_id
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$last_synced = (string) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(synced_at) FROM {$table} WHERE user_id = %d",
				$user_id
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$metrics = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT metric_key FROM {$table} WHERE user_id = %d ORDER BY metric_key ASC",
				$user_id
			)
		);

		return array(
			'count'          => $count,
			'last_synced_at' => $last_synced,
			'metrics'        => is_array( $metrics ) ? array_map( 'strval', $metrics ) : array(),
		);
	}

	/**
	 * WordPress users that have at least one synced sample.
	 *
	 * @return array<int, array{id: int, display_name: string, email: string}>
	 */
	public function get_users_with_samples(): array {
		global $wpdb;

		$table = Schema::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$user_ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$table} ORDER BY user_id ASC" );

		if ( ! is_array( $user_ids ) || empty( $user_ids ) ) {
			return array();
		}

		$customers = array();
		foreach ( $user_ids as $user_id ) {
			$user_id = (int) $user_id;
			$user    = get_userdata( $user_id );
			if ( ! $user instanceof \WP_User ) {
				continue;
			}

			$customers[] = array(
				'id'           => $user_id,
				'display_name' => $user->display_name,
				'email'        => $user->user_email,
			);
		}

		return $customers;
	}

	/**
	 * @param array<int, array<string, mixed>>|null $rows DB rows.
	 * @return array<int, array<string, mixed>>
	 */
	private function map_rows( ?array $rows ): array {
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map(
			function ( array $row ): array {
				$metric_key = (string) $row['metric_key'];

				return array(
					'metric_key'   => $metric_key,
					'metric_group' => Metric_Registry::get_group( $metric_key ),
					'metric_label' => Metric_Registry::get_label( $metric_key ),
					'group_label'  => Metric_Registry::get_group_label( Metric_Registry::get_group( $metric_key ) ),
					'bucket_date'  => (string) ( $row['bucket_date'] ?? substr( (string) $row['bucket_start'], 0, 10 ) ),
					'bucket_start' => (string) $row['bucket_start'],
					'bucket_end'   => (string) $row['bucket_end'],
					'recorded_at'  => (string) ( $row['recorded_at'] ?? $row['bucket_end'] ),
					'value'        => (float) $row['value'],
					'unit'         => (string) $row['unit'],
					'provider'     => (string) $row['provider'],
					'synced_at'    => (string) $row['synced_at'],
				);
			},
			$rows
		);
	}
}
