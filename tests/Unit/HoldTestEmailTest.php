<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\HoldTestEmail;
use Tomorrow\WordPress\Tests\TestCase;

class HoldTestEmailTest extends TestCase {

	private const MAIL = [ 'to' => [ 'client@example.nz', 'owner@example.nz' ], 'subject' => 'New enquiry', 'message' => '<p>Hello</p>' ];

	private HoldTestEmail $feature;

	protected function setUp(): void {
		parent::setUp();

		$this->feature = new HoldTestEmail();

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_get_environment_type' )->justReturn( 'production' );
	}

	public function test_a_test_site_keeps_the_email_and_reports_it_as_sent(): void {
		Functions\when( 'home_url' )->justReturn( 'https://site.tmrw.nz' );

		$this->assertTrue( $this->feature->hold( null, self::MAIL ) );

		[ $held ] = HoldTestEmail::held();

		$this->assertSame( 'client@example.nz, owner@example.nz', $held['to'] );
		$this->assertSame( 'New enquiry', $held['subject'] );
		$this->assertSame( '<p>Hello</p>', $held['message'] );
	}

	public function test_the_live_site_sends_as_usual(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.nz' );

		$this->assertNull( $this->feature->hold( null, self::MAIL ) );
		$this->assertSame( [], HoldTestEmail::held() );
	}

	public function test_only_the_latest_emails_are_kept_newest_first(): void {
		Functions\when( 'home_url' )->justReturn( 'https://site.test' );

		foreach ( range( 1, HoldTestEmail::KEPT + 5 ) as $number ) {
			$this->feature->hold( null, [ 'to' => 'client@example.nz', 'subject' => "Email {$number}", 'message' => '' ] );
		}

		$this->assertCount( HoldTestEmail::KEPT, HoldTestEmail::held() );
		$this->assertSame( 'Email ' . ( HoldTestEmail::KEPT + 5 ), HoldTestEmail::held()[0]['subject'] );
	}
}
