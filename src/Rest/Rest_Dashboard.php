<?php
/**
 * REST: dashboard charts and customer list.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Rest;

use ForWP\Health\Auth\User_Identity_Store;
use ForWP\Health\Database\Sample_Repository;
use ForWP\Health\Sync\Day_Timezone;
use ForWP\Health\Sync\Dashboard_Aggregator;
use ForWP\Health\Sync\Hourly_Metrics_Fetcher;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard data for admin UI.
 */
final class Rest_Dashboard {

	private const NAMESPACE = 'forwp-health/v1';

	/**
	 * Register REST hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/dashboard',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_dashboard' ),
				'permission_callback' => array( self::class, 'can_access' ),
				'args'                => array(
					'user_id' => array(
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
					),
					'days'    => array(
						'type'              => 'integer',
						'required'          => false,
						'sanitize_callback' => 'absint',
					),
					'from'    => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'      => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/dashboard/customers',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get_customers' ),
				'permission_callback' => array( self::class, 'can_access' ),
			)
		);
	}

	/**
	 * Logged-in users only.
	 */
	public static function can_access(): bool {
		return is_user_logged_in();
	}

	/**
	 * GET /dashboard/customers
	 */
	public static function get_customers(): WP_REST_Response {
		$current = get_current_user_id();
		$repo    = new Sample_Repository();

		if ( current_user_can( 'list_users' ) ) {
			$customers = self::merge_customers(
				$repo->get_users_with_samples(),
				self::get_connected_customers()
			);
		} else {
			$user      = get_userdata( $current );
			$customers = array(
				self::customer_row(
					$current,
					$user instanceof \WP_User ? $user->display_name : '',
					$user instanceof \WP_User ? $user->user_email : ''
				),
			);
		}

		$customers = self::ensure_customer( $customers, $current );

		return new WP_REST_Response(
			array(
				'customers'       => $customers,
				'can_select_all'  => current_user_can( 'list_users' ),
				'current_user_id' => $current,
			),
			200
		);
	}

	/**
	 * @return array<int, array{id: int, display_name: string, email: string}>
	 */
	private static function get_connected_customers(): array {
		$user_ids = get_users(
			array(
				'meta_key' => User_Identity_Store::META_GOOGLE_EMAIL,
				'fields'   => 'ID',
				'number'   => 500,
				'orderby'  => 'ID',
				'order'    => 'ASC',
			)
		);

		if ( ! is_array( $user_ids ) || empty( $user_ids ) ) {
			return array();
		}

		$customers = array();
		foreach ( $user_ids as $user_id ) {
			$user_id = (int) $user_id;
			$user    = get_userdata( $user_id );
			if ( ! $user instanceof \WP_User ) {
				continue;
			}

			$customers[] = self::customer_row( $user_id, $user->display_name, $user->user_email );
		}

		return $customers;
	}

	/**
	 * @param array<int, array{id: int, display_name: string, email: string}> ...$lists Customer lists.
	 * @return array<int, array{id: int, display_name: string, email: string}>
	 */
	private static function merge_customers( array ...$lists ): array {
		$merged = array();

		foreach ( $lists as $list ) {
			foreach ( $list as $customer ) {
				$id = (int) ( $customer['id'] ?? 0 );
				if ( $id <= 0 || isset( $merged[ $id ] ) ) {
					continue;
				}

				$merged[ $id ] = $customer;
			}
		}

		$customers = array_values( $merged );
		usort(
			$customers,
			static function ( array $a, array $b ): int {
				return strcasecmp( (string) ( $a['display_name'] ?? '' ), (string) ( $b['display_name'] ?? '' ) );
			}
		);

		return $customers;
	}

	/**
	 * @param array<int, array{id: int, display_name: string, email: string}> $customers Customers.
	 * @param int                                                             $user_id   User to include.
	 * @return array<int, array{id: int, display_name: string, email: string}>
	 */
	private static function ensure_customer( array $customers, int $user_id ): array {
		if ( $user_id <= 0 ) {
			return $customers;
		}

		foreach ( $customers as $customer ) {
			if ( (int) ( $customer['id'] ?? 0 ) === $user_id ) {
				return $customers;
			}
		}

		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User ) {
			return $customers;
		}

		array_unshift(
			$customers,
			self::customer_row( $user_id, $user->display_name, $user->user_email )
		);

		return $customers;
	}

	/**
	 * @return array{id: int, display_name: string, email: string}
	 */
	private static function customer_row( int $user_id, string $display_name, string $email ): array {
		return array(
			'id'           => $user_id,
			'display_name' => $display_name,
			'email'        => $email,
		);
	}

	/**
	 * GET /dashboard
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function get_dashboard( WP_REST_Request $request ) {
		$user_id = self::resolve_user_id( (int) $request->get_param( 'user_id' ) );
		if ( is_wp_error( $user_id ) ) {
			return new WP_REST_Response(
				array( 'message' => $user_id->get_error_message() ),
				403
			);
		}

		$days = max( 1, min( 90, (int) $request->get_param( 'days' ) ) );
		if ( $days <= 0 ) {
			$days = 7;
		}

		$from_param = trim( (string) $request->get_param( 'from' ) );
		$to_param   = trim( (string) $request->get_param( 'to' ) );

		list( $from, $to ) = self::resolve_date_range( $days, $user_id, $from_param, $to_param );

		$hourly = array();
		if ( $from === $to ) {
			$fetched = ( new Hourly_Metrics_Fetcher() )->fetch_for_day( $user_id, $from );
			if ( is_array( $fetched ) ) {
				$hourly = $fetched;
			}
		}

		$payload = ( new Dashboard_Aggregator() )->build( $user_id, $from, $to, $hourly );
		$user    = get_userdata( $user_id );

		$payload['user_id']  = $user_id;
		$payload['customer'] = array(
			'id'           => $user_id,
			'display_name' => $user instanceof \WP_User ? $user->display_name : '',
			'email'        => $user instanceof \WP_User ? $user->user_email : '',
		);
		$payload['summary']  = ( new Sample_Repository() )->get_summary( $user_id );

		return new WP_REST_Response( $payload, 200 );
	}

	/**
	 * @param int $requested Requested user ID (0 = current).
	 * @return int|WP_Error
	 */
	private static function resolve_user_id( int $requested ) {
		$current = get_current_user_id();

		if ( $requested <= 0 || $requested === $current ) {
			return $current;
		}

		if ( ! current_user_can( 'list_users' ) ) {
			return new WP_Error(
				'forwp_health_forbidden',
				__( 'You can only view your own health dashboard.', '4wp-health' )
			);
		}

		if ( ! get_userdata( $requested ) instanceof \WP_User ) {
			return new WP_Error(
				'forwp_health_invalid_user',
				__( 'Customer not found.', '4wp-health' )
			);
		}

		return $requested;
	}

	/**
	 * @param string $value        Input date.
	 * @param string $default_date Fallback Y-m-d.
	 */
	private static function sanitize_date( string $value, string $default_date ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return $default_date;
		}

		$dt = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value );

		return ( $dt instanceof \DateTimeImmutable ) ? $dt->format( 'Y-m-d' ) : $default_date;
	}

	/**
	 * Resolve inclusive dashboard range from preset days or explicit dates.
	 *
	 * @param int    $days        Preset day count.
	 * @param int    $user_id     WordPress user ID.
	 * @param string $from_param  Optional Y-m-d start.
	 * @param string $to_param    Optional Y-m-d end.
	 * @return array{0: string, 1: string}
	 */
	private static function resolve_date_range( int $days, int $user_id, string $from_param, string $to_param ): array {
		if ( '' === $from_param || '' === $to_param ) {
			return self::dashboard_date_range( $days, $user_id );
		}

		list( $default_from, $default_to ) = self::dashboard_date_range( $days, $user_id );
		$from                              = self::sanitize_date( $from_param, $default_from );
		$to                                = self::sanitize_date( $to_param, $default_to );

		if ( $from > $to ) {
			$swap = $from;
			$from = $to;
			$to   = $swap;
		}

		$today = Day_Timezone::today( $user_id );
		if ( $to > $today ) {
			$to = $today;
		}
		if ( $from > $to ) {
			$from = $to;
		}

		$start = \DateTimeImmutable::createFromFormat( 'Y-m-d', $from, Day_Timezone::get_timezone( $user_id ) );
		$end   = \DateTimeImmutable::createFromFormat( 'Y-m-d', $to, Day_Timezone::get_timezone( $user_id ) );

		if ( $start instanceof \DateTimeImmutable && $end instanceof \DateTimeImmutable ) {
			$span = (int) $start->diff( $end )->days + 1;
			if ( $span > 90 ) {
				$from = $end->modify( '-89 days' )->format( 'Y-m-d' );
			}
		}

		return array( $from, $to );
	}

	/**
	 * Inclusive dashboard range aligned to the customer's health day timezone.
	 *
	 * @param int $days    Number of days including today.
	 * @param int $user_id WordPress user ID.
	 * @return array{0: string, 1: string}
	 */
	private static function dashboard_date_range( int $days, int $user_id ): array {
		return Day_Timezone::date_range( $days, $user_id );
	}
}
