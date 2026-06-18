<?php
/**
 * Health Data list (Posts-like admin screen).
 *
 * @package ForWP\Health
 * @var \ForWP\Health\Admin\Health_Data_List_Table $forwp_health_list_table
 */

defined( 'ABSPATH' ) || exit;

$list_table = ( isset( $forwp_health_list_table ) && $forwp_health_list_table instanceof \ForWP\Health\Admin\Health_Data_List_Table )
	? $forwp_health_list_table
	: null;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$metric_group = isset( $_GET['metric_group'] ) ? sanitize_key( wp_unslash( $_GET['metric_group'] ) ) : '';
?>
<div class="wrap forwp-health-data-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Health Data', '4wp-health' ); ?></h1>
	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=forwp-health-settings' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Settings', '4wp-health' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<p class="description">
		<?php esc_html_e( 'Synced fitness samples linked to WordPress users (author). Categories: Activity, Body, Vitals, Recovery.', '4wp-health' ); ?>
	</p>

	<?php if ( $list_table ) : ?>
		<form method="get">
			<input type="hidden" name="page" value="forwp-health-data" />
			<?php if ( '' !== $metric_group ) : ?>
				<input type="hidden" name="metric_group" value="<?php echo esc_attr( $metric_group ); ?>" />
			<?php endif; ?>
			<?php $list_table->views(); ?>
			<?php $list_table->display(); ?>
		</form>
	<?php endif; ?>
</div>
