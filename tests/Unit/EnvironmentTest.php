<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Tests\TestCase;

class EnvironmentTest extends TestCase {

	#[DataProvider( 'sites' )]
	public function test_the_domain_decides_before_the_declared_type( string $host, string $declared, Environment $expected ): void {
		Functions\when( 'home_url' )->justReturn( "https://{$host}" );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_get_environment_type' )->justReturn( $declared );

		$this->assertSame( $expected, Environment::current() );
	}

	public static function sites(): array {
		return [
			[ 'site.test', 'production', Environment::Local ],
			[ 'localhost', 'production', Environment::Local ],
			[ 'site.tmrw.nz', 'production', Environment::Staging ],
			[ 'staging.example.nz', 'staging', Environment::Staging ],
			[ 'example.nz', 'production', Environment::Production ],
			[ 'contest.nz', 'production', Environment::Production ],
			[ 'mylocal', 'production', Environment::Production ],
		];
	}
}
