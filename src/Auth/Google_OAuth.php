<?php
/**
 * Google OAuth 2.0 for Fitness API (Google Health).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Auth;

use ForWP\Health\Admin\Admin_Menu;
use ForWP\Health\Provider_Registry;
use ForWP\Health\Providers\Google_Health_Provider;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Authorization code flow — tokens stored per WordPress user.
 */
final class Google_OAuth {

	private const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

	/**
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * @var User_Token_Store
	 */
	private User_Token_Store $store;

	/**
	 * @var Credentials_Store
	 */
	private Credentials_Store $credentials;

	/**
	 * Singleton accessor.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->store       = new User_Token_Store();
		$this->credentials = new Credentials_Store();
	}

	/**
	 * Register init hook for OAuth callback.
	 */
	public function boot(): void {
		add_action( 'init', array( $this, 'maybe_handle_callback' ), 5 );
	}

	/**
	 * Whether Google OAuth app credentials are configured.
	 */
	public function has_client_config(): bool {
		return $this->credentials->has_credentials();
	}

	/**
	 * Whether the current (or given) user connected Google Health.
	 *
	 * @param int|null $user_id User ID.
	 */
	public function is_connected( ?int $user_id = null ): bool {
		return $this->store->is_connected( $user_id );
	}

	/**
	 * Credentials store for settings REST.
	 */
	public function credentials(): Credentials_Store {
		return $this->credentials;
	}

	/**
	 * Build authorization URL for the current user.
	 *
	 * @return string|WP_Error
	 */
	public function get_auth_url() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'forwp_health_not_logged_in',
				__( 'Sign in to WordPress before connecting Google Health.', '4wp-health' )
			);
		}

		if ( ! $this->has_client_config() ) {
			return new WP_Error(
				'forwp_health_no_client',
				__( 'Save Google OAuth Client ID and Client Secret in settings first.', '4wp-health' )
			);
		}

		$provider = Provider_Registry::get( Google_Health_Provider::SLUG );
		if ( ! $provider instanceof Google_Health_Provider ) {
			return new WP_Error( 'forwp_health_no_provider', __( 'Google Health provider is unavailable.', '4wp-health' ) );
		}

		$state = wp_generate_password( 32, false );
		set_transient(
			$this->pending_state_key( $state ),
			array(
				'user_id'    => get_current_user_id(),
				'return_url' => admin_url( 'admin.php?page=' . Admin_Menu::SETTINGS_SLUG ),
			),
			10 * MINUTE_IN_SECONDS
		);

		$params = array(
			'client_id'     => $this->get_client_id(),
			'redirect_uri'  => $this->get_redirect_uri(),
			'response_type' => 'code',
			'scope'         => implode( ' ', $provider->get_oauth_scopes() ),
			'access_type'   => 'offline',
			'prompt'        => 'consent',
			'state'         => $state,
		);

		return self::AUTH_URL . '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Handle Google OAuth redirect.
	 */
	public function maybe_handle_callback(): void {
		if ( ! $this->is_oauth_callback_request() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		if ( '' !== $error ) {
			$args = array( 'oauth_error' => $error );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET['error_description'] ) ) {
				$args['oauth_message'] = rawurlencode(
					sanitize_text_field( wp_unslash( $_GET['error_description'] ) )
				);
			}
			$this->redirect_settings( $args, $this->consume_pending_return_url() );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';

		if ( '' === $code || '' === $state || ! $this->is_valid_oauth_state( $state ) ) {
			return;
		}

		$pending = get_transient( $this->pending_state_key( $state ) );
		delete_transient( $this->pending_state_key( $state ) );

		if ( ! is_array( $pending ) || empty( $pending['user_id'] ) ) {
			$this->redirect_settings( array( 'oauth_error' => 'invalid_state' ), null );
		}

		$user_id = (int) $pending['user_id'];
		$result  = $this->exchange_code( $code, $user_id );
		if ( is_wp_error( $result ) ) {
			$this->redirect_settings(
				array(
					'oauth_error'   => 'token_exchange',
					'oauth_message' => rawurlencode( $result->get_error_message() ),
				),
				isset( $pending['return_url'] ) ? (string) $pending['return_url'] : null
			);
		}

		$args = array( 'connected' => '1' );
		if ( ( new User_Identity_Store() )->has_email_mismatch( $user_id ) ) {
			$args['email_mismatch'] = '1';
		}

		$this->redirect_settings(
			$args,
			isset( $pending['return_url'] ) ? (string) $pending['return_url'] : null
		);
	}

	/**
	 * Disconnect current user from Google Health.
	 *
	 * @param int|null $user_id User ID.
	 */
	public function disconnect( ?int $user_id = null ): void {
		$this->store->delete( $user_id );
		( new User_Identity_Store() )->delete( $this->resolve_disconnect_user_id( $user_id ) );
	}

	/**
	 * OAuth redirect URI registered in Google Cloud Console.
	 */
	public function get_redirect_uri(): string {
		if ( defined( 'FORWP_HEALTH_OAUTH_REDIRECT_URI' ) && is_string( FORWP_HEALTH_OAUTH_REDIRECT_URI ) ) {
			return FORWP_HEALTH_OAUTH_REDIRECT_URI;
		}

		return ( new OAuth_Redirect_Config() )->get_effective_redirect_uri();
	}

	/**
	 * Google Cloud setup links.
	 *
	 * @return array{console: string, fitness: string}
	 */
	public static function get_setup_links(): array {
		return Google_Health_Provider::get_setup_links();
	}

	/**
	 * Human-readable OAuth error for admin notice.
	 *
	 * @param string $code           Error code.
	 * @param string $custom_message Optional detail.
	 */
	public static function format_admin_error_message( string $code, string $custom_message = '' ): string {
		if ( '' !== $custom_message ) {
			return rawurldecode( $custom_message );
		}

		$messages = array(
			'access_denied'         => __( 'Google authorization was cancelled.', '4wp-health' ),
			'invalid_state'         => __( 'OAuth session expired. Click Connect again.', '4wp-health' ),
			'redirect_uri_mismatch' => __( 'Redirect URI mismatch. Add the URI from settings to Google Cloud Console.', '4wp-health' ),
			'invalid_client'        => __( 'Invalid OAuth client. Verify Client ID and Client Secret.', '4wp-health' ),
			'token_exchange'        => __( 'Could not exchange the authorization code.', '4wp-health' ),
		);

		return $messages[ $code ] ?? __( 'Google authorization failed.', '4wp-health' );
	}

	/**
	 * Get valid access token for user (refresh when expired).
	 *
	 * @param int|null $user_id User ID.
	 * @return string|WP_Error
	 */
	public function get_access_token( ?int $user_id = null ) {
		$tokens = $this->store->get( $user_id );
		if ( ! is_array( $tokens ) || empty( $tokens['refresh_token'] ) ) {
			return new WP_Error( 'forwp_health_not_connected', __( 'Google Health is not connected.', '4wp-health' ) );
		}

		$expires = isset( $tokens['expires_at'] ) ? (int) $tokens['expires_at'] : 0;
		if ( ! empty( $tokens['access_token'] ) && $expires > time() + 60 ) {
			return (string) $tokens['access_token'];
		}

		return $this->refresh_access_token( $tokens, $user_id );
	}

	/**
	 * Exchange authorization code and store tokens.
	 *
	 * @param string $code    Authorization code.
	 * @param int    $user_id WordPress user ID.
	 * @return true|WP_Error
	 */
	private function exchange_code( string $code, int $user_id ) {
		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $this->get_client_id(),
					'client_secret' => $this->get_client_secret(),
					'redirect_uri'  => $this->get_redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		return $this->store_token_response( $response, $user_id );
	}

	/**
	 * @param array<string, mixed> $tokens  Existing tokens.
	 * @param int|null             $user_id User ID.
	 * @return string|WP_Error
	 */
	private function refresh_access_token( array $tokens, ?int $user_id ) {
		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $this->get_client_id(),
					'client_secret' => $this->get_client_secret(),
					'refresh_token' => (string) $tokens['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		$result = $this->store_token_response( $response, $user_id, $tokens );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$updated = $this->store->get( $user_id );

		return is_array( $updated ) && ! empty( $updated['access_token'] )
			? (string) $updated['access_token']
			: new WP_Error( 'forwp_health_token', __( 'Could not refresh access token.', '4wp-health' ) );
	}

	/**
	 * @param array|\WP_Error           $response HTTP response.
	 * @param int                       $user_id  User ID.
	 * @param array<string, mixed>|null $existing Existing token row.
	 * @return true|WP_Error
	 */
	private function store_token_response( $response, int $user_id, ?array $existing = null ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			$message = is_array( $body ) && ! empty( $body['error_description'] )
				? (string) $body['error_description']
				: __( 'Token request failed.', '4wp-health' );

			return new WP_Error( 'forwp_health_token_http', $message );
		}

		$tokens = is_array( $existing ) ? $existing : array();
		if ( ! empty( $body['access_token'] ) ) {
			$tokens['access_token'] = (string) $body['access_token'];
		}
		if ( ! empty( $body['refresh_token'] ) ) {
			$tokens['refresh_token'] = (string) $body['refresh_token'];
		}
		if ( isset( $body['expires_in'] ) ) {
			$tokens['expires_at'] = time() + (int) $body['expires_in'];
		}

		$this->store->save( $tokens, $user_id );

		$this->link_google_account( $user_id, (string) $tokens['access_token'] );

		return true;
	}

	/**
	 * Fetch Google account email and link to WordPress user_id.
	 *
	 * @param int    $user_id      WordPress user ID from OAuth session.
	 * @param string $access_token Valid access token.
	 */
	private function link_google_account( int $user_id, string $access_token ): void {
		$email = $this->fetch_google_email( $access_token );
		if ( '' === $email ) {
			return;
		}

		( new User_Identity_Store() )->link_google( $user_id, $email );
	}

	/**
	 * @param string $access_token OAuth access token.
	 */
	private function fetch_google_email( string $access_token ): string {
		if ( '' === $access_token ) {
			return '';
		}

		$response = wp_remote_get(
			'https://www.googleapis.com/oauth2/v2/userinfo',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) || empty( $body['email'] ) ) {
			return '';
		}

		return sanitize_email( (string) $body['email'] );
	}

	/**
	 * @param int|null $user_id User ID for disconnect.
	 */
	private function resolve_disconnect_user_id( ?int $user_id ): int {
		if ( null !== $user_id && $user_id > 0 ) {
			return $user_id;
		}

		return (int) get_current_user_id();
	}

	/**
	 * OAuth client ID.
	 */
	private function get_client_id(): string {
		return $this->credentials->get_client_id();
	}

	/**
	 * OAuth client secret.
	 */
	private function get_client_secret(): string {
		return $this->credentials->get_client_secret();
	}

	/**
	 * @param string $state OAuth state token.
	 */
	private function pending_state_key( string $state ): string {
		return 'forwp_health_oauth_pending_' . $state;
	}

	/**
	 * @param string $state State from callback.
	 */
	private function is_valid_oauth_state( string $state ): bool {
		return (bool) preg_match( '/^[a-zA-Z0-9]{32}$/', $state );
	}

	/**
	 * Return URL from pending transient.
	 */
	private function consume_pending_return_url(): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		if ( '' === $state ) {
			return null;
		}

		$key     = $this->pending_state_key( $state );
		$pending = get_transient( $key );
		delete_transient( $key );

		if ( ! is_array( $pending ) || empty( $pending['return_url'] ) ) {
			return null;
		}

		return (string) $pending['return_url'];
	}

	/**
	 * @param array<string, string> $args       Query args.
	 * @param string|null           $return_url Redirect target.
	 */
	private function redirect_settings( array $args, ?string $return_url = null ): void {
		$base = is_string( $return_url ) && '' !== $return_url
			? remove_query_arg( array( 'connected', 'oauth_error', 'oauth_message' ), $return_url )
			: admin_url( 'admin.php?page=' . Admin_Menu::SETTINGS_SLUG );

		wp_safe_redirect( add_query_arg( $args, $base ) );
		exit;
	}

	/**
	 * Whether current request is the OAuth callback page.
	 */
	private function is_oauth_callback_request(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['page'] ) || 'forwp-health-oauth' !== $_GET['page'] ) {
			return false;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '';

		return false !== strpos( $uri, 'wp-admin/admin.php' );
	}
}
