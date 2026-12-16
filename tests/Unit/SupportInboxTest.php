<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Support\Inbox;
use Tomorrow\WordPress\Support\Report;
use Tomorrow\WordPress\Support\Screenshots;
use Tomorrow\WordPress\Tests\TestCase;

class SupportInboxTest extends TestCase {

	private array $sent = [];

	protected function setUp(): void {
		parent::setUp();

		$this->options = [ 'admin_email' => 'owner@example.nz', 'blogname' => 'Example & Co' ];

		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'sanitize_textarea_field' )->returnArg();
		Functions\when( 'sanitize_email' )->returnArg();
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'home_url' )->justReturn( 'https://example.nz' );
		Functions\when( 'wp_specialchars_decode' )->alias( fn ( string $text ): string => html_entity_decode( $text ) );
		Functions\when( 'wp_mail' )->alias( function ( ...$mail ): bool {
			$this->sent = $mail;

			return true;
		} );
	}

	public function test_it_goes_to_support_from_the_site_admin_with_replies_to_the_reporter(): void {
		$report = new Report( [ 'subject' => 'Broken', 'happened' => 'It broke.', 'name' => 'Aroha', 'email' => 'aroha@example.nz' ] );

		$this->assertTrue( Inbox::send( $report, new Screenshots( [] ), [ 'PHP' => '8.4' ] ) );

		[ $to, $subject, $body, $headers, $attachments ] = $this->sent;

		$this->assertSame( 'support@tomorrowstudio.co.nz', $to );
		$this->assertSame( '[example.nz] Broken', $subject );
		$this->assertStringContainsString( 'PHP: 8.4', $body );
		$this->assertSame( [ 'From: Example & Co <owner@example.nz>', 'Reply-To: Aroha <aroha@example.nz>', 'Content-Type: text/plain; charset=UTF-8' ], $headers );
		$this->assertSame( [], $attachments );
	}
}
