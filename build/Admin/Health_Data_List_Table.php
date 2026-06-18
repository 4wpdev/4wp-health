<?php
/**
 * Admin list table for health samples (Posts-like, author column).
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

use ForWP\Health\Database\Sample_Repository;
use ForWP\Health\Sync\Metric_Registry;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists synced metric rows with WordPress author binding.
 */
final class Health_Data_List_Table extends \WP_List_Table {

	/**
	 * @var int|null Restrict to this user when set.
	 */
	private ?int $user_filter;

	/**
	 * @var string Group filter from query string.
	 */
	private string $group_filter;

	/**
	 * @param int|null $user_filter User ID filter for non-admin views.
	 */
	public function __construct( ?int $user_filter = null ) {
		$this->user_filter = $user_filter;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$this->group_filter = isset( $_GET['metric_group'] ) ? sanitize_key( wp_unslash( $_GET['metric_group'] ) ) : '';

		parent::__construct(
			array(
				'plural'   => 'health-samples',
				'singular' => 'health-sample',
				'ajax'     => false,
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_columns(): array {
		$columns = array(
			'recorded_at'  => __( 'Recorded (UTC)', '4wp-health' ),
			'metric_group' => __( 'Category', '4wp-health' ),
			'metric_key'   => __( 'Metric', '4wp-health' ),
			'value'        => __( 'Value', '4wp-health' ),
			'provider'     => __( 'Provider', '4wp-health' ),
			'synced_at'    => __( 'Synced', '4wp-health' ),
		);

		if ( current_user_can( 'list_users' ) ) {
			return array(
				'recorded_at'  => $columns['recorded_at'],
				'author'       => __( 'Author', '4wp-health' ),
				'metric_group' => $columns['metric_group'],
				'metric_key'   => $columns['metric_key'],
				'value'        => $columns['value'],
				'provider'     => $columns['provider'],
				'synced_at'    => $columns['synced_at'],
			);
		}

		return $columns;
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_primary_column_name(): string {
		return 'recorded_at';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_sortable_columns(): array {
		return array(
			'recorded_at' => array( 'recorded_at', true ),
			'metric_key'  => array( 'metric_key', false ),
		);
	}

	/**
	 * Category filter links (taxonomy-style views).
	 */
	protected function get_views(): array {
		$base_url = admin_url( 'admin.php?page=forwp-health-data' );
		$current  = $this->group_filter;
		$views    = array(
			'all' => sprintf(
				'<a href="%s"%s>%s</a>',
				esc_url( $base_url ),
				'' === $current ? ' class="current"' : '',
				esc_html__( 'All', '4wp-health' )
			),
		);

		foreach ( Metric_Registry::groups() as $slug => $label ) {
			$views[ $slug ] = sprintf(
				'<a href="%s"%s>%s</a>',
				esc_url( add_query_arg( 'metric_group', $slug, $base_url ) ),
				$current === $slug ? ' class="current"' : '',
				esc_html( $label )
			);
		}

		return $views;
	}

	/**
	 * {@inheritDoc}
	 */
	public function prepare_items(): void {
		$per_page = 20;
		$page     = max( 1, $this->get_pagenum() );

		$columns               = $this->get_columns();
		$hidden                = array();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable, $this->get_primary_column_name() );

		$result = ( new Sample_Repository() )->query_admin_list(
			array(
				'user_id'      => $this->user_filter,
				'metric_group' => $this->group_filter,
				'per_page'     => $per_page,
				'page'         => $page,
			)
		);

		$this->items = $result['items'];
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array<string, mixed> $item Row.
	 * @param string               $column_name Column.
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'recorded_at':
				return esc_html( (string) $item['recorded_at'] );
			case 'author':
				return $this->render_author( (int) $item['user_id'] );
			case 'metric_group':
				return esc_html( Metric_Registry::get_group_label( (string) $item['metric_group'] ) );
			case 'metric_key':
				return esc_html( Metric_Registry::get_label( (string) $item['metric_key'] ) );
			case 'value':
				return esc_html( $this->format_value( $item ) );
			case 'provider':
				return esc_html( (string) $item['provider'] );
			case 'synced_at':
				return esc_html( (string) $item['synced_at'] );
			default:
				return '';
		}
	}

	/**
	 * @param int $user_id WordPress user ID.
	 */
	private function render_author( int $user_id ): string {
		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User ) {
			return esc_html( (string) $user_id );
		}

		$edit_link = get_edit_user_link( $user_id );
		$name      = $user->display_name ? $user->display_name : $user->user_login;

		if ( is_string( $edit_link ) && current_user_can( 'edit_users' ) ) {
			return sprintf(
				'<a href="%s">%s</a><br /><span class="description">%s</span>',
				esc_url( $edit_link ),
				esc_html( $name ),
				esc_html( $user->user_email )
			);
		}

		return esc_html( $name );
	}

	/**
	 * @param array<string, mixed> $item Row.
	 */
	private function format_value( array $item ): string {
		$value = (float) $item['value'];
		$unit  = (string) $item['unit'];

		if ( 'm' === $unit && $value >= 1000 ) {
			return round( $value / 1000, 2 ) . ' km';
		}

		return $value . ( $unit ? ' ' . $unit : '' );
	}
}
