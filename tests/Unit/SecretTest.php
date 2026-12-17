<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Tests\TestCase;

class SecretTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_salt' )->justReturn( 'this-sites-keys' );
	}

	public function test_a_sealed_value_is_unreadable_until_it_is_opened(): void {
		$sealed = Secret::seal( 'api-123' );

		$this->assertStringNotContainsString( 'api-123', $sealed );
		$this->assertStringNotContainsString( 'api-123', (string) base64_decode( $sealed ) );
		$this->assertSame( 'api-123', Secret::open( $sealed ) );
	}

	public function test_a_value_sealed_on_another_site_does_not_open(): void {
		$sealed = Secret::seal( 'api-123' );

		Functions\when( 'wp_salt' )->justReturn( 'another-sites-keys' );

		$this->assertSame( '', Secret::open( $sealed ) );
	}

	public function test_something_that_was_never_sealed_does_not_open(): void {
		foreach ( [ '', 'api-123', 'not base64!', base64_encode( 'short' ) ] as $value ) {
			$this->assertSame( '', Secret::open( $value ) );
		}
	}
}
