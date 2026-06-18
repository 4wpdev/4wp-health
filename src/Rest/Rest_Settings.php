<?php
/**
 * REST: settings and provider status.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Rest;

use ForWP\Health\Auth\Google_OAuth;
use ForWP\Health\Sync\Day_Timezone;
use ForWP\Health\Sync\Sync_Service;
use ForWP\Health\Auth\OAuth_Redirect_Config;
use ForWP\Health\Provider_Registry;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Settings routes.
 */
final class Rest_Settings {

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
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_settings' ),
					'permission_callback' => array( self::class, 'can_read' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'update_settings' ),
					'permission_callback' => array( self::class, 'can_manage_credentials' ),
				),
			)
		);
	}

	/**
	 * Any logged-in user may read provider + own connection state.
	 */
	public static function can_read(): bool {
		return is_user_logged_in();
	}

	/**
	 * OAuth app credentials — administrators only.
	 */
	public static function can_manage_credentials(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * GET settings payload.
	 */
	public static function get_settings(): WP_REST_Response {
		$oauth       = Google_OAuth::instance();
		$credentials = $oauth->credentials();
		$redirect    = new OAuth_Redirect_Config();
		$user_id     = get_current_user_id();
		$auth_url    = $oauth->get_auth_url();

		$data = array(
			'providers'                    => Provider_Registry::get_admin_rows( $user_id ),
			'connected'                    => $oauth->is_connected( $user_id ),
			'has_client_config'            => $oauth->has_client_config(),
			'auth_url'                     => is_wp_error( $auth_url ) ? '' : $auth_url,
			'auth_url_error'               => is_wp_error( $auth_url ) ? $auth_url->get_error_message() : '',
			'redirect_uri'                 => $oauth->get_redirect_uri(),
			'oauth_redirect_uri'           => $redirect->get_oauth_redirect_uri(),
			'oauth_redirect_uri_default'   => admin_url( 'admin.php?page=forwp-health-oauth' ),
			'oauth_redirect_uri_suggested' => $redirect->get_suggested_oauth_redirect_uri(),
			'local_dev_redirect_help'      => $redirect->needs_localhost_redirect_help(),
			'oauth_redirect_locked'        => defined( 'FORWP_HEALTH_OAUTH_REDIRECT_URI' ),
			'site_host'                    => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'setup_links'                  => Google_OAuth::get_setup_links(),
			'can_manage_settings'          => current_user_can( 'manage_options' ),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$data['google_client_id']   = $credentials->get_client_id();
			$data['has_client_secret']  = $credentials->has_stored_secret();
			$data['credentials_locked'] = $credentials->is_locked_by_wp_config();
		}

		$data['sync']                 = ( new Sync_Service() )->get_status( $user_id );
		$data['day_timezone']         = Day_Timezone::get_stored_public( $user_id );
		$data['day_timezone_active']  = Day_Timezone::get_id( $user_id );
		$data['day_timezone_choices'] = Day_Timezone::choices();
		$data['site_timezone']        = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC';

		return new WP_REST_Response( $data, 200 );
	}

	/**
	 * POST — save Google OAuth app credentials and/or redirect URI.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function update_settings( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$messages = array();
		$errors   = array();

		if ( array_key_exists( 'google_client_id', $params ) || array_key_exists( 'google_client_secret', $params ) ) {
			$client_id     = isset( $params['google_client_id'] ) ? (string) $params['google_client_id'] : '';
			$client_secret = isset( $params['google_client_secret'] ) ? (string) $params['google_client_secret'] : '';

			$result = Google_OAuth::instance()->credentials()->save( $client_id, $client_secret );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			} else {
				$messages[] = __( 'Google API credentials saved.', '4wp-health' );
			}
		}

		if ( array_key_exists( 'oauth_redirect_uri', $params ) ) {
			( new OAuth_Redirect_Config() )->set_oauth_redirect_uri(
				esc_url_raw( (string) $params['oauth_redirect_uri'] )
			);
			$messages[] = __( 'OAuth redirect URI saved.', '4wp-health' );
		}

		if ( ! empty( $errors ) ) {
			return new WP_REST_Response(
				array( 'message' => implode( ' ', $errors ) ),
				400
			);
		}

		return new WP_REST_Response(
			array(
				'message' => ! empty( $messages )
					? implode( ' ', $messages )
					: __( 'Saved.', '4wp-health' ),
			),
			200
		);
	}
}
