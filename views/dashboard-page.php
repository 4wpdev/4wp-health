<?php
/**
 * Health dashboard (charts) — same shells as WP Dashboard widgets.
 *
 * @package ForWP\Health
 */

defined( 'ABSPATH' ) || exit;

use ForWP\Health\Admin\Health_Dashboard_Widgets;

$icon_file = FORWP_HEALTH_PATH . 'assets/icon-health.svg';
$icon_svg  = is_readable( $icon_file ) ? file_get_contents( $icon_file ) : '';
?>
<div class="wrap forwp-health-admin-shell forwp-health-dashboard-wrap">
	<h1 class="forwp-health-admin-heading">
		<?php if ( is_string( $icon_svg ) && '' !== $icon_svg ) : ?>
			<span class="forwp-health-admin-heading__icon" aria-hidden="true"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG asset ?></span>
		<?php endif; ?>
		<?php esc_html_e( 'Dashboard', '4wp-health' ); ?>
	</h1>
	<p class="forwp-health-admin-muted">
		<?php esc_html_e( 'Same charts as WP Dashboard widgets — enable them under Screen Options on the home Dashboard.', '4wp-health' ); ?>
	</p>

	<div id="forwp-health-dashboard-app" class="forwp-health-dashboard-app">
		<div class="forwp-health-dashboard-grid">
			<section class="forwp-health-chart-card forwp-health-chart-card--wide">
				<h2 class="forwp-health-chart-card__title"><?php esc_html_e( 'Customer & period', '4wp-health' ); ?></h2>
				<div class="forwp-health-dashboard-controls">
					<div class="forwp-health-widgets-root forwp-health-dashboard-controls__fields">
						<?php Health_Dashboard_Widgets::render_widget_shell( 'controls' ); ?>
					</div>
					<div class="forwp-health-dashboard-controls__sync" data-forwp-health-sync-button hidden>
						<button type="button" class="button button-primary" id="forwp-health-dashboard-sync-now">
							<?php esc_html_e( 'Sync now', '4wp-health' ); ?>
						</button>
						<span id="forwp-health-dashboard-sync-status" class="screen-reader-text" aria-live="polite"></span>
					</div>
				</div>
			</section>

			<section class="forwp-health-chart-card">
				<h2 class="forwp-health-chart-card__title"><?php esc_html_e( 'Steps', '4wp-health' ); ?></h2>
				<div class="forwp-health-widgets-root">
					<?php Health_Dashboard_Widgets::render_widget_shell( 'steps' ); ?>
				</div>
			</section>

			<section class="forwp-health-chart-card">
				<h2 class="forwp-health-chart-card__title"><?php esc_html_e( 'Distance', '4wp-health' ); ?></h2>
				<div class="forwp-health-widgets-root">
					<?php Health_Dashboard_Widgets::render_widget_shell( 'distance' ); ?>
				</div>
			</section>

			<section class="forwp-health-chart-card">
				<h2 class="forwp-health-chart-card__title"><?php esc_html_e( 'Calories burned', '4wp-health' ); ?></h2>
				<div class="forwp-health-widgets-root">
					<?php Health_Dashboard_Widgets::render_widget_shell( 'calories' ); ?>
				</div>
			</section>

			<section class="forwp-health-chart-card">
				<h2 class="forwp-health-chart-card__title"><?php esc_html_e( 'Exercise days', '4wp-health' ); ?></h2>
				<div class="forwp-health-widgets-root">
					<?php Health_Dashboard_Widgets::render_widget_shell( 'exercise-days' ); ?>
				</div>
			</section>
		</div>
	</div>
</div>
