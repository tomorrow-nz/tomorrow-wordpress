<?php

namespace Tomorrow\WordPress\Tests\Unit;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\WordPress\Monitor\Fatal;
use Tomorrow\WordPress\Monitor\Message;
use Tomorrow\WordPress\Tests\MonitorTestCase;

#[RunTestsInSeparateProcesses]
class MonitorMessageTest extends MonitorTestCase {

	private const WHEN = 1797822240;

	protected function setUp(): void {
		parent::setUp();

		$this->define_folders();
	}

	public function test_a_fatal_error_reads_like_a_monitoring_alert(): void {
		$_SERVER['REQUEST_URI'] = '/shop/?colour=red';

		$message = Message::fatal( Fatal::from( self::ERROR ) );

		$this->assertSame( 'Fatal error on Example &amp; Co: Call to undefined function render_menu()', $message['text'] );
		$this->assertSame( [ 'header', 'section', 'section', 'context' ], array_column( $message['blocks'], 'type' ) );
		$this->assertSame( [ 'type' => 'plain_text', 'text' => 'Fatal error · Example & Co' ], $message['blocks'][0]['text'] );
		$this->assertSame( "*<https://example.nz/|example.nz>*\n```Call to undefined function render_menu()```", $message['blocks'][1]['text']['text'] );
		$this->assertSame( [
			"*Type*\nE_ERROR",
			"*Where*\n`wp-content/themes/shop-theme/functions.php:42`",
			"*Belongs to*\nshop-theme (theme)",
			"*Request*\n`GET /shop/?colour=…`",
			"*From*\nFront end",
			"*When*\n" . gmdate( Message::TIME, self::WHEN ),
		], array_column( $message['blocks'][2]['fields'], 'text' ) );
		$this->assertSame( 'PHP ' . PHP_VERSION . ' · WordPress 7.2 · Plugin 0.8.0', $message['blocks'][3]['elements'][0]['text'] );
	}

	public function test_slack_markup_in_the_error_is_escaped(): void {
		$message = Message::fatal( Fatal::from( [ 'message' => 'Bad <!channel> & `code` ```block``` <https://example.test|click>' ] + self::ERROR ) );

		$this->assertSame( "```Bad &lt;!channel&gt; &amp; 'code' '''block''' &lt;https://example.test|click&gt;```", explode( "\n", $message['blocks'][1]['text']['text'] )[1] );
		$this->assertStringNotContainsString( '<!channel>', $this->text( $message ) );
	}

	public function test_nothing_personal_is_in_the_message(): void {
		$_SERVER['REMOTE_ADDR']     = '203.0.113.5';
		$_SERVER['HTTP_COOKIE']     = 'wordpress_logged_in=sam-cookie';
		$_SERVER['HTTP_USER_AGENT'] = 'ExampleBrowser';
		$_SERVER['REQUEST_URI']     = '/checkout/?email=sam@example.nz&card=4111111111111111';
		$_POST                      = [ 'password' => 'hunter2' ];

		$text = $this->text( Message::fatal( Fatal::from( [ 'message' => "Uncaught Exception: No order for sam@example.nz\nStack trace:\n#0 charge('hunter2')" ] + self::ERROR ) ) );

		array_map( fn ( string $private ) => $this->assertStringNotContainsString( $private, $text ), [ '203.0.113.5', 'sam', 'hunter2', '4111', 'ExampleBrowser', 'nick', 'Stack trace' ] );

		unset( $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_COOKIE'], $_SERVER['HTTP_USER_AGENT'] );
		$_POST = [];
	}

	public function test_the_muted_notice_says_when_reports_start_again(): void {
		$message = Message::muted( self::WHEN );

		$this->assertSame( 'Errors muted · Example & Co', $message['blocks'][0]['text']['text'] );
		$this->assertStringContainsString( 'muted until ' . gmdate( 'g:i a', self::WHEN ), $message['blocks'][1]['text']['text'] );
	}

	public function test_a_test_message_is_labelled_as_one(): void {
		$message = Message::test();

		$this->assertSame( 'Test message · Example & Co', $message['blocks'][0]['text']['text'] );
		$this->assertStringStartsWith( 'Test message from Example &amp; Co', $message['text'] );
	}
}
