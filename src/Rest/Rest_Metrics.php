<?php
/**
 * REST: health metrics and sync.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Rest;

use ForWP\Health\Database\Sample_Repository;
use ForWP\Health\Sync\Metric_Registry;
use ForWP\Health\Sync\Sync_Service;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Metrics read + manual sync for the current user.
 */
final class Rest_Metrics {

	private const NAMESPACE = 'forwp-health/v1';

	/**
	 * Register REST hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/metrics',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_metrics' ),
				'permission_callback' => array( self::class, 'can_access_own_data' ),
				'args'                => array(
					'from'  => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'    => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'group' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/metrics/catalog',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_catalog' ),
				'permission_callback' => array( self::class, 'can_access_own_data' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sync',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_sync_status' ),
					'permission_callback' => array( self::class, 'can_access_own_data' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'run_sync' ),
					'permission_callback' => array( self::class, 'can_access_own_data' ),
					'args'                => array(
						'days' => array(
							'type'              => 'integer',
							'required'          => false,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * Logged-in users read their own health data.
	 */
	public static function can_access_own_data(): bool {
		return is_user_logged_in();
	}

	/**
	 * GET /metrics — samples for current user.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function get_metrics( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();
		$from    = self::sanitize_date( (string) $request->get_param( 'from' ), gmdate( 'Y-m-d', strtotime( '-30 days' ) ) );
		$to      = self::sanitize_date( (string) $request->get_param( 'to' ), gmdate( 'Y-m-d' ) );
		$group   = sanitize_key( (string) $request->get_param( 'group' ) );

		$repo    = new Sample_Repository();
		$samples = $repo->query( $user_id, null, $from, $to );

		if ( '' !== $group ) {
			$samples = array_values(
				array_filter(
					$samples,
					static function ( array $row ) use ( $group ): bool {
						return $group === (string) ( $row['metric_group'] ?? '' );
					}
				)
			);
		}

		$status = ( new Sync_Service() )->get_status( $user_id );

		return new WP_REST_Response(
			array(
				'user_id' => $user_id,
				'from'    => $from,
				'to'      => $to,
				'group'   => $group,
				'groups'  => Metric_Registry::groups(),
				'catalog' => Metric_Registry::catalog_rows(),
				'samples' => $samples,
				'sync'    => $status,
			),
			200
		);
	}

	/**
	 * GET /metrics/catalog — metric taxonomy for blocks and admin.
	 */
	public static function get_catalog(): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'groups'  => Metric_Registry::groups(),
				'metrics' => Metric_Registry::catalog_rows(),
			),
			200
		);
	}

	/**
	 * GET /sync — sync status for current user.
	 */
	public static function get_sync_status(): WP_REST_Response {
		return new WP_REST_Response( ( new Sync_Service() )->get_status( get_current_user_id() ), 200 );
	}

	/**
	 * POST /sync — pull Fitness data for current user.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function run_sync( WP_REST_Request $request ): WP_REST_Response {
		$days   = (int) $request->get_param( 'days' );
		$days   = $days > 0 ? $days : Sync_Service::DEFAULT_DAYS;
		$result = ( new Sync_Service() )->sync_user( get_current_user_id(), $days );

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * @param string $value        Input date.
	 * @param string $default_date Fallback Y-m-d.
	 */
	private static function sanitize_date( string $value, string $default_date ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return $default_date;
		}

		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value );

		return ( $dt instanceof \DateTimeImmutable ) ? $dt->format( 'Y-m-d' ) : $default_date;
	}
}
