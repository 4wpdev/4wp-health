<?php
/**
 * Links WordPress users to upstream provider account emails.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Auth;

defined( 'ABSPATH' ) || exit;

/**
 * Google account email stored per WP user_id (canonical key).
 */
final class User_Identity_Store {

	public const META_GOOGLE_EMAIL   = 'forwp_health_google_email';
	public const META_LINKED_AT      = 'forwp_health_google_linked_at';
	public const META_EMAIL_MISMATCH = 'forwp_health_google_email_mismatch';

	/**
	 * Save Google account email for a WordPress user after OAuth.
	 *
	 * @param int    $user_id      WordPress user ID (from OAuth session).
	 * @param string $google_email Verified Google account email.
	 */
	public function link_google( int $user_id, string $google_email ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		$google_email = sanitize_email( strtolower( trim( $google_email ) ) );
		if ( '' === $google_email ) {
			return;
		}

		update_user_meta( $user_id, self::META_GOOGLE_EMAIL, $google_email );
		update_user_meta( $user_id, self::META_LINKED_AT, gmdate( 'c' ) );

		$wp_user  = get_userdata( $user_id );
		$wp_email = ( $wp_user instanceof \WP_User ) ? strtolower( trim( (string) $wp_user->user_email ) ) : '';
		$mismatch = '' !== $wp_email && $wp_email !== $google_email;
		update_user_meta( $user_id, self::META_EMAIL_MISMATCH, $mismatch ? '1' : '0' );
	}

	/**
	 * Google account email for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 */
	public function get_google_email( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return '';
		}

		return (string) get_user_meta( $user_id, self::META_GOOGLE_EMAIL, true );
	}

	/**
	 * Whether Google email differs from WordPress user_email.
	 *
	 * @param int $user_id WordPress user ID.
	 */
	public function has_email_mismatch( int $user_id ): bool {
		return '1' === get_user_meta( $user_id, self::META_EMAIL_MISMATCH, true );
	}

	/**
	 * Resolve WordPress user ID from Google auth email.
	 *
	 * Prefers users who already linked this Google email; falls back to user_email match.
	 *
	 * @param string $google_email Google account email.
	 */
	public function resolve_user_id_by_email( string $google_email ): int {
		$google_email = sanitize_email( strtolower( trim( $google_email ) ) );
		if ( '' === $google_email ) {
			return 0;
		}

		$by_meta = get_users(
			array(
				'meta_key'   => self::META_GOOGLE_EMAIL,
				'meta_value' => $google_email,
				'number'     => 1,
				'fields'     => 'ID',
			)
		);

		if ( ! empty( $by_meta[0] ) ) {
			return (int) $by_meta[0];
		}

		$user = get_user_by( 'email', $google_email );

		return $user instanceof \WP_User ? (int) $user->ID : 0;
	}

	/**
	 * Remove stored identity (on disconnect).
	 *
	 * @param int $user_id WordPress user ID.
	 */
	public function delete( int $user_id ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		delete_user_meta( $user_id, self::META_GOOGLE_EMAIL );
		delete_user_meta( $user_id, self::META_LINKED_AT );
		delete_user_meta( $user_id, self::META_EMAIL_MISMATCH );
	}
}
