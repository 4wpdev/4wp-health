<?php
/**
 * Google Health — Fitness API (Google Fit / Health Connect sync).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Providers;

use ForWP\Health\Auth\Credentials_Store;
use ForWP\Health\Auth\User_Token_Store;
use ForWP\Health\Contracts\Health_Provider_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * First live provider: Google OAuth + Fitness REST (read scopes).
 */
final class Google_Health_Provider implements Health_Provider_Interface {

	public const SLUG = 'google_health';

	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return self::SLUG;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Google Health', '4wp-health' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_implemented(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_ready(): bool {
		return ( new Credentials_Store() )->has_credentials();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_user_connected( int $user_id ): bool {
		return ( new User_Token_Store() )->is_connected( $user_id );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_oauth_scopes(): array {
		return array(
			'https://www.googleapis.com/auth/userinfo.email',
			'https://www.googleapis.com/auth/fitness.activity.read',
			'https://www.googleapis.com/auth/fitness.location.read',
			'https://www.googleapis.com/auth/fitness.body.read',
			'https://www.googleapis.com/auth/fitness.sleep.read',
			'https://www.googleapis.com/auth/fitness.heart_rate.read',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_status_message( int $user_id ): string {
		if ( ! $this->is_ready() ) {
			return __( 'Add Google OAuth Client ID and Secret in settings (Fitness API enabled).', '4wp-health' );
		}

		if ( $this->is_user_connected( $user_id ) ) {
			return __( 'Connected — activity, location (distance), body, sleep, and heart rate read access granted.', '4wp-health' );
		}

		return __( 'Sign in with Google to share your health data with this site.', '4wp-health' );
	}

	/**
	 * Google Cloud Console links for admin documentation.
	 *
	 * @return array{console: string, fitness: string}
	 */
	public static function get_setup_links(): array {
		return array(
			'console'     => 'https://console.cloud.google.com/',
			'fitness'     => 'https://console.cloud.google.com/apis/library/fitness.googleapis.com',
			'credentials' => 'https://console.cloud.google.com/apis/credentials',
			'oauth_doc'   => 'https://developers.google.com/fitness/introduction',
		);
	}
}
