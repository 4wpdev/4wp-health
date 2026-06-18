<?php
/**
 * Shared dynamic block render shell.
 *
 * @package ForWP\Health
 *
 * @var array    $attributes Block attributes.
 * @var string   $metric     Metric slug for data-forwp-health-metric.
 * @var string   $class_name Extra BEM class on wrapper.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template vars from render.php includes.

$days    = isset( $attributes['days'] ) ? max( 1, min( 90, (int) $attributes['days'] ) ) : 7;
$user_id = isset( $attributes['userId'] ) ? absint( $attributes['userId'] ) : 0;

$wrapper_class = 'forwp-health-block-chart wp-block-forwp-health-' . sanitize_html_class( (string) $metric );
if ( ! empty( $class_name ) ) {
	$wrapper_class .= ' ' . sanitize_html_class( (string) $class_name );
}
?>
<div
	class="<?php echo esc_attr( $wrapper_class ); ?>"
	data-forwp-health-block="1"
>
	<div
		class="forwp-health-chart-root"
		data-forwp-health-metric="<?php echo esc_attr( (string) $metric ); ?>"
		data-forwp-health-days="<?php echo esc_attr( (string) $days ); ?>"
		<?php if ( $user_id > 0 ) : ?>
			data-forwp-health-user-id="<?php echo esc_attr( (string) $user_id ); ?>"
		<?php endif; ?>
	></div>
</div>
