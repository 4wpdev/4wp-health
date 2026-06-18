<?php
/**
 * Default daily / period goals for dashboard charts.
 *
 * @package ForWP\Health
 */

namespace ForWP\Health\Sync;

defined( 'ABSPATH' ) || exit;

/**
 * Site-wide goal defaults (trainers can override via filter later).
 */
final class Goal_Settings {

	/**
	 * Default goals keyed by metric or dashboard slot.
	 *
	 * @return array<string, int|float>
	 */
	public static function defaults(): array {
		$goals = array(
			'steps'                       => 10000,
			'distance_m'                  => 8000,
			'calories'                    => 600,
			'exercise_days'               => 5,
			'active_minutes'              => 30,
			'exercise_steps_min'          => 2000,
			'exercise_active_minutes_min' => 10,
			'exercise_calories_min'       => 150,
			'exercise_distance_m_min'     => 1200,
		);

		/**
		 * Filter dashboard goal targets.
		 *
		 * @param array<string, int|float> $goals Goal values.
		 * @param int                        $user_id WordPress user ID (0 when not resolved yet).
		 */
		return apply_filters( 'forwp_health_goals', $goals, 0 );
	}

	/**
	 * Goals for a specific user (per-user filter hook).
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array<string, int|float>
	 */
	public static function for_user( int $user_id ): array {
		$goals = self::defaults();

		/**
		 * Filter dashboard goals for a user.
		 *
		 * @param array<string, int|float> $goals   Goal values.
		 * @param int                        $user_id WordPress user ID.
		 */
		return apply_filters( 'forwp_health_goals', $goals, $user_id );
	}
}
