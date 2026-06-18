<?php
/**
 * Google Fitness aggregate API response parsing.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

defined( 'ABSPATH' ) || exit;

/**
 * Parses Fitness API buckets using {@see Metric_Registry}.
 */
final class Metric_Definitions {

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		return Metric_Registry::sync_definitions();
	}

	/**
	 * Parse aggregate API buckets into normalized rows.
	 *
	 * @param array<string, mixed> $body       Decoded JSON response.
	 * @param array<string, mixed> $definition Metric definition row.
	 * @param int|null             $user_id    WordPress user (day timezone).
	 * @return array<int, array{bucket_start: string, bucket_end: string, bucket_date: string, recorded_at: string, value: float}>
	 */
	public static function parse_buckets( array $body, array $definition, ?int $user_id = null ): array {
		$buckets  = isset( $body['bucket'] ) && is_array( $body['bucket'] ) ? $body['bucket'] : array();
		$strategy = (string) ( $definition['strategy'] ?? 'sum_int' );
		$rows     = array();

		foreach ( $buckets as $bucket ) {
			if ( ! is_array( $bucket ) ) {
				continue;
			}

			$start_ms = isset( $bucket['startTimeMillis'] ) ? (string) $bucket['startTimeMillis'] : '';
			$end_ms   = isset( $bucket['endTimeMillis'] ) ? (string) $bucket['endTimeMillis'] : '';
			if ( '' === $start_ms || '' === $end_ms ) {
				continue;
			}

			$value = self::extract_bucket_value( $bucket, $strategy );
			if ( null === $value ) {
				continue;
			}

			$bucket_start = self::ms_to_mysql( $start_ms );
			$bucket_end   = self::ms_to_mysql( $end_ms );
			$bucket_date  = Day_Timezone::bucket_date_from_ms( $start_ms, $user_id );

			$rows[] = array(
				'bucket_start' => $bucket_start,
				'bucket_end'   => $bucket_end,
				'bucket_date'  => $bucket_date,
				'recorded_at'  => $bucket_end,
				'value'        => $value,
			);
		}

		return self::roll_up_daily_rows( $rows, $definition );
	}

	/**
	 * Parse hourly aggregate buckets into 24 slots for one calendar day.
	 *
	 * @param array<string, mixed> $body       Decoded JSON response.
	 * @param array<string, mixed> $definition Metric definition row.
	 * @param int|null             $user_id    WordPress user (day timezone).
	 * @param string               $day        Target calendar date Y-m-d.
	 * @return array<int, float> Hour (0–23) => value.
	 */
	public static function parse_hourly_buckets( array $body, array $definition, ?int $user_id, string $day ): array {
		$buckets  = isset( $body['bucket'] ) && is_array( $body['bucket'] ) ? $body['bucket'] : array();
		$strategy = (string) ( $definition['strategy'] ?? 'sum_int' );
		$by_hour  = array();

		foreach ( $buckets as $bucket ) {
			if ( ! is_array( $bucket ) ) {
				continue;
			}

			$start_ms = isset( $bucket['startTimeMillis'] ) ? (string) $bucket['startTimeMillis'] : '';
			if ( '' === $start_ms ) {
				continue;
			}

			if ( Day_Timezone::bucket_date_from_ms( $start_ms, $user_id ) !== $day ) {
				continue;
			}

			$value = self::extract_bucket_value( $bucket, $strategy );
			if ( null === $value ) {
				continue;
			}

			$hour = Day_Timezone::hour_from_ms( $start_ms, $user_id );
			if ( ! isset( $by_hour[ $hour ] ) ) {
				$by_hour[ $hour ] = array();
			}

			$by_hour[ $hour ][] = $value;
		}

		$hours = array_fill( 0, 24, 0.0 );
		foreach ( $by_hour as $hour => $values ) {
			$rolled = self::roll_up_values( $values, 'sum' );
			if ( null !== $rolled ) {
				$hours[ (int) $hour ] = $rolled;
			}
		}

		return $hours;
	}

	/**
	 * One row per calendar day per metric (avoids duplicate step counts).
	 *
	 * @param array<int, array<string, mixed>> $rows       Parsed bucket rows.
	 * @param array<string, mixed>             $definition Metric definition.
	 * @return array<int, array{bucket_start: string, bucket_end: string, bucket_date: string, recorded_at: string, value: float}>
	 */
	public static function roll_up_daily_rows( array $rows, array $definition ): array {
		$roll_up = (string) ( $definition['daily_roll_up'] ?? 'max' );
		$by_day  = array();

		foreach ( $rows as $row ) {
			$day = (string) $row['bucket_date'];
			if ( ! isset( $by_day[ $day ] ) ) {
				$by_day[ $day ] = array(
					'bucket_start' => $row['bucket_start'],
					'bucket_end'   => $row['bucket_end'],
					'bucket_date'  => $day,
					'recorded_at'  => $row['recorded_at'],
					'values'       => array( (float) $row['value'] ),
				);
				continue;
			}

			$by_day[ $day ]['values'][] = (float) $row['value'];
			if ( strcmp( (string) $row['recorded_at'], (string) $by_day[ $day ]['recorded_at'] ) > 0 ) {
				$by_day[ $day ]['recorded_at'] = $row['recorded_at'];
				$by_day[ $day ]['bucket_end']  = $row['bucket_end'];
			}
		}

		$out = array();
		foreach ( $by_day as $day => $group ) {
			$values = $group['values'];
			$value  = self::roll_up_values( $values, $roll_up );
			if ( null === $value ) {
				continue;
			}

			$out[] = array(
				'bucket_start' => $day . ' 00:00:00',
				'bucket_end'   => $group['bucket_end'],
				'bucket_date'  => $day,
				'recorded_at'  => $group['recorded_at'],
				'value'        => $value,
			);
		}

		return $out;
	}

	/**
	 * @param float[] $values  Values for one day.
	 * @param string  $roll_up max|sum|avg|last.
	 */
	private static function roll_up_values( array $values, string $roll_up ): ?float {
		if ( empty( $values ) ) {
			return null;
		}

		switch ( $roll_up ) {
			case 'sum':
				return (float) array_sum( $values );
			case 'avg':
				return (float) ( array_sum( $values ) / count( $values ) );
			case 'last':
				return (float) end( $values );
			case 'max':
			default:
				return (float) max( $values );
		}
	}

	/**
	 * @param array<string, mixed> $bucket   One bucket from aggregate response.
	 * @param string               $strategy Aggregation strategy.
	 */
	private static function extract_bucket_value( array $bucket, string $strategy ): ?float {
		$datasets = isset( $bucket['dataset'] ) && is_array( $bucket['dataset'] ) ? $bucket['dataset'] : array();
		$ints     = array();
		$fps      = array();

		foreach ( $datasets as $dataset ) {
			if ( ! is_array( $dataset ) ) {
				continue;
			}
			$points = isset( $dataset['point'] ) && is_array( $dataset['point'] ) ? $dataset['point'] : array();
			foreach ( $points as $point ) {
				if ( ! is_array( $point ) ) {
					continue;
				}
				$values = isset( $point['value'] ) && is_array( $point['value'] ) ? $point['value'] : array();
				foreach ( $values as $value ) {
					if ( ! is_array( $value ) ) {
						continue;
					}
					if ( isset( $value['intVal'] ) ) {
						$ints[] = (int) $value['intVal'];
					}
					if ( isset( $value['fpVal'] ) ) {
						$fps[] = (float) $value['fpVal'];
					}
				}
			}
		}

		switch ( $strategy ) {
			case 'avg_fp':
				if ( empty( $fps ) ) {
					return null;
				}
				return array_sum( $fps ) / count( $fps );
			case 'last_fp':
				if ( empty( $fps ) ) {
					return null;
				}
				return (float) end( $fps );
			case 'sum_fp':
				if ( empty( $fps ) ) {
					return null;
				}
				return (float) array_sum( $fps );
			case 'sum_int':
			default:
				if ( empty( $ints ) ) {
					return null;
				}
				return (float) array_sum( $ints );
		}
	}

	/**
	 * @param string $millis Epoch milliseconds.
	 */
	private static function ms_to_mysql( string $millis ): string {
		$seconds = (int) floor( (int) $millis / 1000 );

		return gmdate( 'Y-m-d H:i:s', $seconds );
	}
}
