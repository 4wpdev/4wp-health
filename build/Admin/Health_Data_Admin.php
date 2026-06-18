<?php
/**
 * Health Data admin screen (Posts-like list).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Renders synced samples list with author column.
 */
final class Health_Data_Admin {

	/**
	 * Render list table page.
	 */
	public static function render(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', '4wp-health' ) );
		}

		$user_filter = current_user_can( 'list_users' ) ? null : get_current_user_id();

		$table = new Health_Data_List_Table( $user_filter );
		$table->prepare_items();

		$forwp_health_list_table = $table;

		require FORWP_HEALTH_PATH . 'views/health-data-page.php';
	}
}
