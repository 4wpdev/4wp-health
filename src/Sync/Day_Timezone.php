<?php
/**
 * Calendar-day timezone for Google Fit sync and dashboard "today".
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

defined( 'ABSPATH' ) || exit;

/**
 * Per-user day boundary timezone (defaults to WordPress site timezone).
 */
final class Day_Timezone {

	public const META_KEY = 'forwp_health_day_timezone';

	/**
	 * Joda / Google Fitness timezone id for a user.
	 *
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function get_id( ?int $user_id = null ): string {
		$stored = self::get_stored( $user_id );
		if ( '' !== $stored ) {
			return self::to_joda_id( $stored );
		}

		return self::site_joda_id();
	}

	/**
	 * PHP DateTimeZone for calculations.
	 *
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function get_timezone( ?int $user_id = null ): \DateTimeZone {
		$stored = self::get_stored( $user_id );
		if ( '' !== $stored && self::is_valid( $stored ) ) {
			return new \DateTimeZone( $stored );
		}

		return function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );
	}

	/**
	 * Today as Y-m-d in the user's health day timezone.
	 *
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function today( ?int $user_id = null ): string {
		return ( new \DateTimeImmutable( 'now', self::get_timezone( $user_id ) ) )->format( 'Y-m-d' );
	}

	/**
	 * Inclusive date range for dashboard/sync windows.
	 *
	 * @param int      $days    Days including today.
	 * @param int|null $user_id WordPress user ID.
	 * @return array{0: string, 1: string}
	 */
	public static function date_range( int $days, ?int $user_id = null ): array {
		$days  = max( 1, min( 90, $days ) );
		$tz    = self::get_timezone( $user_id );
		$end   = new \DateTimeImmutable( 'now', $tz );
		$start = $end->setTime( 0, 0, 0 )->modify( '-' . ( $days - 1 ) . ' days' );

		return array(
			$start->format( 'Y-m-d' ),
			$end->format( 'Y-m-d' ),
		);
	}

	/**
	 * Start/end epoch millis for sync API window.
	 *
	 * @param int      $days    Days including today.
	 * @param int|null $user_id WordPress user ID.
	 * @return array{0: int, 1: int}
	 */
	public static function window_millis( int $days, ?int $user_id = null ): array {
		$days  = max( 1, min( 90, $days ) );
		$tz    = self::get_timezone( $user_id );
		$end   = new \DateTimeImmutable( 'now', $tz );
		$start = $end->setTime( 0, 0, 0 )->modify( '-' . ( $days - 1 ) . ' days' );

		return array(
			$start->getTimestamp() * 1000,
			$end->getTimestamp() * 1000,
		);
	}

	/**
	 * Start/end epoch millis for one calendar day in the user's health timezone.
	 *
	 * @param string   $date    Calendar date Y-m-d.
	 * @param int|null $user_id WordPress user ID.
	 * @return array{0: int, 1: int}
	 */
	public static function day_window_millis( string $date, ?int $user_id = null ): array {
		$tz    = self::get_timezone( $user_id );
		$start = \DateTimeImmutable::createFromFormat( 'Y-m-d', $date, $tz );

		if ( ! $start instanceof \DateTimeImmutable ) {
			$start = new \DateTimeImmutable( 'today', $tz );
		} else {
			$start = $start->setTime( 0, 0, 0 );
		}

		$end = $start->modify( '+1 day' );

		return array(
			$start->getTimestamp() * 1000,
			$end->getTimestamp() * 1000,
		);
	}

	/**
	 * Hour of day (0–23) for epoch millis in the user's health timezone.
	 *
	 * @param string   $millis  Epoch millis.
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function hour_from_ms( string $millis, ?int $user_id = null ): int {
		$seconds = (int) floor( (int) $millis / 1000 );
		$dt      = ( new \DateTimeImmutable( '@' . $seconds ) )->setTimezone( self::get_timezone( $user_id ) );

		return (int) $dt->format( 'G' );
	}

	/**
	 * Format bucket start millis as calendar date in health timezone.
	 *
	 * @param string   $millis  Epoch millis.
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function bucket_date_from_ms( string $millis, ?int $user_id = null ): string {
		$seconds = (int) floor( (int) $millis / 1000 );
		$dt      = ( new \DateTimeImmutable( '@' . $seconds ) )->setTimezone( self::get_timezone( $user_id ) );

		return $dt->format( 'Y-m-d' );
	}

	/**
	 * Save user preference (empty string = site default).
	 *
	 * @param int|null $user_id WordPress user ID.
	 * @param string   $timezone IANA timezone or empty.
	 * @return true|\WP_Error
	 */
	public static function save( ?int $user_id, string $timezone ) {
		$user_id = self::resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return new \WP_Error( 'forwp_health_no_user', __( 'Sign in to save health settings.', '4wp-health' ) );
		}

		$timezone = sanitize_text_field( trim( $timezone ) );
		if ( '' === $timezone ) {
			delete_user_meta( $user_id, self::META_KEY );
			return true;
		}

		if ( ! self::is_valid( $timezone ) ) {
			return new \WP_Error(
				'forwp_health_invalid_timezone',
				__( 'Invalid timezone. Choose a value from the list.', '4wp-health' )
			);
		}

		update_user_meta( $user_id, self::META_KEY, $timezone );

		return true;
	}

	/**
	 * Select options for settings UI.
	 *
	 * @return array<int, array{id: string, label: string}>
	 */
	public static function choices(): array {
		$site_tz = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC';
		$choices = array(
			array(
				'id'    => '',
				'label' => sprintf(
					/* translators: %s: WordPress site timezone */
					__( 'WordPress site (%s)', '4wp-health' ),
					$site_tz ?: 'UTC'
				),
			),
		);

		$featured = array(
			'America/New_York'    => __( 'US Eastern — America/New_York', '4wp-health' ),
			'America/Chicago'     => __( 'US Central — America/Chicago', '4wp-health' ),
			'America/Denver'      => __( 'US Mountain — America/Denver', '4wp-health' ),
			'America/Los_Angeles' => __( 'US Pacific — America/Los_Angeles', '4wp-health' ),
			'America/Phoenix'     => __( 'US Arizona — America/Phoenix', '4wp-health' ),
			'Europe/London'       => 'Europe/London',
			'Europe/Berlin'       => 'Europe/Berlin',
			'Europe/Kyiv'         => 'Europe/Kyiv',
			'UTC'                 => 'UTC',
		);

		foreach ( $featured as $id => $label ) {
			$choices[] = array(
				'id'    => $id,
				'label' => (string) $label,
			);
		}

		return $choices;
	}

	/**
	 * Stored user preference (empty = site default).
	 *
	 * @param int|null $user_id WordPress user ID.
	 */
	public static function get_stored_public( ?int $user_id = null ): string {
		return self::get_stored( $user_id );
	}

	/**
	 * @param int|null $user_id WordPress user ID.
	 */
	private static function get_stored( ?int $user_id ): string {
		$user_id = self::resolve_user_id( $user_id );
		if ( $user_id <= 0 ) {
			return '';
		}

		return sanitize_text_field( (string) get_user_meta( $user_id, self::META_KEY, true ) );
	}

	/**
	 * @param int|null $user_id WordPress user ID.
	 */
	private static function resolve_user_id( ?int $user_id ): int {
		if ( null !== $user_id && $user_id > 0 ) {
			return $user_id;
		}

		return (int) get_current_user_id();
	}

	private static function site_joda_id(): string {
		$tz_string = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC';

		return self::to_joda_id( is_string( $tz_string ) && '' !== $tz_string ? $tz_string : 'UTC' );
	}

	/**
	 * Convert WP timezone string to Joda id for Google Fitness API.
	 *
	 * @param string $tz_string WordPress timezone string.
	 */
	private static function to_joda_id( string $tz_string ): string {
		if ( '' === $tz_string || self::is_valid( $tz_string ) ) {
			return '' !== $tz_string ? $tz_string : 'UTC';
		}

		if ( preg_match( '/^([+-])(\d{2}):(\d{2})$/', $tz_string, $matches ) ) {
			$hours = (int) $matches[2];
			if ( 0 === $hours && '00:00' === substr( $tz_string, 1 ) ) {
				return 'UTC';
			}

			$sign = '+' === $matches[1] ? '-' : '+';

			return 'Etc/GMT' . $sign . $hours;
		}

		return 'UTC';
	}

	private static function is_valid( string $timezone ): bool {
		if ( '' === $timezone ) {
			return true;
		}

		try {
			new \DateTimeZone( $timezone );
		} catch ( \Exception $e ) {
			return false;
		}

		return in_array( $timezone, timezone_identifiers_list(), true );
	}
}
