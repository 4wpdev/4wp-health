<?php
/**
 * Shared period picker markup (dashboard widgets + customer-picker block).
 *
 * @package ForWP\Health
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="forwp-health-controls-field">
	<label><?php esc_html_e( 'Period', '4wp-health' ); ?></label>
	<select data-forwp-health-period-select>
		<option value="1"><?php esc_html_e( 'Today', '4wp-health' ); ?></option>
		<option value="7"><?php esc_html_e( 'Last 7 days', '4wp-health' ); ?></option>
		<option value="14"><?php esc_html_e( 'Last 14 days', '4wp-health' ); ?></option>
		<option value="30"><?php esc_html_e( 'Last 30 days', '4wp-health' ); ?></option>
		<option value="custom"><?php esc_html_e( 'Custom range', '4wp-health' ); ?></option>
	</select>
</div>
<div
	class="forwp-health-controls-field forwp-health-controls-custom-range"
	data-forwp-health-custom-range
	hidden
>
	<label><?php esc_html_e( 'From', '4wp-health' ); ?></label>
	<input
		type="date"
		data-forwp-health-date-from
	/>
	<label><?php esc_html_e( 'To', '4wp-health' ); ?></label>
	<input
		type="date"
		data-forwp-health-date-to
	/>
	<button type="button" class="button button-secondary" data-forwp-health-date-apply>
		<?php esc_html_e( 'Apply', '4wp-health' ); ?>
	</button>
</div>
