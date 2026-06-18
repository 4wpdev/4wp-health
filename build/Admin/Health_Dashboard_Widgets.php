<?php
/**
 * Native WP Dashboard widgets (Screen Options, drag-and-drop).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Health metric widgets on wp-admin/index.php.
 */
final class Health_Dashboard_Widgets {

	private const WIDGETS = array(
		'forwp_health_controls' => array(
			'title'  => 'Customer',
			'metric' => 'controls',
		),
		'forwp_health_steps'    => array(
			'title'  => 'Steps',
			'metric' => 'steps',
		),
		'forwp_health_distance' => array(
			'title'  => 'Distance',
			'metric' => 'distance',
		),
		'forwp_health_calories' => array(
			'title'  => 'Calories burned',
			'metric' => 'calories',
		),
		'forwp_health_exercise' => array(
			'title'  => 'Exercise days',
			'metric' => 'exercise-days',
		),
	);

	/**
	 * Boot hooks.
	 */
	public static function boot(): void {
		add_action( 'wp_dashboard_setup', array( self::class, 'register_widgets' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
	}

	/**
	 * Register dashboard widgets when user can read health data.
	 */
	public static function register_widgets(): void {
		if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			return;
		}

		foreach ( self::WIDGETS as $id => $widget ) {
			wp_add_dashboard_widget(
				$id,
				sprintf(
					/* translators: %s: widget label (Steps, Distance, etc.) */
					__( '4WP Health — %s', '4wp-health' ),
					__( $widget['title'], '4wp-health' ) // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
				),
				static function () use ( $widget ): void {
					self::render_widget_shell( (string) $widget['metric'] );
				}
			);
		}

		self::move_controls_first();
	}

	/**
	 * Enqueue shared chart bundle on main dashboard.
	 *
	 * @param string $hook_suffix Current screen.
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( 'index.php' !== $hook_suffix ) {
			return;
		}

		Chart_Assets::enqueue_dashboard_widgets();
	}

	/**
	 * Put customer controls widget at top of normal column.
	 */
	private static function move_controls_first(): void {
		global $wp_meta_boxes;

		if ( ! isset( $wp_meta_boxes['dashboard']['normal']['core']['forwp_health_controls'] ) ) {
			return;
		}

		$widget = $wp_meta_boxes['dashboard']['normal']['core']['forwp_health_controls'];
		unset( $wp_meta_boxes['dashboard']['normal']['core']['forwp_health_controls'] );
		$wp_meta_boxes['dashboard']['normal']['core'] = array_merge(
			array( 'forwp_health_controls' => $widget ),
			$wp_meta_boxes['dashboard']['normal']['core']
		);
	}

	/**
	 * Empty shell hydrated by dashboard-widgets.js.
	 *
	 * @param string $metric Metric key or controls.
	 */
	public static function render_widget_shell( string $metric ): void {
		echo '<div class="forwp-health-widgets-root">';

		if ( 'controls' === $metric ) {
			?>
			<div class="forwp-health-controls-toolbar" data-forwp-health-metric="controls">
				<div class="forwp-health-controls-field forwp-health-controls-customer">
					<label><?php esc_html_e( 'Customer', '4wp-health' ); ?></label>
					<select data-forwp-health-customer-select></select>
				</div>
				<?php require FORWP_HEALTH_PATH . 'views/period-controls.php'; ?>
			</div>
			<?php
		} else {
			printf(
				'<div class="forwp-health-chart-root" data-forwp-health-metric="%s"></div>',
				esc_attr( $metric )
			);
		}

		echo '</div>';
	}
}
