<?php
/**
 * Build dashboard chart payloads from stored samples.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

use ForWP\Health\Database\Sample_Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregates daily metrics for admin dashboard charts.
 */
final class Dashboard_Aggregator {

	/**
	 * @var Sample_Repository
	 */
	private $repository;

	/**
	 * @param Sample_Repository|null $repository Sample store.
	 */
	public function __construct( ?Sample_Repository $repository = null ) {
		$this->repository = $repository ?? new Sample_Repository();
	}

	/**
	 * Dashboard payload for charts.
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $from    Inclusive date Y-m-d.
	 * @param string $to      Inclusive date Y-m-d.
	 * @return array<string, mixed>
	 */
	public function build( int $user_id, string $from, string $to, array $hourly = array() ): array {
		$samples = $this->repository->query( $user_id, null, $from, $to );

		return $this->build_from_samples( $user_id, $from, $to, $samples, $hourly );
	}

	/**
	 * @param int                              $user_id WordPress user ID.
	 * @param string                           $from    Inclusive date Y-m-d.
	 * @param string                           $to      Inclusive date Y-m-d.
	 * @param array<int, array<string, mixed>> $samples Sample rows.
	 * @param array<string, array<int, float>> $hourly  Optional hour slots from Google API.
	 * @return array<string, mixed>
	 */
	public function build_from_samples( int $user_id, string $from, string $to, array $samples, array $hourly = array() ): array {
		$goals          = Goal_Settings::for_user( $user_id );
		$daily          = $this->pivot_daily( $samples );
		$dates          = $this->date_range( $from, $to );
		$calendar_today = Day_Timezone::today( $user_id );
		$focus_date     = $this->resolve_focus_date( $calendar_today, $from, $to, $dates );
		$focus_row      = $daily[ $focus_date ] ?? array();
		$single_day     = 1 === count( $dates );

		$steps_series    = $this->series_for_metric( $dates, $daily, 'steps' );
		$distance_series = $this->series_for_metric( $dates, $daily, 'distance_m' );
		$calories_series = $this->series_for_metric( $dates, $daily, 'calories' );
		$exercise_days   = $this->count_exercise_days( $dates, $daily, $goals );

		$distance_block = $single_day && ! empty( $hourly['distance_m'] )
			? $this->metric_block_hourly( $hourly['distance_m'], (float) $goals['distance_m'], 'm', $dates[0] )
			: $this->metric_block( $distance_series, (float) $goals['distance_m'], 'm' );

		$calories_block = $single_day && ! empty( $hourly['calories'] )
			? $this->metric_block_hourly( $hourly['calories'], (float) $goals['calories'], 'kcal', $dates[0] )
			: $this->metric_block( $calories_series, (float) $goals['calories'], 'kcal' );

		return array(
			'from'          => $from,
			'to'            => $to,
			'goals'         => $goals,
			'today'         => array(
				'date'              => $focus_date,
				'is_calendar_today' => $focus_date === $calendar_today,
				'steps'             => (float) ( $focus_row['steps'] ?? 0 ),
				'distance_m'        => (float) ( $focus_row['distance_m'] ?? 0 ),
				'calories'          => (float) ( $focus_row['calories'] ?? 0 ),
				'active_minutes'    => (float) ( $focus_row['active_minutes'] ?? 0 ),
			),
			'steps'         => $this->metric_block( $steps_series, (float) $goals['steps'], 'count' ),
			'distance'      => $distance_block,
			'calories'      => $calories_block,
			'exercise_days' => array(
				'count'       => $exercise_days['count'],
				'goal'        => (int) $goals['exercise_days'],
				'days'        => $exercise_days['days'],
				'period_days' => count( $dates ),
			),
		);
	}

	/**
	 * Hero metric date: calendar today when in range, otherwise last day of period.
	 *
	 * @param string   $calendar_today Actual today Y-m-d.
	 * @param string   $from           Range start.
	 * @param string   $to             Range end.
	 * @param string[] $dates          Dates in range.
	 */
	private function resolve_focus_date( string $calendar_today, string $from, string $to, array $dates ): string {
		if ( $calendar_today >= $from && $calendar_today <= $to ) {
			return $calendar_today;
		}

		if ( ! empty( $dates ) ) {
			return (string) end( $dates );
		}

		return $to;
	}

	/**
	 * @param array<int, array<string, mixed>> $samples Sample rows.
	 * @return array<string, array<string, float>>
	 */
	private function pivot_daily( array $samples ): array {
		$daily = array();

		foreach ( $samples as $row ) {
			$date = (string) ( $row['bucket_date'] ?? '' );
			$key  = (string) ( $row['metric_key'] ?? '' );
			if ( '' === $date || '' === $key ) {
				continue;
			}

			if ( ! isset( $daily[ $date ] ) ) {
				$daily[ $date ] = array();
			}

			$value = (float) $row['value'];
			if ( isset( $daily[ $date ][ $key ] ) ) {
				$daily[ $date ][ $key ] = max( (float) $daily[ $date ][ $key ], $value );
			} else {
				$daily[ $date ][ $key ] = $value;
			}
		}

		return $daily;
	}

	/**
	 * @param string[]                            $dates Date list Y-m-d.
	 * @param array<string, array<string, float>> $daily Pivot.
	 * @param string                              $metric_key Metric key.
	 * @return array<int, array{date: string, value: float}>
	 */
	private function series_for_metric( array $dates, array $daily, string $metric_key ): array {
		$series = array();

		foreach ( $dates as $date ) {
			$series[] = array(
				'date'  => $date,
				'value' => (float) ( $daily[ $date ][ $metric_key ] ?? 0 ),
			);
		}

		return $series;
	}

	/**
	 * @param array<int, array{date: string, value: float}> $series Daily values.
	 * @param float                                         $goal   Target (daily for bars, period for totals context).
	 * @param string                                        $unit   Unit label.
	 * @return array<string, mixed>
	 */
	private function metric_block( array $series, float $goal, string $unit ): array {
		$values = array_map(
			static function ( array $row ): float {
				return (float) $row['value'];
			},
			$series
		);

		$total = array_sum( $values );
		$avg   = count( $values ) > 0 ? $total / count( $values ) : 0.0;
		$max   = count( $values ) > 0 ? max( $values ) : 0.0;

		return array(
			'unit'       => $unit,
			'goal'       => $goal,
			'daily'      => $series,
			'total'      => $total,
			'average'    => $avg,
			'max'        => $max,
			'goal_total' => $goal * max( 1, count( $series ) ),
		);
	}

	/**
	 * Hourly chart block for a single calendar day.
	 *
	 * @param array<int, float> $hours      Hour (0–23) => value.
	 * @param float             $daily_goal Daily target.
	 * @param string            $unit       Unit label.
	 * @param string            $date       Calendar date Y-m-d.
	 * @return array<string, mixed>
	 */
	private function metric_block_hourly( array $hours, float $daily_goal, string $unit, string $date ): array {
		$series      = array();
		$hourly_goal = $daily_goal > 0 ? $daily_goal / 24 : 0.0;

		for ( $hour = 0; $hour < 24; ++$hour ) {
			$series[] = array(
				'date'  => sprintf( '%sT%02d', $date, $hour ),
				'hour'  => $hour,
				'value' => (float) ( $hours[ $hour ] ?? 0 ),
			);
		}

		$values = array_map(
			static function ( array $row ): float {
				return (float) $row['value'];
			},
			$series
		);

		$total = array_sum( $values );
		$avg   = count( $values ) > 0 ? $total / count( $values ) : 0.0;
		$max   = count( $values ) > 0 ? max( $values ) : 0.0;

		return array(
			'unit'        => $unit,
			'goal'        => $hourly_goal,
			'daily_goal'  => $daily_goal,
			'granularity' => 'hour',
			'daily'       => $series,
			'total'       => $total,
			'average'     => $avg,
			'max'         => $max,
			'goal_total'  => $daily_goal,
		);
	}

	/**
	 * A day counts as exercise when any activity signal meets its exercise threshold.
	 *
	 * @param string[]                            $dates Date list.
	 * @param array<string, array<string, float>> $daily Pivot.
	 * @param array<string, int|float>            $goals Goal settings.
	 * @return array{count: int, days: array<int, array{date: string, active: bool, has_data: bool, value: float, value_unit: string}>}
	 */
	private function count_exercise_days( array $dates, array $daily, array $goals ): array {
		$days  = array();
		$count = 0;

		foreach ( $dates as $date ) {
			$row         = $daily[ $date ] ?? array();
			$is_exercise = $this->is_exercise_day( $row, $goals );
			$has_data    = $this->day_has_activity( $row );
			$display     = $this->exercise_day_display( $row );

			if ( $is_exercise ) {
				++$count;
			}

			$days[] = array(
				'date'       => $date,
				'active'     => $is_exercise,
				'has_data'   => $has_data,
				'value'      => $display['value'],
				'value_unit' => $display['unit'],
			);
		}

		return array(
			'count' => $count,
			'days'  => $days,
		);
	}

	/**
	 * @param array<string, float>     $row   Daily metric values.
	 * @param array<string, int|float> $goals Goal settings.
	 */
	private function is_exercise_day( array $row, array $goals ): bool {
		$active_mins = (float) ( $row['active_minutes'] ?? 0 );
		$steps       = (float) ( $row['steps'] ?? 0 );
		$calories    = (float) ( $row['calories'] ?? 0 );
		$distance    = (float) ( $row['distance_m'] ?? 0 );

		$is_exercise = $active_mins >= (float) ( $goals['exercise_active_minutes_min'] ?? 10 )
			|| $steps >= (float) ( $goals['exercise_steps_min'] ?? 2000 )
			|| $calories >= (float) ( $goals['exercise_calories_min'] ?? 150 )
			|| $distance >= (float) ( $goals['exercise_distance_m_min'] ?? 1200 );

		/**
		 * Filter whether a calendar day counts toward exercise days.
		 *
		 * @param bool                     $is_exercise Current decision.
		 * @param array<string, float>     $row         Daily metric values.
		 * @param array<string, int|float> $goals       Goal settings.
		 */
		return (bool) apply_filters( 'forwp_health_is_exercise_day', $is_exercise, $row, $goals );
	}

	/**
	 * @param array<string, float> $row Daily metric values.
	 */
	private function day_has_activity( array $row ): bool {
		return (float) ( $row['steps'] ?? 0 ) > 0
			|| (float) ( $row['active_minutes'] ?? 0 ) > 0
			|| (float) ( $row['calories'] ?? 0 ) > 0
			|| (float) ( $row['distance_m'] ?? 0 ) > 0;
	}

	/**
	 * Pick the best label for exercise-day tooltips.
	 *
	 * @param array<string, float> $row Daily metric values.
	 * @return array{value: float, unit: string}
	 */
	private function exercise_day_display( array $row ): array {
		$active_mins = (float) ( $row['active_minutes'] ?? 0 );
		if ( $active_mins > 0 ) {
			return array(
				'value' => $active_mins,
				'unit'  => 'min',
			);
		}

		$steps = (float) ( $row['steps'] ?? 0 );
		if ( $steps > 0 ) {
			return array(
				'value' => $steps,
				'unit'  => 'steps',
			);
		}

		$calories = (float) ( $row['calories'] ?? 0 );
		if ( $calories > 0 ) {
			return array(
				'value' => $calories,
				'unit'  => 'kcal',
			);
		}

		$distance = (float) ( $row['distance_m'] ?? 0 );
		if ( $distance > 0 ) {
			return array(
				'value' => $distance,
				'unit'  => 'm',
			);
		}

		return array(
			'value' => 0.0,
			'unit'  => '',
		);
	}

	/**
	 * Inclusive calendar dates between two Y-m-d values (UTC).
	 *
	 * @param string $from Start date.
	 * @param string $to   End date.
	 * @return string[]
	 */
	private function date_range( string $from, string $to ): array {
		$start = \DateTimeImmutable::createFromFormat( 'Y-m-d', $from );
		$end   = \DateTimeImmutable::createFromFormat( 'Y-m-d', $to );

		if ( ! $start instanceof \DateTimeImmutable || ! $end instanceof \DateTimeImmutable || $start > $end ) {
			return array( gmdate( 'Y-m-d' ) );
		}

		$dates  = array();
		$cursor = $start;
		while ( $cursor <= $end ) {
			$dates[] = $cursor->format( 'Y-m-d' );
			$cursor  = $cursor->modify( '+1 day' );
		}

		return $dates;
	}
}
