<?php
/**
 * Google Fitness REST client (aggregate datasets).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Providers\Google;

use ForWP\Health\Sync\Day_Timezone;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Calls Fitness v1 users/me/dataset:aggregate.
 */
final class Google_Fitness_Client {

	private const AGGREGATE_URL = 'https://www.googleapis.com/fitness/v1/users/me/dataset:aggregate';

	/**
	 * Fetch daily buckets for a metric definition.
	 *
	 * @param string               $access_token OAuth access token.
	 * @param array<string, mixed> $definition   Metric definition from registry.
	 * @param int                  $start_ms     Start time millis (UTC).
	 * @param int                  $end_ms       End time millis (UTC).
	 * @return array<string, mixed>|WP_Error
	 */
	public function aggregate_daily( string $access_token, array $definition, int $start_ms, int $end_ms, ?int $user_id = null ) {
		$aggregate_by = $this->build_aggregate_by( $definition );

		return $this->post_aggregate( $access_token, $aggregate_by, $start_ms, $end_ms, $user_id, 'day' );
	}

	/**
	 * Fetch hourly buckets for a metric definition.
	 *
	 * @param string               $access_token OAuth access token.
	 * @param array<string, mixed> $definition   Metric definition from registry.
	 * @param int                  $start_ms     Start time millis (UTC).
	 * @param int                  $end_ms       End time millis (UTC).
	 * @return array<string, mixed>|WP_Error
	 */
	public function aggregate_hourly( string $access_token, array $definition, int $start_ms, int $end_ms, ?int $user_id = null ) {
		$aggregate_by = $this->build_aggregate_by( $definition );

		return $this->post_aggregate( $access_token, $aggregate_by, $start_ms, $end_ms, $user_id, 'hour' );
	}

	/**
	 * @param string                            $access_token OAuth access token.
	 * @param array<int, array<string, string>> $aggregate_by Aggregate targets.
	 * @param int                               $start_ms     Start millis.
	 * @param int                               $end_ms       End millis.
	 * @param string                            $bucket       day|hour bucket granularity.
	 * @return array<string, mixed>|WP_Error
	 */
	private function post_aggregate( string $access_token, array $aggregate_by, int $start_ms, int $end_ms, ?int $user_id = null, string $bucket = 'day' ) {
		if ( 'hour' === $bucket ) {
			$bucket_by_time = array(
				'period' => array(
					'type'       => 'hour',
					'value'      => 1,
					'timeZoneId' => Day_Timezone::get_id( $user_id ),
				),
			);
		} else {
			$bucket_by_time = array(
				'period' => array(
					'type'       => 'day',
					'value'      => 1,
					'timeZoneId' => Day_Timezone::get_id( $user_id ),
				),
			);
		}

		$body = array(
			'aggregateBy'     => $aggregate_by,
			'bucketByTime'    => $bucket_by_time,
			'startTimeMillis' => (string) $start_ms,
			'endTimeMillis'   => (string) $end_ms,
		);

		$response = wp_remote_post(
			self::AGGREGATE_URL,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $data ) ) {
			$message = is_array( $data ) && ! empty( $data['error']['message'] )
				? (string) $data['error']['message']
				: __( 'Fitness API request failed.', '4wp-health' );

			return new WP_Error( 'forwp_health_fitness_http', $message, array( 'status' => $code ) );
		}

		return $data;
	}

	/**
	 * @param array<string, mixed> $definition Metric definition.
	 * @return array<int, array<string, string>>
	 */
	private function build_aggregate_by( array $definition ): array {
		if ( ! empty( $definition['aggregate_source_id'] ) ) {
			return array(
				array(
					'dataSourceId' => (string) $definition['aggregate_source_id'],
				),
			);
		}

		return array(
			array(
				'dataTypeName' => (string) ( $definition['data_type'] ?? '' ),
			),
		);
	}
}
