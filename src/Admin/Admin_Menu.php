<?php
/**
 * Admin menu and assets.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers 4WP Health admin screens.
 */
final class Admin_Menu {

	public const MENU_SLUG        = 'forwp-health';
	public const SETTINGS_SLUG    = 'forwp-health-settings';
	public const HEALTH_DATA_SLUG = 'forwp-health-data';

	/**
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Singleton accessor.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Boot hooks.
	 */
	public function boot(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register admin menu pages.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( '4WP Health', '4wp-health' ),
			__( '4WP Health', '4wp-health' ),
			'read',
			self::MENU_SLUG,
			array( Dashboard_Admin::class, 'render' ),
			$this->menu_icon_data_uri(),
			58
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', '4wp-health' ),
			__( 'Dashboard', '4wp-health' ),
			'read',
			self::MENU_SLUG,
			array( Dashboard_Admin::class, 'render' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', '4wp-health' ),
			__( 'Settings', '4wp-health' ),
			'read',
			self::SETTINGS_SLUG,
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Health Data', '4wp-health' ),
			__( 'Health Data', '4wp-health' ),
			'read',
			self::HEALTH_DATA_SLUG,
			array( Health_Data_Admin::class, 'render' )
		);

		add_submenu_page(
			null,
			__( 'Google OAuth', '4wp-health' ),
			__( 'Google OAuth', '4wp-health' ),
			'read',
			'forwp-health-oauth',
			'__return_null'
		);
	}

	/**
	 * Enqueue admin CSS/JS on plugin screens.
	 *
	 * @param string $hook_suffix Current screen hook.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'forwp-health' ) ) {
			return;
		}

		if ( '4wp-health_page_' . self::HEALTH_DATA_SLUG === $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-components' );

		wp_enqueue_style(
			'forwp-health-admin',
			FORWP_HEALTH_URL . 'assets/admin.css',
			array( 'wp-components' ),
			FORWP_HEALTH_VERSION
		);

		$rest_path = wp_parse_url( rest_url( 'forwp-health/v1/' ), PHP_URL_PATH );
		if ( ! is_string( $rest_path ) || '' === $rest_path ) {
			$rest_path = '/wp-json/forwp-health/v1/';
		}

		$inline_config = array(
			'restUrl'  => rest_url( 'forwp-health/v1/' ),
			'restPath' => trailingslashit( $rest_path ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'strings'  => array(
				'saving'                   => __( 'Saving…', '4wp-health' ),
				'saved'                    => __( 'Saved.', '4wp-health' ),
				'connect'                  => __( 'Connect Google Health', '4wp-health' ),
				'disconnect'               => __( 'Disconnect', '4wp-health' ),
				'disconnectQ'              => __( 'Disconnect Google Health for your account?', '4wp-health' ),
				'copyOk'                   => __( 'Redirect URI copied.', '4wp-health' ),
				'copyFail'                 => __( 'Could not copy. Select the URI and copy manually.', '4wp-health' ),
				'connectedYou'             => __( 'Your account is connected to Google Health.', '4wp-health' ),
				'notConnectedYou'          => __( 'Not connected yet. Click Connect and approve access in Google.', '4wp-health' ),
				'needsCredentials'         => __( 'Waiting for administrator to save Google OAuth credentials.', '4wp-health' ),
				'credentialsReady'         => __( 'Credentials saved. You can connect your Google account.', '4wp-health' ),
				'secretHintSaved'          => __( 'A client secret is saved. Enter a new value only to replace it.', '4wp-health' ),
				'secretHintNew'            => __( 'Required on first save.', '4wp-health' ),
				'redirectLockedNeedsCreds' => __( 'Save API credentials below first, then set the loopback redirect and register it in Google Cloud before Connect.', '4wp-health' ),
				'redirectLockedConnected'  => __( 'OAuth redirect is locked while your Google Health account is connected. Disconnect to change it.', '4wp-health' ),
				'syncRunning'              => __( 'Syncing from Google Fitness…', '4wp-health' ),
				'syncNeedConnect'          => __( 'Connect Google Health to sync your data.', '4wp-health' ),
				'metricDate'               => __( 'Date', '4wp-health' ),
				'metricValue'              => __( 'Value', '4wp-health' ),
				'dashboardLoading'         => __( 'Loading dashboard…', '4wp-health' ),
				'dashboardEmpty'           => __( 'No synced data for this customer yet.', '4wp-health' ),
				'dashboardError'           => __( 'Could not load dashboard.', '4wp-health' ),
				'today'                    => __( 'Today', '4wp-health' ),
				'goal'                     => __( 'Goal', '4wp-health' ),
				'steps'                    => __( 'Steps', '4wp-health' ),
				'distance'                 => __( 'Distance', '4wp-health' ),
				'calories'                 => __( 'Calories', '4wp-health' ),
				'exerciseDays'             => __( 'Exercise days', '4wp-health' ),
				'ofGoal'                   => __( 'of goal', '4wp-health' ),
				'km'                       => __( 'km', '4wp-health' ),
				'm'                        => __( 'm', '4wp-health' ),
				'kcal'                     => __( 'kcal', '4wp-health' ),
				'dayTimezoneSaved'         => __( 'Day timezone saved. Run Sync to refresh metrics.', '4wp-health' ),
			),
		);

		if ( 'toplevel_page_' . self::MENU_SLUG === $hook_suffix ) {
			wp_enqueue_style(
				'forwp-health-admin',
				FORWP_HEALTH_URL . 'assets/admin.css',
				array( 'wp-components' ),
				FORWP_HEALTH_VERSION
			);
			Chart_Assets::enqueue_dashboard_widgets();
			return;
		}

		wp_enqueue_script(
			'forwp-health-admin',
			FORWP_HEALTH_URL . 'assets/admin.js',
			array(),
			FORWP_HEALTH_VERSION,
			true
		);

		wp_add_inline_script(
			'forwp-health-admin',
			'window.forwpHealthAdmin = ' . wp_json_encode( $inline_config ) . ';',
			'before'
		);
	}

	/**
	 * Render providers settings shell.
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', '4wp-health' ) );
		}

		$connected      = isset( $_GET['connected'] ) ? sanitize_key( wp_unslash( $_GET['connected'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$email_mismatch = isset( $_GET['email_mismatch'] ) ? sanitize_key( wp_unslash( $_GET['email_mismatch'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$oauth_err      = isset( $_GET['oauth_error'] ) ? sanitize_key( wp_unslash( $_GET['oauth_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$oauth_msg      = isset( $_GET['oauth_message'] ) ? sanitize_text_field( wp_unslash( $_GET['oauth_message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		require FORWP_HEALTH_PATH . 'views/settings-page.php';
	}

	/**
	 * Base64 data URI for wp-admin menu icon.
	 */
	private function menu_icon_data_uri(): string {
		$file = FORWP_HEALTH_PATH . 'assets/icon-health.svg';
		if ( ! is_readable( $file ) ) {
			return 'dashicons-heart';
		}

		$svg = file_get_contents( $file );
		if ( ! is_string( $svg ) || '' === $svg ) {
			return 'dashicons-heart';
		}

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
}
