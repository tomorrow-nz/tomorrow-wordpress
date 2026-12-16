<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\SecurityHeaders;
use Tomorrow\WordPress\Tests\TestCase;

class SecurityHeadersTest extends TestCase {

	public function test_pages_are_sent_with_the_protective_headers(): void {
		Functions\when( 'is_ssl' )->justReturn( true );

		$headers = new SecurityHeaders()->add( [ 'Content-Type' => 'text/html' ] );

		$this->assertSame( 'text/html', $headers['Content-Type'] );
		$this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
		$this->assertSame( 'SAMEORIGIN', $headers['X-Frame-Options'] );
		$this->assertSame( 'strict-origin-when-cross-origin', $headers['Referrer-Policy'] );
		$this->assertStringStartsWith( 'max-age=', $headers['Strict-Transport-Security'] );
	}

	public function test_a_header_the_site_already_sets_is_kept(): void {
		Functions\when( 'is_ssl' )->justReturn( true );

		$headers = new SecurityHeaders()->add( [ 'X-Frame-Options' => 'DENY' ] );

		$this->assertSame( 'DENY', $headers['X-Frame-Options'] );
	}

	public function test_a_site_without_https_is_not_told_to_require_it(): void {
		Functions\when( 'is_ssl' )->justReturn( false );

		$this->assertArrayNotHasKey( 'Strict-Transport-Security', new SecurityHeaders()->add( [] ) );
	}
}
