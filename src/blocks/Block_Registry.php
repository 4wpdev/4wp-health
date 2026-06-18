<?php
/**
 * Register Gutenberg blocks from built assets.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Block types under build/blocks/*.
 */
final class Block_Registry {

	private const BLOCKS = array(
		'steps',
		'distance',
		'calories',
		'exercise-days',
		'customer-picker',
	);

	/**
	 * Hook block registration and script config.
	 */
	public static function boot(): void {
		add_action( 'init', array( self::class, 'register_blocks' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'localize_editor' ), 20 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'localize_frontend' ), 20 );
	}

	/**
	 * Register each build/blocks/{slug} package.
	 */
	public static function register_blocks(): void {
		foreach ( self::BLOCKS as $slug ) {
			$dir = FORWP_HEALTH_PATH . 'build/blocks/' . $slug;
			if ( is_readable( $dir . '/block.json' ) ) {
				register_block_type( $dir );
			}
		}
	}

	/**
	 * Editor: REST config for chart previews.
	 */
	public static function localize_editor(): void {
		self::print_config_script();
	}

	/**
	 * Frontend: config for block viewScript handles.
	 */
	public static function localize_frontend(): void {
		if ( is_admin() ) {
			return;
		}

		self::print_config_script();
	}

	/**
	 * Inline config once per request (block scripts depend on it).
	 */
	private static function print_config_script(): void {
		static $done = false;
		if ( $done ) {
			return;
		}

		$config = \ForWP\Health\Admin\Chart_Assets::js_config();
		wp_register_script( 'forwp-health-charts-config', '', array(), FORWP_HEALTH_VERSION, true );
		wp_enqueue_script( 'forwp-health-charts-config' );
		wp_add_inline_script(
			'forwp-health-charts-config',
			'window.forwpHealthCharts = ' . wp_json_encode( $config ) . ';',
			'before'
		);
		$done = true;
	}
}
