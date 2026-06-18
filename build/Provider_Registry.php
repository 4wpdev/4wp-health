<?php
/**
 * Registered health data providers.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health;

use ForWP\Health\Contracts\Health_Provider_Interface;
use ForWP\Health\Providers\Google_Health_Provider;
use ForWP\Health\Providers\Placeholder_Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Central registry; extend via filter for addons.
 */
final class Provider_Registry {

	/**
	 * Cached provider map.
	 *
	 * @var array<string, Health_Provider_Interface>|null
	 */
	private static ?array $providers = null;

	/**
	 * All providers keyed by slug.
	 *
	 * @return array<string, Health_Provider_Interface>
	 */
	public static function all(): array {
		if ( null !== self::$providers ) {
			return self::$providers;
		}

		$map = array(
			Google_Health_Provider::SLUG => new Google_Health_Provider(),
			'apple_health'               => new Placeholder_Provider(
				'apple_health',
				__( 'Apple Health', '4wp-health' ),
				__( 'Roadmap — requires iOS bridge or aggregator; no web OAuth.', '4wp-health' )
			),
			'health_connect'             => new Placeholder_Provider(
				'health_connect',
				__( 'Health Connect (Android)', '4wp-health' ),
				__( 'Roadmap — Android hub; often synced via Google Fit.', '4wp-health' )
			),
			'strava'                     => new Placeholder_Provider(
				'strava',
				__( 'Strava', '4wp-health' ),
				__( 'Roadmap — activity OAuth.', '4wp-health' )
			),
			'garmin'                     => new Placeholder_Provider(
				'garmin',
				__( 'Garmin', '4wp-health' ),
				__( 'Roadmap — Connect API.', '4wp-health' )
			),
		);

		/**
		 * Filter health provider map.
		 *
		 * @param array<string, Health_Provider_Interface> $map Providers.
		 */
		$filtered        = apply_filters( 'forwp_health_providers', $map );
		self::$providers = is_array( $filtered ) ? $filtered : $map;

		return self::$providers;
	}

	/**
	 * Resolve provider by slug.
	 *
	 * @param string $slug Provider slug.
	 */
	public static function get( string $slug ): ?Health_Provider_Interface {
		$slug = sanitize_key( $slug );
		$all  = self::all();

		return $all[ $slug ] ?? null;
	}

	/**
	 * Default provider for connect flow.
	 */
	public static function get_default(): ?Health_Provider_Interface {
		return self::get( Google_Health_Provider::SLUG );
	}

	/**
	 * Admin / REST rows for provider cards.
	 *
	 * @param int $user_id WordPress user for connection state.
	 * @return array<int, array{slug: string, label: string, implemented: bool, ready: bool, connected: bool, status: string, scopes: string[]}>
	 */
	public static function get_admin_rows( int $user_id ): array {
		$rows = array();

		foreach ( self::all() as $provider ) {
			$rows[] = array(
				'slug'        => $provider->get_slug(),
				'label'       => $provider->get_label(),
				'implemented' => $provider->is_implemented(),
				'ready'       => $provider->is_ready(),
				'connected'   => $provider->is_user_connected( $user_id ),
				'status'      => $provider->get_status_message( $user_id ),
				'scopes'      => $provider->get_oauth_scopes(),
			);
		}

		/**
		 * Filter admin provider rows.
		 *
		 * @param array<int, array<string, mixed>> $rows    Rows.
		 * @param int                               $user_id User ID.
		 */
		$filtered = apply_filters( 'forwp_health_provider_admin_rows', $rows, $user_id );

		return is_array( $filtered ) ? $filtered : $rows;
	}
}
