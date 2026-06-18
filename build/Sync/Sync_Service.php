<?php
/**
 * Pull Google Fitness data into the samples table.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

use ForWP\Health\Auth\Google_OAuth;
use ForWP\Health\Auth\User_Identity_Store;
use ForWP\Health\Auth\User_Token_Store;
use ForWP\Health\Database\Sample_Repository;
use ForWP\Health\Sync\Day_Timezone;
use ForWP\Health\Providers\Google\Google_Fitness_Client;
use ForWP\Health\Providers\Google_Health_Provider;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Sync orchestrator for one WordPress user.
 */
final class Sync_Service {

	public const DEFAULT_DAYS = 30;

	/**
	 * @var Sample_Repository
	 */
	private Sample_Repository $repository;

	/**
	 * @var Google_Fitness_Client
	 */
	private Google_Fitness_Client $client;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new Sample_Repository();
		$this->client     = new Google_Fitness_Client();
	}

	/**
	 * Sync Fitness metrics for a WordPress user.
	 *
	 * @param int|null $user_id WordPress user ID; defaults to current user.
	 * @param int      $days    Number of days to pull (including today).
	 * @return array<string, mixed>|WP_Error
	 */
	public function sync_user( ?int $user_id = null, int $days = self::DEFAULT_DAYS ) {
		$user_id = $this->resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return new WP_Error( 'forwp_health_no_user', __( 'Sign in to sync health data.', '4wp-health' ) );
		}

		if ( ! ( new User_Token_Store() )->is_connected( $user_id ) ) {
			return new WP_Error( 'forwp_health_not_connected', __( 'Connect Google Health before syncing.', '4wp-health' ) );
		}

		$token = Google_OAuth::instance()->get_access_token( $user_id );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$days                      = max( 1, min( 90, $days ) );
		list( $start_ms, $end_ms ) = Day_Timezone::window_millis( $days, $user_id );

		$provider = Google_Health_Provider::SLUG;
		$inserted = 0;
		$errors   = array();

		foreach ( Metric_Definitions::all() as $definition ) {
			$rows = $this->fetch_definition_rows( $token, $definition, $start_ms, $end_ms, $user_id );

			if ( is_wp_error( $rows ) ) {
				$data_type = (string) ( $definition['data_type'] ?? '' );
				$errors[]  = $data_type . ': ' . $rows->get_error_message();
				continue;
			}

			foreach ( $rows as $row ) {
				$this->repository->upsert(
					$user_id,
					$provider,
					(string) $definition['metric_key'],
					(string) $row['bucket_date'],
					(string) $row['bucket_start'],
					(string) $row['bucket_end'],
					(string) $row['recorded_at'],
					(float) $row['value'],
					(string) $definition['unit'],
					(string) $definition['data_type']
				);
				++$inserted;
			}
		}

		update_user_meta( $user_id, 'forwp_health_last_sync_at', gmdate( 'c' ) );
		update_user_meta( $user_id, 'forwp_health_last_sync_count', $inserted );

		$summary = $this->repository->get_summary( $user_id );

		return array(
			'user_id'        => $user_id,
			'google_email'   => ( new User_Identity_Store() )->get_google_email( $user_id ),
			'inserted'       => $inserted,
			'days'           => $days,
			'errors'         => $errors,
			'last_synced_at' => $summary['last_synced_at'],
			'sample_count'   => $summary['count'],
			'metrics'        => $summary['metrics'],
			'message'        => self::build_sync_message( $inserted, $errors ),
		);
	}

	/**
	 * User-facing sync result message.
	 *
	 * @param int      $inserted Stored rows.
	 * @param string[] $errors   Per-metric API errors.
	 */
	private static function build_sync_message( int $inserted, array $errors ): string {
		if ( empty( $errors ) ) {
			return sprintf(
				/* translators: %d: number of stored sample rows */
				__( 'Synced %d sample row(s) from Google Fitness.', '4wp-health' ),
				$inserted
			);
		}

		$message = sprintf(
			/* translators: 1: stored rows, 2: error count */
			__( 'Stored %1$d row(s); %2$d metric request(s) had errors.', '4wp-health' ),
			$inserted,
			count( $errors )
		);

		if ( $inserted <= 0 && ! empty( $errors[0] ) ) {
			$message .= ' ' . $errors[0];
		}

		return $message;
	}

	/**
	 * Sync status for REST/admin.
	 *
	 * @param int|null $user_id WordPress user ID.
	 * @return array<string, mixed>
	 */
	public function get_status( ?int $user_id = null ): array {
		$user_id  = $this->resolve_user_id( $user_id );
		$identity = new User_Identity_Store();
		$summary  = $user_id > 0 ? $this->repository->get_summary( $user_id ) : array(
			'count'          => 0,
			'last_synced_at' => '',
			'metrics'        => array(),
		);

		return array(
			'user_id'         => $user_id,
			'connected'       => $user_id > 0 && ( new User_Token_Store() )->is_connected( $user_id ),
			'google_email'    => $user_id > 0 ? $identity->get_google_email( $user_id ) : '',
			'email_mismatch'  => $user_id > 0 && $identity->has_email_mismatch( $user_id ),
			'last_sync_at'    => $user_id > 0 ? (string) get_user_meta( $user_id, 'forwp_health_last_sync_at', true ) : '',
			'last_sync_count' => $user_id > 0 ? (int) get_user_meta( $user_id, 'forwp_health_last_sync_count', true ) : 0,
			'sample_count'    => (int) ( $summary['count'] ?? 0 ),
			'last_synced_at'  => (string) ( $summary['last_synced_at'] ?? '' ),
			'metrics'         => $summary['metrics'] ?? array(),
		);
	}

	/**
	 * @param string               $token     Access token.
	 * @param array<string, mixed> $definition Metric definition.
	 * @param int                  $start_ms  Start millis.
	 * @param int                  $end_ms    End millis.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	private function fetch_definition_rows( string $token, array $definition, int $start_ms, int $end_ms, int $user_id ) {
		$attempts   = self::build_fetch_attempts( $definition );
		$merged     = array();
		$last_error = null;

		foreach ( $attempts as $attempt ) {
			$response = $this->client->aggregate_daily( $token, $attempt, $start_ms, $end_ms, $user_id );
			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				continue;
			}

			$rows   = Metric_Definitions::parse_buckets( $response, $definition, $user_id );
			$merged = self::merge_day_rows( $merged, $rows, 'max' );
		}

		if ( ! empty( $merged ) ) {
			return array_values( $merged );
		}

		return $last_error instanceof WP_Error ? $last_error : array();
	}

	/**
	 * Build distinct aggregate attempts (primary source, fallback source, data type).
	 *
	 * @param array<string, mixed> $definition Metric definition.
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_fetch_attempts( array $definition ): array {
		$attempts = array();
		$seen     = array();

		$add = static function ( array $attempt ) use ( &$attempts, &$seen ): void {
			$key = wp_json_encode(
				array(
					'aggregate_source_id' => (string) ( $attempt['aggregate_source_id'] ?? '' ),
					'data_type'           => (string) ( $attempt['data_type'] ?? '' ),
				)
			);
			if ( ! is_string( $key ) || isset( $seen[ $key ] ) ) {
				return;
			}

			$seen[ $key ] = true;
			$attempts[]   = $attempt;
		};

		$add( $definition );

		if ( ! empty( $definition['fallback_aggregate_source_id'] ) ) {
			$fallback                        = $definition;
			$fallback['aggregate_source_id'] = (string) $definition['fallback_aggregate_source_id'];
			unset( $fallback['fallback_aggregate_source_id'] );
			$add( $fallback );
		}

		if ( ! empty( $definition['aggregate_source_id'] ) || ! empty( $definition['fallback_aggregate_source_id'] ) ) {
			$datatype = $definition;
			unset( $datatype['aggregate_source_id'], $datatype['fallback_aggregate_source_id'] );
			$add( $datatype );
		}

		return $attempts;
	}

	/**
	 * Merge parsed rows by bucket_date (pick best value per day across sources).
	 *
	 * @param array<string, array<string, mixed>> $existing Rows keyed by bucket_date.
	 * @param array<int, array<string, mixed>>    $rows     New rows.
	 * @param string                              $roll_up  max|sum.
	 * @return array<string, array<string, mixed>>
	 */
	private static function merge_day_rows( array $existing, array $rows, string $roll_up ): array {
		foreach ( $rows as $row ) {
			$day = (string) ( $row['bucket_date'] ?? '' );
			if ( '' === $day ) {
				continue;
			}

			if ( ! isset( $existing[ $day ] ) ) {
				$existing[ $day ] = $row;
				continue;
			}

			$current = (float) ( $existing[ $day ]['value'] ?? 0 );
			$next    = (float) ( $row['value'] ?? 0 );

			if ( 'sum' === $roll_up ) {
				$existing[ $day ]['value'] = $current + $next;
			} elseif ( $next > $current ) {
				$existing[ $day ] = $row;
			}

			if ( strcmp( (string) $row['recorded_at'], (string) $existing[ $day ]['recorded_at'] ) > 0 ) {
				$existing[ $day ]['recorded_at'] = $row['recorded_at'];
				$existing[ $day ]['bucket_end']  = $row['bucket_end'];
			}
		}

		return $existing;
	}

	/**
	 * @param int|null $user_id User ID.
	 */
	private function resolve_user_id( ?int $user_id ): int {
		if ( null !== $user_id && $user_id > 0 ) {
			return $user_id;
		}

		return (int) get_current_user_id();
	}
}
