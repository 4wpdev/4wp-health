<?php
/**
 * Metric parser tests.
 *
 * @package ForWP\Health\Tests
 */

namespace ForWP\Health\Tests;

use ForWP\Health\Sync\Metric_Definitions;
use PHPUnit\Framework\TestCase;

/**
 * @covers \ForWP\Health\Sync\Metric_Definitions
 */
final class Metric_DefinitionsTest extends TestCase {

	public function test_parse_buckets_sums_step_counts(): void {
		$body = array(
			'bucket' => array(
				array(
					'startTimeMillis' => '1704067200000',
					'endTimeMillis'   => '1704153600000',
					'dataset'         => array(
						array(
							'point' => array(
								array(
									'value' => array(
										array( 'intVal' => 1200 ),
										array( 'intVal' => 800 ),
									),
								),
							),
						),
					),
				),
			),
		);

		$definition = Metric_Definitions::all()[0];
		$rows       = Metric_Definitions::parse_buckets( $body, $definition );

		$this->assertCount( 1, $rows );
		$this->assertSame( 2000.0, $rows[0]['value'] );
		$this->assertNotEmpty( $rows[0]['bucket_date'] );
		$this->assertNotEmpty( $rows[0]['recorded_at'] );
	}

	public function test_roll_up_daily_rows_keeps_max_steps_for_duplicate_day(): void {
		$definition = array(
			'strategy'      => 'sum_int',
			'daily_roll_up' => 'max',
		);
		$rows       = Metric_Definitions::roll_up_daily_rows(
			array(
				array(
					'bucket_start' => '2026-06-03 00:00:00',
					'bucket_end'   => '2026-06-03 12:00:00',
					'bucket_date'  => '2026-06-03',
					'recorded_at'  => '2026-06-03 12:00:00',
					'value'        => 5255.0,
				),
				array(
					'bucket_start' => '2026-06-03 00:00:00',
					'bucket_end'   => '2026-06-03 18:00:00',
					'bucket_date'  => '2026-06-03',
					'recorded_at'  => '2026-06-03 18:00:00',
					'value'        => 5256.0,
				),
			),
			$definition
		);

		$this->assertCount( 1, $rows );
		$this->assertSame( 5256.0, $rows[0]['value'] );
		$this->assertSame( '2026-06-03 18:00:00', $rows[0]['recorded_at'] );
	}

	public function test_parse_buckets_sums_distance_fp_values(): void {
		$body = array(
			'bucket' => array(
				array(
					'startTimeMillis' => '1704067200000',
					'endTimeMillis'   => '1704153600000',
					'dataset'         => array(
						array(
							'point' => array(
								array(
									'value' => array(
										array( 'fpVal' => 1200.5 ),
										array( 'fpVal' => 799.5 ),
									),
								),
							),
						),
					),
				),
			),
		);

		$rows = Metric_Definitions::parse_buckets(
			$body,
			array(
				'strategy'      => 'sum_fp',
				'daily_roll_up' => 'sum',
			)
		);

		$this->assertCount( 1, $rows );
		$this->assertSame( 2000.0, $rows[0]['value'] );
	}

	public function test_parse_buckets_averages_heart_rate(): void {
		$body = array(
			'bucket' => array(
				array(
					'startTimeMillis' => '1704067200000',
					'endTimeMillis'   => '1704153600000',
					'dataset'         => array(
						array(
							'point' => array(
								array(
									'value' => array(
										array( 'fpVal' => 60.0 ),
										array( 'fpVal' => 80.0 ),
									),
								),
							),
						),
					),
				),
			),
		);

		$rows = Metric_Definitions::parse_buckets(
			$body,
			array(
				'strategy'      => 'avg_fp',
				'daily_roll_up' => 'avg',
			)
		);

		$this->assertCount( 1, $rows );
		$this->assertSame( 70.0, $rows[0]['value'] );
	}

	public function test_metric_definitions_include_extended_metrics(): void {
		$keys = array_column( Metric_Definitions::all(), 'metric_key' );

		$this->assertContains( 'steps', $keys );
		$this->assertContains( 'distance_m', $keys );
		$this->assertContains( 'calories', $keys );
		$this->assertContains( 'active_minutes', $keys );
		$this->assertContains( 'heart_rate', $keys );
		$this->assertContains( 'sleep_minutes', $keys );
		$this->assertContains( 'weight_kg', $keys );
	}

	public function test_parse_hourly_buckets_groups_values_by_hour(): void {
		$tz   = new \DateTimeZone( 'UTC' );
		$base = ( new \DateTimeImmutable( '2026-06-13 00:00:00', $tz ) )->getTimestamp() * 1000;
		$hour = 3600000;

		$body = array(
			'bucket' => array(
				array(
					'startTimeMillis' => (string) ( $base + ( 9 * $hour ) ),
					'endTimeMillis'   => (string) ( $base + ( 10 * $hour ) ),
					'dataset'         => array(
						array(
							'point' => array(
								array(
									'value' => array(
										array( 'fpVal' => 500.0 ),
									),
								),
							),
						),
					),
				),
				array(
					'startTimeMillis' => (string) ( $base + ( 14 * $hour ) ),
					'endTimeMillis'   => (string) ( $base + ( 15 * $hour ) ),
					'dataset'         => array(
						array(
							'point' => array(
								array(
									'value' => array(
										array( 'fpVal' => 300.0 ),
									),
								),
							),
						),
					),
				),
			),
		);

		$hours = Metric_Definitions::parse_hourly_buckets(
			$body,
			array(
				'strategy' => 'sum_fp',
			),
			1,
			'2026-06-13'
		);

		$this->assertCount( 24, $hours );
		$this->assertSame( 500.0, $hours[9] );
		$this->assertSame( 300.0, $hours[14] );
	}
}
