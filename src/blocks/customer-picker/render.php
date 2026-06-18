<?php
/**
 * Customer picker block render.
 *
 * @package ForWP\Health
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="forwp-health-block-controls wp-block-forwp-health-customer-picker">
	<div
		class="forwp-health-controls-toolbar"
		data-forwp-health-metric="controls"
	>
		<div class="forwp-health-controls-field forwp-health-controls-customer">
			<label><?php esc_html_e( 'Customer', '4wp-health' ); ?></label>
			<select data-forwp-health-customer-select></select>
		</div>
		<?php require FORWP_HEALTH_PATH . 'views/period-controls.php'; ?>
	</div>
</div>
