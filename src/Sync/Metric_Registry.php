<?php
/**
 * Canonical registry of health metrics and groups (plugin taxonomy).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

defined( 'ABSPATH' ) || exit;

/**
 * Stable metric catalog — not WordPress terms; used by sync, REST, and admin UI.
 */
final class Metric_Registry {

	public const GROUP_ACTIVITY = 'activity';
	public const GROUP_BODY     = 'body';
	public const GROUP_VITALS   = 'vitals';
	public const GROUP_RECOVERY = 'recovery';

	/**
	 * Metric groups for filters and charts.
	 *
	 * @return array<string, string>
	 */
	public static function groups(): array {
		return array(
			self::GROUP_ACTIVITY => __( 'Activity', '4wp-health' ),
			self::GROUP_BODY     => __( 'Body', '4wp-health' ),
			self::GROUP_VITALS   => __( 'Vitals', '4wp-health' ),
			self::GROUP_RECOVERY => __( 'Recovery', '4wp-health' ),
		);
	}

	/**
	 * All registered metrics keyed by metric_key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		$metrics = array(
			'steps'          => array(
				'metric_key'                   => 'steps',
				'group'                        => self::GROUP_ACTIVITY,
				'label'                        => __( 'Steps', '4wp-health' ),
				'unit'                         => 'count',
				'chart'                        => 'bar',
				'data_type'                    => 'com.google.step_count.delta',
				'aggregate_source_id'          => 'derived:com.google.step_count.delta:com.google.android.gms:estimated_steps',
				'fallback_aggregate_source_id' => 'derived:com.google.step_count.delta:com.google.android.gms:merge_step_deltas',
				'strategy'                     => 'sum_int',
				'daily_roll_up'                => 'max',
				'scope'                        => 'fitness.activity.read',
				'sync'                         => true,
			),
			'distance_m'     => array(
				'metric_key'          => 'distance_m',
				'group'               => self::GROUP_ACTIVITY,
				'label'               => __( 'Distance', '4wp-health' ),
				'unit'                => 'm',
				'chart'               => 'bar',
				'data_type'           => 'com.google.distance.delta',
				'aggregate_source_id' => 'derived:com.google.distance.delta:com.google.android.gms:merge_distance_delta',
				'strategy'            => 'sum_fp',
				'daily_roll_up'       => 'max',
				'scope'               => 'fitness.location.read',
				'sync'                => true,
			),
			'calories'       => array(
				'metric_key'          => 'calories',
				'group'               => self::GROUP_ACTIVITY,
				'label'               => __( 'Calories', '4wp-health' ),
				'unit'                => 'kcal',
				'chart'               => 'bar',
				'data_type'           => 'com.google.calories.expended',
				'aggregate_source_id' => 'derived:com.google.calories.expended:com.google.android.gms:merge_calories_expended',
				'strategy'            => 'sum_fp',
				'daily_roll_up'       => 'max',
				'scope'               => 'fitness.activity.read',
				'sync'                => true,
			),
			'active_minutes' => array(
				'metric_key'          => 'active_minutes',
				'group'               => self::GROUP_ACTIVITY,
				'label'               => __( 'Active minutes', '4wp-health' ),
				'unit'                => 'min',
				'chart'               => 'bar',
				'data_type'           => 'com.google.active_minutes',
				'aggregate_source_id' => 'derived:com.google.active_minutes:com.google.android.gms:merge_active_minutes',
				'strategy'            => 'sum_int',
				'daily_roll_up'       => 'max',
				'scope'               => 'fitness.activity.read',
				'sync'                => true,
			),
			'weight_kg'      => array(
				'metric_key'    => 'weight_kg',
				'group'         => self::GROUP_BODY,
				'label'         => __( 'Weight', '4wp-health' ),
				'unit'          => 'kg',
				'chart'         => 'line',
				'data_type'     => 'com.google.weight',
				'strategy'      => 'last_fp',
				'daily_roll_up' => 'last',
				'scope'         => 'fitness.body.read',
				'sync'          => true,
			),
			'heart_rate'     => array(
				'metric_key'    => 'heart_rate',
				'group'         => self::GROUP_VITALS,
				'label'         => __( 'Heart rate', '4wp-health' ),
				'unit'          => 'bpm',
				'chart'         => 'line',
				'data_type'     => 'com.google.heart_rate.bpm',
				'strategy'      => 'avg_fp',
				'daily_roll_up' => 'avg',
				'scope'         => 'fitness.heart_rate.read',
				'sync'          => true,
			),
			'sleep_minutes'  => array(
				'metric_key'    => 'sleep_minutes',
				'group'         => self::GROUP_RECOVERY,
				'label'         => __( 'Sleep', '4wp-health' ),
				'unit'          => 'min',
				'chart'         => 'bar',
				'data_type'     => 'com.google.sleep.segment',
				'strategy'      => 'sum_int',
				'daily_roll_up' => 'sum',
				'scope'         => 'fitness.sleep.read',
				'sync'          => true,
				'note'          => __( 'Raw segment data — parser may improve in a future release.', '4wp-health' ),
			),
		);

		/**
		 * Extend or override the metric registry.
		 *
		 * @param array<string, array<string, mixed>> $metrics Metric definitions.
		 */
		return apply_filters( 'forwp_health_metric_registry', $metrics );
	}

	/**
	 * Definitions for Google Fitness sync (sync flag true).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function sync_definitions(): array {
		return array_values(
			array_filter(
				self::all(),
				static function ( array $metric ): bool {
					return ! empty( $metric['sync'] );
				}
			)
		);
	}

	/**
	 * @param string $metric_key Metric key.
	 */
	public static function get( string $metric_key ): ?array {
		$all = self::all();

		return isset( $all[ $metric_key ] ) ? $all[ $metric_key ] : null;
	}

	/**
	 * @param string $metric_key Metric key.
	 */
	public static function get_group( string $metric_key ): string {
		$metric = self::get( $metric_key );

		return is_array( $metric ) ? (string) $metric['group'] : '';
	}

	/**
	 * @param string $metric_key Metric key.
	 */
	public static function get_label( string $metric_key ): string {
		$metric = self::get( $metric_key );

		return is_array( $metric ) ? (string) $metric['label'] : ucwords( str_replace( '_', ' ', $metric_key ) );
	}

	/**
	 * @param string $group Group slug.
	 */
	public static function get_group_label( string $group ): string {
		$groups = self::groups();

		return $groups[ $group ] ?? ucwords( str_replace( '_', ' ', $group ) );
	}

	/**
	 * Metric keys belonging to a group.
	 *
	 * @param string $group Group slug.
	 * @return string[]
	 */
	public static function keys_for_group( string $group ): array {
		if ( '' === $group ) {
			return array();
		}

		$keys = array();
		foreach ( self::all() as $key => $metric ) {
			if ( $group === (string) $metric['group'] ) {
				$keys[] = $key;
			}
		}

		return $keys;
	}

	/**
	 * Admin / REST catalog payload.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function catalog_rows(): array {
		$rows = array();
		foreach ( self::all() as $metric ) {
			$rows[] = array(
				'metric_key'  => (string) $metric['metric_key'],
				'group'       => (string) $metric['group'],
				'group_label' => self::get_group_label( (string) $metric['group'] ),
				'label'       => (string) $metric['label'],
				'unit'        => (string) $metric['unit'],
				'chart'       => (string) $metric['chart'],
				'sync'        => ! empty( $metric['sync'] ),
			);
		}

		return $rows;
	}
}
