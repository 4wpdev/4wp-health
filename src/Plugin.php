<?php
/**
 * Plugin bootstrap.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health;

use ForWP\Health\Admin\Admin_Menu;
use ForWP\Health\Admin\Health_Dashboard_Widgets;
use ForWP\Health\Auth\Google_OAuth;
use ForWP\Health\Blocks\Block_Registry;
use ForWP\Health\Database\Schema;
use ForWP\Health\Rest\Rest_Account;
use ForWP\Health\Rest\Rest_Dashboard;
use ForWP\Health\Rest\Rest_Metrics;
use ForWP\Health\Rest\Rest_Oauth;
use ForWP\Health\Rest\Rest_Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin singleton.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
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
		Schema::maybe_upgrade();
		Admin_Menu::instance()->boot();
		Health_Dashboard_Widgets::boot();
		Block_Registry::boot();
		Google_OAuth::instance()->boot();
		Rest_Settings::register();
		Rest_Account::register();
		Rest_Oauth::register();
		Rest_Metrics::register();
		Rest_Dashboard::register();
	}
}
