<?php
/**
 * Per-user encrypted OAuth tokens.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Auth;

defined( 'ABSPATH' ) || exit;

/**
 * Stores Google tokens in user meta (health data is per person).
 */
final class User_Token_Store {

	public const META_KEY = 'forwp_health_google_tokens_enc';

	/**
	 * Get tokens for a user.
	 *
	 * @param int|null $user_id User ID; defaults to current user.
	 * @return array<string, mixed>|null
	 */
	public function get( ?int $user_id = null ): ?array {
		$user_id = $this->resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return null;
		}

		$stored = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_string( $stored ) || '' === $stored ) {
			return null;
		}

		$json = Crypto::decrypt( $stored );
		if ( ! is_string( $json ) ) {
			return null;
		}

		$data = json_decode( $json, true );

		return is_array( $data ) ? $data : null;
	}

	/**
	 * Save tokens for a user.
	 *
	 * @param array<string, mixed> $tokens  Token payload.
	 * @param int|null             $user_id User ID; defaults to current user.
	 */
	public function save( array $tokens, ?int $user_id = null ): void {
		$user_id = $this->resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return;
		}

		$json = wp_json_encode( $tokens );
		if ( ! is_string( $json ) ) {
			return;
		}

		update_user_meta( $user_id, self::META_KEY, Crypto::encrypt( $json ) );
	}

	/**
	 * Remove stored tokens for a user.
	 *
	 * @param int|null $user_id User ID; defaults to current user.
	 */
	public function delete( ?int $user_id = null ): void {
		$user_id = $this->resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return;
		}

		delete_user_meta( $user_id, self::META_KEY );
	}

	/**
	 * Whether the user has a refresh token.
	 *
	 * @param int|null $user_id User ID; defaults to current user.
	 */
	public function is_connected( ?int $user_id = null ): bool {
		$tokens = $this->get( $user_id );

		return is_array( $tokens ) && ! empty( $tokens['refresh_token'] );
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
