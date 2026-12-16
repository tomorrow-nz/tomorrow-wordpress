<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\HoldLocalEmail;
use Tomorrow\WordPress\Tests\TestCase;

class HoldLocalEmailTest extends TestCase {

	private const MAIL = [ 'to' => [ 'client@example.nz', 'owner@example.nz' ], 'subject' => 'New enquiry', 'message' => '<p>Hello</p>' ];

	private HoldLocalEmail $feature;

	protected function setUp(): void {
		parent::setUp();

		$this->feature = new HoldLocalEmail();

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_get_environment_type' )->justReturn( 'production' );
	}

	public function test_a_local_copy_keeps_the_email_and_reports_it_as_sent(): void {
		Functions\when( 'home_url' )->justReturn( 'https://site.test' );

		$this->assertTrue( $this->feature->hold( null, self::MAIL ) );

		[ $held ] = HoldLocalEmail::held();

		$this->assertSame( 'client@example.nz, owner@example.nz', $held['to'] );
		$this->assertSame( 'New enquiry', $held['subject'] );
		$this->assertSame( '<p>Hello</p>', $held['message'] );
	}

	public function test_staging_and_the_live_site_send_as_usual(): void {
		foreach ( [ 'https://site.tmrw.nz', 'https://example.nz' ] as $home ) {
			Functions\when( 'home_url' )->justReturn( $home );

			$this->assertNull( $this->feature->hold( null, self::MAIL ) );
			$this->assertSame( [], HoldLocalEmail::held() );
		}
	}

	public function test_only_the_latest_emails_are_kept_newest_first(): void {
		Functions\when( 'home_url' )->justReturn( 'https://site.test' );

		foreach ( range( 1, HoldLocalEmail::KEPT + 5 ) as $number ) {
			$this->feature->hold( null, [ 'to' => 'client@example.nz', 'subject' => "Email {$number}", 'message' => '' ] );
		}

		$this->assertCount( HoldLocalEmail::KEPT, HoldLocalEmail::held() );
		$this->assertSame( 'Email ' . ( HoldLocalEmail::KEPT + 5 ), HoldLocalEmail::held()[0]['subject'] );
	}
}
