<?php
/**
 * Health data provider contract.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * One provider = one upstream health API + OAuth scopes.
 */
interface Health_Provider_Interface {

	/**
	 * Stable slug (settings, REST, future blocks).
	 */
	public function get_slug(): string;

	/**
	 * Human-readable name (admin UI).
	 */
	public function get_label(): string;

	/**
	 * False for roadmap stubs.
	 */
	public function is_implemented(): bool;

	/**
	 * True when site OAuth app credentials are configured.
	 */
	public function is_ready(): bool;

	/**
	 * Whether the given WordPress user connected this provider.
	 *
	 * @param int $user_id User ID.
	 */
	public function is_user_connected( int $user_id ): bool;

	/**
	 * OAuth scopes required for read access (space-separated for Google).
	 *
	 * @return string[]
	 */
	public function get_oauth_scopes(): array;

	/**
	 * Short admin status line.
	 *
	 * @param int $user_id Current user for connection context.
	 */
	public function get_status_message( int $user_id ): string;
}
