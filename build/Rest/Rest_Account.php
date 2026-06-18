<?php
/**
 * REST: per-user account preferences (day timezone).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Rest;

use ForWP\Health\Sync\Day_Timezone;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Current user health account settings.
 */
final class Rest_Account {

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
			'/account',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_account' ),
					'permission_callback' => array( self::class, 'can_access' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'update_account' ),
					'permission_callback' => array( self::class, 'can_access' ),
				),
			)
		);
	}

	/**
	 * Logged-in users only.
	 */
	public static function can_access(): bool {
		return is_user_logged_in();
	}

	/**
	 * GET /account
	 */
	public static function get_account(): WP_REST_Response {
		$user_id = get_current_user_id();

		return new WP_REST_Response(
			array(
				'day_timezone'         => Day_Timezone::get_stored_public( $user_id ),
				'day_timezone_active'  => Day_Timezone::get_id( $user_id ),
				'day_timezone_choices' => Day_Timezone::choices(),
				'site_timezone'        => function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC',
			),
			200
		);
	}

	/**
	 * POST /account
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function update_account( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		if ( ! array_key_exists( 'day_timezone', $params ) ) {
			return new WP_REST_Response(
				array( 'message' => __( 'Nothing to save.', '4wp-health' ) ),
				200
			);
		}

		$result = Day_Timezone::save( get_current_user_id(), (string) $params['day_timezone'] );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		return new WP_REST_Response(
			array(
				'message'             => __( 'Health day timezone saved. Run Sync to refresh metrics.', '4wp-health' ),
				'day_timezone'        => Day_Timezone::get_stored_public( get_current_user_id() ),
				'day_timezone_active' => Day_Timezone::get_id( get_current_user_id() ),
			),
			200
		);
	}
}
