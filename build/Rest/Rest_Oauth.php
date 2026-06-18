<?php
/**
 * REST: OAuth disconnect.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Rest;

use ForWP\Health\Auth\Google_OAuth;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * OAuth routes.
 */
final class Rest_Oauth {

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
			'/oauth/disconnect',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'disconnect' ),
					'permission_callback' => static function (): bool {
						return is_user_logged_in();
					},
				),
			)
		);
	}

	/**
	 * POST disconnect current user's Google Health tokens.
	 */
	public static function disconnect(): WP_REST_Response {
		Google_OAuth::instance()->disconnect();

		return new WP_REST_Response(
			array( 'message' => __( 'Disconnected from Google Health.', '4wp-health' ) ),
			200
		);
	}
}
