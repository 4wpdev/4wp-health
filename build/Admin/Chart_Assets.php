<?php
/**
 * Shared script config for charts (REST, i18n).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Localize forwpHealthCharts for dashboard widgets and blocks.
 */
final class Chart_Assets {

	/**
	 * REST + strings payload for JS clients.
	 *
	 * @return array<string, mixed>
	 */
	public static function js_config(): array {
		$rest_path = wp_parse_url( rest_url( 'forwp-health/v1/' ), PHP_URL_PATH );
		if ( ! is_string( $rest_path ) || '' === $rest_path ) {
			$rest_path = '/wp-json/forwp-health/v1/';
		}

		return array(
			'restUrl'       => rest_url( 'forwp-health/v1/' ),
			'restPath'      => trailingslashit( $rest_path ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'currentUserId' => get_current_user_id(),
			'canSelectAll'  => current_user_can( 'list_users' ),
			'defaultDays'   => 7,
			'strings'       => array(
				'loading'         => __( 'Loading…', '4wp-health' ),
				'empty'           => __( 'No synced data yet. Connect Google Health and run Sync.', '4wp-health' ),
				'error'           => __( 'Could not load health data.', '4wp-health' ),
				'today'           => __( 'Today', '4wp-health' ),
				'goal'            => __( 'Goal', '4wp-health' ),
				'day'             => __( 'day', '4wp-health' ),
				'steps'           => __( 'Steps', '4wp-health' ),
				'distance'        => __( 'Distance', '4wp-health' ),
				'calories'        => __( 'Calories burned', '4wp-health' ),
				'exerciseDays'    => __( 'Exercise days', '4wp-health' ),
				'km'              => __( 'km', '4wp-health' ),
				'm'               => __( 'm', '4wp-health' ),
				'kcal'            => __( 'kcal', '4wp-health' ),
				'syncRunning'     => __( 'Syncing from Google Fitness…', '4wp-health' ),
				'syncNeedConnect' => __( 'Connect Google Health to sync your data.', '4wp-health' ),
				'syncDone'        => __( 'Sync complete.', '4wp-health' ),
				'syncFailed'      => __( 'Sync failed.', '4wp-health' ),
			),
		);
	}

	/**
	 * Built dashboard-widgets bundle exists.
	 */
	public static function has_built_scripts(): bool {
		return is_readable( FORWP_HEALTH_PATH . 'build/dashboard-widgets/index.asset.php' );
	}

	/**
	 * Enqueue dashboard-widgets bundle + inline config.
	 */
	public static function enqueue_dashboard_widgets(): void {
		if ( ! self::has_built_scripts() ) {
			return;
		}

		$asset_file = FORWP_HEALTH_PATH . 'build/dashboard-widgets/index.asset.php';
		$asset      = require $asset_file;

		wp_enqueue_style(
			'forwp-health-charts',
			FORWP_HEALTH_URL . 'build/dashboard-widgets/index.css',
			array(),
			$asset['version']
		);

		wp_enqueue_script(
			'forwp-health-dashboard-widgets',
			FORWP_HEALTH_URL . 'build/dashboard-widgets/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_add_inline_script(
			'forwp-health-dashboard-widgets',
			'window.forwpHealthCharts = ' . wp_json_encode( self::js_config() ) . ';',
			'before'
		);
	}
}
