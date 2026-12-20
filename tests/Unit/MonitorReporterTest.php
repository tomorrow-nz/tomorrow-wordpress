<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Monitor\Reporter;
use Tomorrow\WordPress\Monitor\Scope;
use Tomorrow\WordPress\Monitor\State;
use Tomorrow\WordPress\Monitor\Throttle;
use Tomorrow\WordPress\Monitor\Webhook;
use Tomorrow\WordPress\Tests\MonitorTestCase;

#[RunTestsInSeparateProcesses]
class MonitorReporterTest extends MonitorTestCase {

	protected function setUp(): void {
		parent::setUp();

		$this->define_folders();
	}

	public function test_a_fatal_error_on_the_live_site_is_posted_to_the_webhook(): void {
		Reporter::report( self::ERROR );

		$this->assertCount( 1, $this->posts );
		$this->assertSame( self::WEBHOOK, $this->posts[0]['url'] );
		$this->assertSame( 'application/json', $this->posts[0]['headers']['Content-Type'] );
		$this->assertFalse( $this->posts[0]['blocking'] );
		$this->assertLessThanOrEqual( 3, $this->posts[0]['timeout'] );
		$this->assertStringContainsString( 'render_menu', $this->messages()[0]['text'] );
	}

	public function test_a_healthy_request_or_a_warning_posts_nothing(): void {
		Reporter::report( null );
		Reporter::report( [ 'type' => E_WARNING ] + self::ERROR );
		Reporter::report( [ 'type' => E_DEPRECATED ] + self::ERROR );

		$this->assertSame( [], $this->posts );
		$this->assertArrayNotHasKey( Throttle::OPTION, $this->options );
	}

	public function test_local_and_staging_copies_never_report(): void {
		foreach ( [ 'example.test', 'example.tmrw.nz' ] as $this->host ) {
			Reporter::report( self::ERROR );
		}

		$this->assertSame( [], $this->posts );
		$this->assertSame( State::NotLive, Reporter::state() );
	}

	public function test_without_the_key_it_does_nothing(): void {
		unset( $_ENV[ Webhook::KEY ] );

		Reporter::report( self::ERROR );

		$this->assertSame( [], $this->posts );
		$this->assertSame( State::NoKey, Reporter::state() );
		$this->assertStringContainsString( Webhook::KEY, Reporter::state()->message() );
	}

	public function test_switched_off_it_does_nothing(): void {
		$this->assertSame( State::Ready, Reporter::state() );

		Features::disable( Reporter::FEATURE );
		Reporter::report( self::ERROR );

		$this->assertSame( [], $this->posts );
		$this->assertSame( State::Off, Reporter::state() );
	}

	public function test_an_error_while_an_update_is_installed_is_not_reported(): void {
		Functions\when( 'wp_is_maintenance_mode' )->justReturn( true );

		Reporter::report( self::ERROR );

		$this->assertSame( [], $this->posts );
	}

	public function test_an_error_in_the_reporter_itself_is_not_reported(): void {
		Reporter::report( [ 'file' => dirname( __DIR__, 2 ) . '/src/Monitor/Message.php' ] + self::ERROR );

		$this->assertSame( [], $this->posts );
	}

	public function test_the_same_error_is_reported_once_an_hour(): void {
		Reporter::report( self::ERROR );
		Reporter::report( self::ERROR );
		$this->assertCount( 1, $this->posts );

		Reporter::report( [ 'line' => 43 ] + self::ERROR );
		$this->assertCount( 2, $this->posts );

		$this->age_reports( HOUR_IN_SECONDS + 1 );

		Reporter::report( self::ERROR );
		$this->assertCount( 3, $this->posts );
	}

	public function test_a_flood_of_different_errors_is_muted_with_one_notice(): void {
		$this->report_errors( Throttle::CAP + 5 );

		$this->assertCount( Throttle::CAP + 1, $this->posts );
		$this->assertStringContainsString( 'muted until', $this->text( $this->messages()[ Throttle::CAP ] ) );
		$this->assertStringNotContainsString( 'muted until', $this->text( $this->messages()[ Throttle::CAP - 1 ] ) );

		$this->age_reports( HOUR_IN_SECONDS + 1 );
		$this->report_errors( 1 );

		$this->assertCount( Throttle::CAP + 2, $this->posts );
	}

	public function test_an_error_whose_report_cannot_be_recorded_is_not_sent(): void {
		Functions\when( 'update_option' )->justReturn( false );

		Reporter::report( self::ERROR );

		$this->assertSame( [], $this->posts );
	}

	public function test_it_never_throws_when_slack_or_wordpress_fails(): void {
		Functions\when( 'wp_remote_post' )->alias( fn () => throw new RuntimeException( 'No network' ) );
		Reporter::report( self::ERROR );

		Functions\when( 'get_option' )->alias( fn () => throw new RuntimeException( 'No database' ) );
		Reporter::report( [ 'line' => 43 ] + self::ERROR );

		$this->assertSame( [], $this->posts );
	}

	public function test_once_the_page_is_sent_it_waits_for_slack_and_notes_a_failure_once_an_hour(): void {
		Functions\when( 'fastcgi_finish_request' )->justReturn( true );
		$this->answer = [ 'response' => [ 'code' => 404 ] ];

		$this->report_errors( 2 );

		$this->assertTrue( $this->posts[0]['blocking'] );
		$this->assertSame( [ 'A fatal error could not be reported to Tomorrow: the webhook answered 404' ], array_column( ActivityLog::all(), 'message' ) );

		$this->age_reports( HOUR_IN_SECONDS + 1 );
		$this->report_errors( 1 );

		$this->assertCount( 2, ActivityLog::all() );
	}

	public function test_a_failure_note_never_holds_the_webhook(): void {
		Functions\when( 'fastcgi_finish_request' )->justReturn( true );
		$this->answer = new class( self::WEBHOOK ) {

			public function __construct( private string $webhook ) {}

			public function get_error_message(): string {
				return "cURL error 6: Could not resolve {$this->webhook}";
			}
		};

		Reporter::report( self::ERROR );

		$this->assertSame( [ 'A fatal error could not be reported to Tomorrow: cURL error 6: Could not resolve [webhook]' ], array_column( ActivityLog::all(), 'message' ) );
	}

	public function test_a_test_message_goes_the_same_way_and_says_how_it_went(): void {
		$this->assertSame( CheckResult::Passed, Reporter::test( Scope::LiveOnly )->result );
		$this->assertTrue( $this->posts[0]['blocking'] );
		$this->assertStringStartsWith( 'Test message', $this->messages()[0]['text'] );

		$this->answer = [ 'response' => [ 'code' => 403 ] ];
		$failed       = Reporter::test( Scope::LiveOnly );

		$this->assertSame( CheckResult::Failed, $failed->result );
		$this->assertStringContainsString( '403', $failed->message );
	}

	public function test_a_test_message_is_skipped_on_a_test_site_unless_forced(): void {
		$this->host = 'example.test';

		$this->assertSame( CheckResult::Unknown, Reporter::test( Scope::LiveOnly )->result );
		$this->assertSame( [], $this->posts );

		$this->assertSame( CheckResult::Passed, Reporter::test( Scope::Anywhere )->result );
		$this->assertCount( 1, $this->posts );

		unset( $_ENV[ Webhook::KEY ] );

		$this->assertSame( CheckResult::Unknown, Reporter::test( Scope::Anywhere )->result );
		$this->assertCount( 1, $this->posts );
	}

	private function report_errors( int $count ): void {
		static $line = 100;

		foreach ( range( 1, $count ) as $error ) {
			Reporter::report( [ 'line' => $line++, 'message' => 'Call to undefined function ' . chr( 96 + ( $line % 26 ) + 1 ) . '()' ] + self::ERROR );
		}
	}

	private function age_reports( int $seconds ): void {
		$aged = &$this->options[ Throttle::OPTION ];

		$aged['sent']   = array_map( fn ( int $time ): int => $time - $seconds, $aged['sent'] );
		$aged['muted']  = $aged['muted'] - $seconds;
		$aged['failed'] = $aged['failed'] - $seconds;
	}
}
