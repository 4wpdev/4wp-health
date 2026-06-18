<?php
/**
 * Health dashboard admin screen.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Renders customer dashboard with charts.
 */
final class Dashboard_Admin {

	/**
	 * Render dashboard page.
	 */
	public static function render(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', '4wp-health' ) );
		}

		require FORWP_HEALTH_PATH . 'views/dashboard-page.php';
	}
}
