<?php
/**
 * Live hourly metrics from Google Fitness for single-day dashboard charts.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

use ForWP\Health\Auth\Google_OAuth;
use ForWP\Health\Auth\User_Token_Store;
use ForWP\Health\Providers\Google\Google_Fitness_Client;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Fetches hour-by-hour distance and calories when the dashboard range is one day.
 */
final class Hourly_Metrics_Fetcher {

	private const HOURLY_METRICS = array( 'distance_m', 'calories' );

	/**
	 * @var Google_Fitness_Client
	 */
	private Google_Fitness_Client $client;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->client = new Google_Fitness_Client();
	}

	/**
	 * Hourly values keyed by metric, then hour (0–23).
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $date    Calendar date Y-m-d.
	 * @return array<string, array<int, float>>|WP_Error
	 */
	public function fetch_for_day( int $user_id, string $date ) {
		if ( $user_id <= 0 ) {
			return new WP_Error( 'forwp_health_no_user', __( 'Sign in to load hourly health data.', '4wp-health' ) );
		}

		if ( ! ( new User_Token_Store() )->is_connected( $user_id ) ) {
			return array();
		}

		$token = Google_OAuth::instance()->get_access_token( $user_id );
		if ( is_wp_error( $token ) ) {
			return array();
		}

		list( $start_ms, $end_ms ) = Day_Timezone::day_window_millis( $date, $user_id );
		$out                       = array();

		foreach ( self::HOURLY_METRICS as $metric_key ) {
			$definition = Metric_Registry::get( $metric_key );
			if ( ! is_array( $definition ) ) {
				continue;
			}

			$hours = $this->fetch_metric_hours( $token, $definition, $start_ms, $end_ms, $user_id, $date );
			if ( is_wp_error( $hours ) ) {
				continue;
			}

			if ( array_sum( $hours ) > 0 ) {
				$out[ $metric_key ] = $hours;
			}
		}

		return $out;
	}

	/**
	 * @param string               $token      Access token.
	 * @param array<string, mixed> $definition Metric definition.
	 * @param int                  $start_ms   Window start millis.
	 * @param int                  $end_ms     Window end millis.
	 * @param int                  $user_id    WordPress user ID.
	 * @param string               $date       Calendar date Y-m-d.
	 * @return array<int, float>|WP_Error
	 */
	private function fetch_metric_hours( string $token, array $definition, int $start_ms, int $end_ms, int $user_id, string $date ) {
		$attempts   = Sync_Service::build_fetch_attempts( $definition );
		$merged     = array_fill( 0, 24, 0.0 );
		$last_error = null;
		$has_data   = false;

		foreach ( $attempts as $attempt ) {
			$response = $this->client->aggregate_hourly( $token, $attempt, $start_ms, $end_ms, $user_id );
			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				continue;
			}

			$hours  = Metric_Definitions::parse_hourly_buckets( $response, $definition, $user_id, $date );
			$merged = self::merge_hour_values( $merged, $hours );
			if ( array_sum( $hours ) > 0 ) {
				$has_data = true;
			}
		}

		if ( $has_data ) {
			return $merged;
		}

		return $last_error instanceof WP_Error ? $last_error : $merged;
	}

	/**
	 * @param array<int, float> $existing Existing hour values.
	 * @param array<int, float> $next     New hour values.
	 * @return array<int, float>
	 */
	private static function merge_hour_values( array $existing, array $next ): array {
		for ( $hour = 0; $hour < 24; ++$hour ) {
			$current = (float) ( $existing[ $hour ] ?? 0 );
			$value   = (float) ( $next[ $hour ] ?? 0 );
			if ( $value > $current ) {
				$existing[ $hour ] = $value;
			}
		}

		return $existing;
	}
}
