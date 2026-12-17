<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Admin\TestEmail;
use Tomorrow\WordPress\Tests\TestCase;

class TestEmailTest extends TestCase {

	private array $sent = [];

	private bool $delivers = true;

	protected function setUp(): void {
		parent::setUp();

		$this->options['blogname'] = 'Example &amp; Co';

		Functions\when( 'wp_specialchars_decode' )->alias( fn ( string $text ): string => html_entity_decode( $text ) );
		Functions\when( 'home_url' )->justReturn( 'https://example.nz' );
		Functions\when( 'wp_mail' )->alias( function ( ...$mail ): bool {
			$this->sent = $mail;

			return $this->delivers;
		} );
	}

	public function test_it_goes_to_whoever_asked_for_it_and_is_noted(): void {
		$this->assertTrue( TestEmail::to( (object) [ 'user_email' => 'nick@example.nz', 'user_login' => 'nick' ] ) );

		$this->assertSame( 'nick@example.nz', $this->sent[0] );
		$this->assertSame( 'Test email from Example & Co', $this->sent[1] );
		$this->assertStringContainsString( 'https://example.nz', $this->sent[2] );
		$this->assertSame( [ 'user' => 'nick', 'message' => 'Sent a test email to nick@example.nz' ], array_diff_key( ActivityLog::all()[0], [ 'time' => 0 ] ) );
	}

	public function test_one_that_does_not_send_is_noted_too(): void {
		$this->delivers = false;

		$this->assertFalse( TestEmail::to( (object) [ 'user_email' => 'nick@example.nz', 'user_login' => 'nick' ] ) );
		$this->assertSame( 'A test email to nick@example.nz could not be sent', ActivityLog::all()[0]['message'] );
	}
}
