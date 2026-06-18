<?php
/**
 * Roadmap provider stub.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Providers;

use ForWP\Health\Contracts\Health_Provider_Interface;

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder row in admin until integration ships.
 */
final class Placeholder_Provider implements Health_Provider_Interface {

	/**
	 * @var string
	 */
	private string $slug;

	/**
	 * @var string
	 */
	private string $label;

	/**
	 * @var string
	 */
	private string $roadmap;

	/**
	 * @param string $slug    Provider slug.
	 * @param string $label   Display name.
	 * @param string $roadmap Status copy.
	 */
	public function __construct( string $slug, string $label, string $roadmap ) {
		$this->slug    = sanitize_key( $slug );
		$this->label   = $label;
		$this->roadmap = $roadmap;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return $this->slug;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return $this->label;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_implemented(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_ready(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_user_connected( int $user_id ): bool {
		unset( $user_id );

		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_oauth_scopes(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_status_message( int $user_id ): string {
		unset( $user_id );

		return $this->roadmap;
	}
}
