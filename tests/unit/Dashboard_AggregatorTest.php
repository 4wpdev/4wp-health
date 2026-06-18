<?php
/**
 * Dashboard_Aggregator tests.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Tests\Unit;

use ForWP\Health\Sync\Dashboard_Aggregator;
use PHPUnit\Framework\TestCase;

/**
 * @covers \ForWP\Health\Sync\Dashboard_Aggregator
 */
final class Dashboard_AggregatorTest extends TestCase {

	/**
	 * Builds series and exercise day counts from sample rows.
	 */
	public function test_build_from_samples_aggregates_daily_metrics(): void {
		$samples = array(
			array(
				'bucket_date' => '2026-06-10',
				'metric_key'  => 'steps',
				'value'       => 12000.0,
			),
			array(
				'bucket_date' => '2026-06-10',
				'metric_key'  => 'active_minutes',
				'value'       => 45.0,
			),
			array(
				'bucket_date' => '2026-06-11',
				'metric_key'  => 'steps',
				'value'       => 3000.0,
			),
		);

		$payload = ( new Dashboard_Aggregator() )->build_from_samples( 1, '2026-06-10', '2026-06-11', $samples );

		$this->assertSame( 12000.0, $payload['steps']['daily'][0]['value'] );
		$this->assertSame( 3000.0, $payload['steps']['daily'][1]['value'] );
		$this->assertSame( 2, $payload['exercise_days']['count'] );
		$this->assertTrue( $payload['exercise_days']['days'][0]['active'] );
		$this->assertTrue( $payload['exercise_days']['days'][1]['active'] );
	}

	public function test_exercise_day_counts_steps_above_fallback(): void {
		$samples = array(
			array(
				'bucket_date' => '2026-06-12',
				'metric_key'  => 'steps',
				'value'       => 2732.0,
			),
		);

		$payload = ( new Dashboard_Aggregator() )->build_from_samples( 1, '2026-06-12', '2026-06-12', $samples );

		$this->assertTrue( $payload['exercise_days']['days'][0]['active'] );
		$this->assertSame( 1, $payload['exercise_days']['count'] );
		$this->assertSame( 'steps', $payload['exercise_days']['days'][0]['value_unit'] );
	}

	public function test_exercise_day_counts_calories_fallback(): void {
		$samples = array(
			array(
				'bucket_date' => '2026-06-07',
				'metric_key'  => 'calories',
				'value'       => 180.0,
			),
		);

		$payload = ( new Dashboard_Aggregator() )->build_from_samples( 1, '2026-06-07', '2026-06-07', $samples );

		$this->assertTrue( $payload['exercise_days']['days'][0]['active'] );
		$this->assertTrue( $payload['exercise_days']['days'][0]['has_data'] );
		$this->assertSame( 'kcal', $payload['exercise_days']['days'][0]['value_unit'] );
	}

	public function test_partial_day_shows_has_data_without_exercise(): void {
		$samples = array(
			array(
				'bucket_date' => '2026-06-07',
				'metric_key'  => 'steps',
				'value'       => 900.0,
			),
		);

		$payload = ( new Dashboard_Aggregator() )->build_from_samples( 1, '2026-06-07', '2026-06-07', $samples );

		$this->assertFalse( $payload['exercise_days']['days'][0]['active'] );
		$this->assertTrue( $payload['exercise_days']['days'][0]['has_data'] );
	}

	public function test_single_day_uses_hourly_distance_series(): void {
		$hours = array_fill( 0, 24, 0.0 );
		$hours[9]  = 800.0;
		$hours[14] = 1200.0;

		$payload = ( new Dashboard_Aggregator() )->build_from_samples(
			1,
			'2026-06-13',
			'2026-06-13',
			array(),
			array(
				'distance_m' => $hours,
			)
		);

		$this->assertSame( 'hour', $payload['distance']['granularity'] );
		$this->assertCount( 24, $payload['distance']['daily'] );
		$this->assertSame( 800.0, $payload['distance']['daily'][9]['value'] );
		$this->assertSame( 2000.0, $payload['distance']['total'] );
	}

	public function test_focus_day_uses_last_date_when_today_outside_range(): void {
		$samples = array(
			array(
				'bucket_date' => '2026-06-09',
				'metric_key'  => 'steps',
				'value'       => 4365.0,
			),
			array(
				'bucket_date' => '2026-06-10',
				'metric_key'  => 'steps',
				'value'       => 2749.0,
			),
		);

		$payload = ( new Dashboard_Aggregator() )->build_from_samples(
			1,
			'2026-06-09',
			'2026-06-10',
			$samples
		);

		$this->assertSame( '2026-06-10', $payload['today']['date'] );
		$this->assertFalse( $payload['today']['is_calendar_today'] );
		$this->assertSame( 2749.0, $payload['today']['steps'] );
	}
}
