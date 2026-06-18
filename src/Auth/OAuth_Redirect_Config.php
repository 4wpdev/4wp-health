<?php
/**
 * OAuth redirect URI (loopback override for local dev hosts).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Auth;

defined( 'ABSPATH' ) || exit;

/**
 * Custom redirect or default admin callback — mirrors 4WP Drive.
 */
final class OAuth_Redirect_Config {

	public const OAUTH_REDIRECT_OPTION = 'forwp_health_oauth_redirect_uri';

	private const OAUTH_PAGE = 'forwp-health-oauth';

	/**
	 * Saved custom redirect or empty.
	 */
	public function get_oauth_redirect_uri(): string {
		$uri = get_option( self::OAUTH_REDIRECT_OPTION, '' );

		return is_string( $uri ) ? trim( $uri ) : '';
	}

	/**
	 * @param string $uri Redirect URI.
	 */
	public function set_oauth_redirect_uri( string $uri ): void {
		$uri = trim( $uri );
		if ( '' === $uri ) {
			delete_option( self::OAUTH_REDIRECT_OPTION );
			return;
		}
		update_option( self::OAUTH_REDIRECT_OPTION, esc_url_raw( $uri ), false );
	}

	/**
	 * URI sent to Google (override or default admin callback).
	 */
	public function get_effective_redirect_uri(): string {
		$custom = $this->get_oauth_redirect_uri();
		if ( '' !== $custom ) {
			return $custom;
		}

		return admin_url( 'admin.php?page=' . self::OAUTH_PAGE );
	}

	/**
	 * Whether the site host is unlikely to be accepted by Google OAuth.
	 */
	public function needs_localhost_redirect_help(): bool {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}

		if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) ) {
			return false;
		}

		return (bool) preg_match( '/\.(local|localhost|test|invalid)$/i', $host );
	}

	/**
	 * Suggested redirect when the current host is not valid for Google (127.0.0.1 + Local port).
	 */
	public function get_suggested_oauth_redirect_uri(): string {
		if ( ! $this->needs_localhost_redirect_help() ) {
			return '';
		}

		$parts = wp_parse_url( admin_url( 'admin.php?page=' . self::OAUTH_PAGE ) );
		if ( ! is_array( $parts ) ) {
			$parts = array(
				'path'  => '/wp-admin/admin.php',
				'query' => 'page=' . self::OAUTH_PAGE,
			);
		}

		$port = isset( $parts['port'] ) ? (int) $parts['port'] : 0;
		if ( $port <= 0 ) {
			$port = $this->detect_local_http_port();
		}

		$port_suffix = $port > 0 && ! in_array( $port, array( 80, 443 ), true ) ? ':' . $port : '';
		$path        = isset( $parts['path'] ) ? $parts['path'] : '/wp-admin/admin.php';
		$query       = isset( $parts['query'] ) ? '?' . $parts['query'] : '';
		$scheme      = isset( $parts['scheme'] ) && 'https' === $parts['scheme'] ? 'https' : 'http';

		return $scheme . '://127.0.0.1' . $port_suffix . $path . $query;
	}

	/**
	 * Detect non-standard HTTP port (Local serves on 127.0.0.1:PORT).
	 */
	private function detect_local_http_port(): int {
		if ( ! empty( $_SERVER['SERVER_PORT'] ) ) {
			$port = (int) $_SERVER['SERVER_PORT'];
			if ( $port > 0 && ! in_array( $port, array( 80, 443 ), true ) ) {
				return $port;
			}
		}

		$host = isset( $_SERVER['HTTP_HOST'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) )
			: '';
		if ( false !== strpos( $host, ':' ) ) {
			$port = (int) substr( $host, (int) strrpos( $host, ':' ) + 1 );
			if ( $port > 0 ) {
				return $port;
			}
		}

		return 0;
	}
}
