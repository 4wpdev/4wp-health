<?php
/**
 * Plugin Name:       4WP Health
 * Plugin URI:        https://4wp.dev/
 * Description:       Connect health data providers (Google Health / Fitness API first). OAuth per user, REST API, charts and trainer sharing planned.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Tested up to:      7.0
 * Requires PHP:      7.4
 * Author:            4wpdev
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       4wp-health
 *
 * @package ForWP\Health
 */

defined( 'ABSPATH' ) || exit;

define( 'FORWP_HEALTH_VERSION', '0.4.0' );
define( 'FORWP_HEALTH_FILE', __FILE__ );
define( 'FORWP_HEALTH_PATH', plugin_dir_path( __FILE__ ) );
define( 'FORWP_HEALTH_URL', plugin_dir_url( __FILE__ ) );

if ( file_exists( FORWP_HEALTH_PATH . 'vendor/autoload.php' ) ) {
	require_once FORWP_HEALTH_PATH . 'vendor/autoload.php';
} else {
	require_once FORWP_HEALTH_PATH . 'src/Autoload.php';
	ForWP\Health\Autoload::register();
}

ForWP\Health\Plugin::instance()->boot();

register_activation_hook(
	FORWP_HEALTH_FILE,
	static function (): void {
		ForWP\Health\Database\Schema::activate();
	}
);
