<?php
/**
 * Provider registry tests.
 *
 * @package ForWP\Health\Tests
 */

namespace ForWP\Health\Tests;

use ForWP\Health\Provider_Registry;
use ForWP\Health\Providers\Google_Health_Provider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \ForWP\Health\Provider_Registry
 */
final class Provider_RegistryTest extends TestCase {

	public function test_includes_google_health_provider(): void {
		$provider = Provider_Registry::get( Google_Health_Provider::SLUG );

		$this->assertInstanceOf( Google_Health_Provider::class, $provider );
		$this->assertTrue( $provider->is_implemented() );
	}

	public function test_admin_rows_include_planned_providers(): void {
		$rows   = Provider_Registry::get_admin_rows( 0 );
		$slugs  = array_column( $rows, 'slug' );

		$this->assertContains( 'google_health', $slugs );
		$this->assertContains( 'apple_health', $slugs );
		$this->assertContains( 'strava', $slugs );
	}

	public function test_google_health_oauth_scopes_include_fitness_read(): void {
		$provider = Provider_Registry::get( Google_Health_Provider::SLUG );
		$scopes   = $provider->get_oauth_scopes();

		$this->assertNotEmpty( $scopes );
		$this->assertContains( 'https://www.googleapis.com/auth/userinfo.email', $scopes );

		$fitness_scopes = array_filter(
			$scopes,
			static function ( string $scope ): bool {
				return false !== strpos( $scope, 'fitness.' );
			}
		);

		$this->assertNotEmpty( $fitness_scopes );
		foreach ( $fitness_scopes as $scope ) {
			$this->assertStringContainsString( '.read', $scope );
		}
	}
}
