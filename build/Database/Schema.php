<?php
/**
 * Database schema for health metric samples.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades custom tables.
 */
final class Schema {

	public const TABLE      = 'forwp_health_samples';
	public const DB_VERSION = '2';
	public const OPTION_KEY = 'forwp_health_db_version';

	/**
	 * Plugin activation.
	 */
	public static function activate(): void {
		self::create_table();
		self::dedupe_legacy_rows();
		update_option( self::OPTION_KEY, self::DB_VERSION, false );
	}

	/**
	 * Run dbDelta when the plugin loads if needed.
	 */
	public static function maybe_upgrade(): void {
		$current = (string) get_option( self::OPTION_KEY, '' );
		if ( self::DB_VERSION === $current ) {
			return;
		}

		self::create_table();

		if ( '2' === self::DB_VERSION && '1' === $current ) {
			self::migrate_v1_to_v2();
			self::dedupe_legacy_rows();
		}

		update_option( self::OPTION_KEY, self::DB_VERSION, false );
	}

	/**
	 * Backfill bucket_date / recorded_at for v1 rows.
	 */
	private static function migrate_v1_to_v2(): void {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$has_bucket_date = $wpdb->get_var( "SHOW COLUMNS FROM {$table} LIKE 'bucket_date'" );
		if ( $has_bucket_date ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				"UPDATE {$table}
				SET bucket_date = DATE( bucket_start ),
					recorded_at = bucket_end
				WHERE bucket_date = '0000-00-00' OR bucket_date IS NULL OR recorded_at = '0000-00-00 00:00:00'"
			);
		}
	}

	/**
	 * Create or update the samples table.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			provider varchar(32) NOT NULL DEFAULT 'google_health',
			metric_key varchar(64) NOT NULL,
			bucket_date date NOT NULL,
			bucket_start datetime NOT NULL,
			bucket_end datetime NOT NULL,
			recorded_at datetime NOT NULL,
			value decimal(20,4) NOT NULL,
			unit varchar(16) NOT NULL DEFAULT '',
			source_data_type varchar(128) NOT NULL DEFAULT '',
			synced_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_metric_day (user_id, provider, metric_key, bucket_date),
			KEY user_id (user_id),
			KEY recorded_at (recorded_at),
			KEY bucket_date (bucket_date)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Keep one row per user / metric / calendar day (highest id wins).
	 */
	public static function dedupe_legacy_rows(): void {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			"DELETE s1 FROM {$table} s1
			INNER JOIN {$table} s2
				ON s1.user_id = s2.user_id
				AND s1.provider = s2.provider
				AND s1.metric_key = s2.metric_key
				AND DATE( s1.bucket_start ) = DATE( s2.bucket_start )
				AND s1.id < s2.id"
		);
	}

	/**
	 * Full table name with prefix.
	 */
	public static function table_name(): string {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}
}
