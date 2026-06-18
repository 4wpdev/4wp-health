<?php
/**
 * Metric registry tests.
 *
 * @package ForWP\Health\Tests
 */

namespace ForWP\Health\Tests;

use ForWP\Health\Sync\Metric_Registry;
use PHPUnit\Framework\TestCase;

/**
 * @covers \ForWP\Health\Sync\Metric_Registry
 */
final class Metric_RegistryTest extends TestCase {

	public function test_groups_cover_all_sync_metrics(): void {
		$groups = Metric_Registry::groups();
		$this->assertArrayHasKey( Metric_Registry::GROUP_ACTIVITY, $groups );
		$this->assertArrayHasKey( Metric_Registry::GROUP_BODY, $groups );

		foreach ( Metric_Registry::sync_definitions() as $metric ) {
			$this->assertNotEmpty( $metric['group'] );
			$this->assertArrayHasKey( $metric['group'], $groups );
		}
	}

	public function test_steps_belongs_to_activity(): void {
		$metric = Metric_Registry::get( 'steps' );
		$this->assertIsArray( $metric );
		$this->assertSame( Metric_Registry::GROUP_ACTIVITY, $metric['group'] );
	}

	public function test_keys_for_group_filters_metrics(): void {
		$keys = Metric_Registry::keys_for_group( Metric_Registry::GROUP_BODY );
		$this->assertContains( 'weight_kg', $keys );
		$this->assertNotContains( 'steps', $keys );
	}

	public function test_calories_uses_merge_source_like_fit_app(): void {
		$metric = Metric_Registry::get( 'calories' );
		$this->assertIsArray( $metric );
		$this->assertSame(
			'derived:com.google.calories.expended:com.google.android.gms:merge_calories_expended',
			$metric['aggregate_source_id']
		);
		$this->assertSame( 'max', $metric['daily_roll_up'] );
	}
}
