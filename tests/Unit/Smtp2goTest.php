<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPMailer\PHPMailer\Exception;
use ReflectionMethod;
use stdClass;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\SendWithSmtp2go;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Smtp2go\Mailer;
use Tomorrow\WordPress\Smtp2go\Option;
use Tomorrow\WordPress\Smtp2go\OldKey;
use Tomorrow\WordPress\Tests\TestCase;

class Smtp2goTest extends TestCase {

	private const KEY_OPTION = 'tomorrow_wordpress_smtp2go_api_key';

	private const THEIR_CIPHER = 'AES-256-CTR';

	private array $request = [];

	private array $response = [ 'code' => 200, 'body' => '{"data":{"succeeded":1,"failed":0}}' ];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_salt' )->justReturn( 'this-sites-keys' );
		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'network_home_url' )->justReturn( 'https://www.example.nz' );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( fn (): int => $this->response['code'] );
		Functions\when( 'wp_remote_retrieve_body' )->alias( fn (): string => $this->response['body'] );
		Functions\when( 'wp_remote_post' )->alias( function ( string $url, array $args ): array {
			$this->request = [ 'url' => $url, 'body' => json_decode( $args['body'], true ) ];

			return [];
		} );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['phpmailer'] );

		parent::tearDown();
	}

	public function test_an_email_is_handed_to_smtp2go_with_everything_wordpress_gave_it(): void {
		$file = tempnam( sys_get_temp_dir(), 'quote' );
		file_put_contents( $file, 'PDF' );

		$mailer = $this->mailer();
		$mailer->setFrom( 'forms@example.nz', 'Example, Company' );
		$mailer->addAddress( 'julie@example.nz', 'Julie' );
		$mailer->addCC( 'copy@example.nz' );
		$mailer->addBCC( 'hidden@example.nz' );
		$mailer->addReplyTo( 'visitor@example.nz', 'A Visitor' );
		$mailer->addAttachment( $file, 'quote.pdf', 'base64', 'application/pdf' );
		$mailer->isHTML( true );
		$mailer->Subject = 'New enquiry';
		$mailer->Body    = '<p>Hello</p>';
		$mailer->AltBody = 'Hello';

		$this->assertTrue( $mailer->send() );

		unlink( $file );

		$this->assertSame( 'https://api.smtp2go.com/v3/email/send', $this->request['url'] );
		$this->assertSame( [
			'api_key'        => 'api-123',
			'sender'         => '"Example, Company" <forms@example.nz>',
			'to'             => [ '"Julie" <julie@example.nz>' ],
			'cc'             => [ 'copy@example.nz' ],
			'bcc'            => [ 'hidden@example.nz' ],
			'subject'        => 'New enquiry',
			'html_body'      => '<p>Hello</p>',
			'text_body'      => 'Hello',
			'custom_headers' => [ [ 'header' => 'Reply-To', 'value' => '"A Visitor" <visitor@example.nz>' ] ],
			'attachments'    => [ [ 'filename' => 'quote.pdf', 'fileblob' => base64_encode( 'PDF' ), 'mimetype' => 'application/pdf' ] ],
		], $this->request['body'] );
	}

	public function test_an_image_embedded_in_the_email_is_sent_inline_under_its_content_id(): void {
		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->addStringEmbeddedImage( 'PNG', 'logo', 'logo.png', 'base64', 'image/png' );
		$mailer->addStringAttachment( 'PDF', 'quote.pdf', 'base64', 'application/pdf' );
		$mailer->isHTML( true );
		$mailer->Subject = 'New enquiry';
		$mailer->Body    = '<img src="cid:logo">';

		$mailer->send();

		$this->assertSame( [ [ 'filename' => 'logo', 'fileblob' => base64_encode( 'PNG' ), 'mimetype' => 'image/png' ] ], $this->request['body']['inlines'] );
		$this->assertSame( [ [ 'filename' => 'quote.pdf', 'fileblob' => base64_encode( 'PDF' ), 'mimetype' => 'application/pdf' ] ], $this->request['body']['attachments'] );
	}

	public function test_an_inline_file_without_a_content_id_keeps_its_filename(): void {
		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->addStringAttachment( 'PNG', 'logo.png', 'base64', 'image/png', 'inline' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( 'logo.png', $this->request['body']['inlines'][0]['filename'] );
	}

	public function test_an_image_embedded_under_the_content_id_0_keeps_it(): void {
		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->addStringEmbeddedImage( 'PNG', '0', 'logo.png', 'base64', 'image/png' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '0', $this->request['body']['inlines'][0]['filename'] );
	}

	public function test_a_file_added_without_saying_how_it_is_shown_is_still_attached(): void {
		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->addStringAttachment( 'PDF', 'quote.pdf', 'base64', 'application/pdf', '' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( [ 'quote.pdf' ], array_column( $this->request['body']['attachments'], 'filename' ) );
	}

	public function test_several_reply_to_addresses_share_one_header(): void {
		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->addReplyTo( 'visitor@example.nz', 'A Visitor' );
		$mailer->addReplyTo( 'office@example.nz' );
		$mailer->Subject = 'New enquiry';
		$mailer->Body    = 'Hello';

		$mailer->send();

		$this->assertSame( [ [ 'header' => 'Reply-To', 'value' => '"A Visitor" <visitor@example.nz>, office@example.nz' ] ], $this->request['body']['custom_headers'] );
	}

	public function test_a_forced_sender_replaces_the_emails_own_address_and_keeps_its_name(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::ForceSender );
		$mailer->setFrom( 'visitor@gmail.test', 'A Visitor' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '"A Visitor" <no-reply@example.nz>', $this->request['body']['sender'] );
		$this->assertSame( [ [ 'header' => 'Reply-To', 'value' => '"A Visitor" <visitor@gmail.test>' ] ], $this->request['body']['custom_headers'] );
	}

	public function test_a_forced_sender_leaves_the_emails_own_reply_to_alone(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::ForceSender );
		$mailer->setFrom( 'forms@elsewhere.test', 'Forms' );
		$mailer->addReplyTo( 'visitor@gmail.test' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '"Forms" <no-reply@example.nz>', $this->request['body']['sender'] );
		$this->assertSame( [ [ 'header' => 'Reply-To', 'value' => 'visitor@gmail.test' ] ], $this->request['body']['custom_headers'] );
	}

	public function test_there_is_nothing_to_force_without_a_from_address_in_the_settings(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', '', '', Option::ForceSender );
		$mailer->setFrom( 'forms@example.nz', 'Forms' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '"Forms" <forms@example.nz>', $this->request['body']['sender'] );
		$this->assertArrayNotHasKey( 'custom_headers', $this->request['body'] );
	}

	public function test_fast_accept_asks_smtp2go_not_to_wait(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::FastAccept );
		$mailer->setFrom( 'forms@example.nz', 'Forms' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertTrue( $this->request['body']['fastaccept'] );
		$this->assertSame( '"Forms" <forms@example.nz>', $this->request['body']['sender'] );
	}

	public function test_a_plain_email_from_wordpress_itself_goes_out_as_the_sender_in_the_settings(): void {
		$mailer = $this->mailer();
		$mailer->setFrom( 'wordpress@example.nz', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Subject = 'Password reset';
		$mailer->Body    = 'Follow this link';

		$mailer->send();

		$this->assertSame( [
			'api_key'   => 'api-123',
			'sender'    => '"Example Company" <no-reply@example.nz>',
			'to'        => [ 'julie@example.nz' ],
			'subject'   => 'Password reset',
			'text_body' => 'Follow this link',
		], $this->request['body'] );
	}

	public function test_an_email_smtp2go_refuses_fails_with_its_reason(): void {
		$this->response = [ 'code' => 400, 'body' => '{"data":{"error":"The sender domain is not verified","error_code":"E_ApiResponseCodes.NON_VALIDATING_IN_PAYLOAD"}}' ];

		$mailer = $this->mailer();
		$mailer->setFrom( 'wordpress@example.nz', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'SMTP2GO did not take the email: The sender domain is not verified' );

		$mailer->send();
	}

	public function test_an_email_that_could_not_reach_smtp2go_is_tried_once_more(): void {
		foreach ( [ 'cURL error 6: Could not resolve host: api.smtp2go.com', 'cURL error 7: Failed to connect to api.smtp2go.com port 443' ] as $failure ) {
			$attempts = $this->attempts( $failure, [] );

			$mailer = $this->mailer();
			$mailer->addAddress( 'julie@example.nz' );
			$mailer->Body = 'Hello';

			$this->assertTrue( $mailer->send() );
			$this->assertSame( 2, $attempts->count );
		}
	}

	public function test_an_email_smtp2go_may_have_taken_is_not_sent_again(): void {
		$failures = [
			'cURL error 28: Operation timed out after 15001 milliseconds with 0 bytes received',
			'cURL error 52: Empty reply from server',
			'cURL error 56: Recv failure: Connection reset by peer',
		];

		foreach ( $failures as $failure ) {
			$attempts = $this->attempts( $failure, $failure );

			$mailer = $this->mailer();
			$mailer->addAddress( 'julie@example.nz' );
			$mailer->Body = 'Hello';

			try {
				$mailer->send();
				$this->fail( 'The email was reported as sent.' );
			} catch ( Exception $exception ) {
				$this->assertStringContainsString( $failure, $exception->getMessage() );
			}

			$this->assertSame( 1, $attempts->count );
		}
	}

	public function test_a_bare_from_address_still_gets_the_replies_when_the_sender_is_forced(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::ForceSender );
		$mailer->setFrom( 'visitor@gmail.test', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '"Example Company" <no-reply@example.nz>', $this->request['body']['sender'] );
		$this->assertSame( [ [ 'header' => 'Reply-To', 'value' => 'visitor@gmail.test' ] ], $this->request['body']['custom_headers'] );
	}

	public function test_an_address_at_another_site_that_starts_like_wordpress_s_own_still_gets_the_replies(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::ForceSender );
		$mailer->setFrom( 'wordpress@another.test', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( [ [ 'header' => 'Reply-To', 'value' => 'wordpress@another.test' ] ], $this->request['body']['custom_headers'] );
	}

	public function test_nobody_is_sent_replies_for_the_address_wordpress_makes_up(): void {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company', Option::ForceSender );
		$mailer->setFrom( 'wordpress@example.nz', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$mailer->send();

		$this->assertSame( '"Example Company" <no-reply@example.nz>', $this->request['body']['sender'] );
		$this->assertArrayNotHasKey( 'custom_headers', $this->request['body'] );
	}

	public function test_an_email_smtp2go_refused_is_not_sent_again(): void {
		$attempts       = 0;
		$this->response = [ 'code' => 400, 'body' => '{"data":{"error":"Sender not verified"}}' ];

		Functions\when( 'wp_remote_post' )->alias( function () use ( &$attempts ): array {
			++$attempts;

			return [];
		} );

		$mailer = $this->mailer();
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		try {
			$mailer->send();
		} catch ( \Exception ) {
			$this->assertSame( 1, $attempts );
		}
	}

	public function test_an_email_smtp2go_could_not_deliver_to_anyone_fails(): void {
		$this->response = [ 'code' => 200, 'body' => '{"data":{"succeeded":0,"failed":1,"failures":["julie@example.nz is not a valid address"]}}' ];

		$mailer = $this->mailer();
		$mailer->setFrom( 'wordpress@example.nz', 'WordPress' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';

		$this->expectExceptionMessage( 'SMTP2GO did not take the email: julie@example.nz is not a valid address' );

		$mailer->send();
	}

	public function test_wordpress_sends_with_our_mailer_once_there_is_a_key(): void {
		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );

		Functions\when( 'is_email' )->justReturn( true );

		$feature = new SendWithSmtp2go();

		$this->assertNull( $feature->useMailer( null ) );
		$this->assertInstanceOf( Mailer::class, $GLOBALS['phpmailer'] );

		$GLOBALS['phpmailer']->isMail();
		$feature->route( $GLOBALS['phpmailer'] );

		$this->assertSame( 'smtp2go', $GLOBALS['phpmailer']->Mailer );
	}

	public function test_the_ways_of_sending_ticked_in_the_settings_reach_the_mailer(): void {
		$this->options[ self::KEY_OPTION ]                           = Secret::seal( 'api-123' );
		$this->options['tomorrow_wordpress_smtp2go_from_address'] = 'no-reply@example.nz';
		$this->options['tomorrow_wordpress_smtp2go_force_from']   = '1';
		$this->options['tomorrow_wordpress_smtp2go_fast_accept']  = '1';

		Functions\when( 'is_email' )->justReturn( true );

		$feature = new SendWithSmtp2go();
		$feature->useMailer( null );

		$mailer = $GLOBALS['phpmailer'];
		$mailer->setFrom( 'visitor@gmail.test', 'A Visitor' );
		$mailer->addAddress( 'julie@example.nz' );
		$mailer->Body = 'Hello';
		$feature->route( $mailer );
		$mailer->send();

		$this->assertSame( '"A Visitor" <no-reply@example.nz>', $this->request['body']['sender'] );
		$this->assertTrue( $this->request['body']['fastaccept'] );
	}

	public function test_it_overrules_a_mailer_another_plugin_pointed_at_a_mail_relay(): void {
		$mailer = new Mailer( true );
		$mailer->isSMTP();

		new SendWithSmtp2go()->route( $mailer );

		$hook = new ReflectionMethod( SendWithSmtp2go::class, 'route' )->getAttributes( Hook::class )[0]->newInstance();

		$this->assertSame( 'smtp2go', $mailer->Mailer );
		$this->assertSame( PHP_INT_MAX, $hook->priority );
	}

	public function test_wordpress_keeps_its_own_mailer_while_there_is_no_key(): void {
		new SendWithSmtp2go()->useMailer( null );

		$this->assertArrayNotHasKey( 'phpmailer', $GLOBALS );
	}

	public function test_a_key_from_another_site_counts_as_no_key(): void {
		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );

		Functions\when( 'wp_salt' )->justReturn( 'a-copy-of-the-site' );

		new SendWithSmtp2go()->useMailer( null );

		$this->assertArrayNotHasKey( 'phpmailer', $GLOBALS );
	}

	public function test_an_email_that_fails_is_noted_in_the_activity_log_once_a_day(): void {
		$error = new class() {

			public function get_error_message(): string {
				return 'SMTP2GO did not take the email: The sender domain is not verified';
			}
		};

		new SendWithSmtp2go()->noteFailure( $error );
		new SendWithSmtp2go()->noteFailure( $error );

		$this->assertSame( [ 'An email could not be sent. SMTP2GO did not take the email: The sender domain is not verified' ], array_column( ActivityLog::all(), 'message' ) );
	}

	public function test_it_reads_the_key_the_smtp2go_plugin_encrypted(): void {
		$this->options['smtp2go_api_key'] = $this->theirs( 'api-456' );

		$this->assertSame( 'api-456', OldKey::read() );
	}

	public function test_a_key_the_smtp2go_plugin_left_readable_or_cannot_decrypt(): void {
		$this->options['smtp2go_api_key'] = 'api-789';
		$this->assertSame( 'api-789', OldKey::read() );

		$this->options['smtp2go_api_key'] = $this->theirs( 'api-456', 'a-wp-config-that-has-since-changed' );
		$this->assertSame( '', OldKey::read() );

		unset( $this->options['smtp2go_api_key'] );
		$this->assertSame( '', OldKey::read() );
	}

	public function test_it_takes_over_the_smtp2go_plugins_key_and_sender(): void {
		$deactivated = [];
		Functions\when( 'deactivate_plugins' )->alias( function ( string $plugin ) use ( &$deactivated ): void {
			$deactivated[] = $plugin;
		} );

		$this->options += [
			'active_plugins'       => [ 'smtp2go/smtp2go-wordpress-plugin.php' ],
			'smtp2go_enabled'      => '1',
			'smtp2go_api_key'      => $this->theirs( 'api-456' ),
			'smtp2go_from_address' => 'no-reply@example.nz',
			'smtp2go_from_name'    => 'Example Company',
			'smtp2go_force_from_address' => true,
			'smtp2go_use_fast_accept'    => '',
		];

		new Features()->start();

		$feature = Features::find( 'smtp2go' );

		$this->assertTrue( Features::isEnabled( $feature ) );
		$this->assertSame( 'api-456', Secret::open( $feature->setting( 'api_key' ) ) );
		$this->assertSame( 'no-reply@example.nz', $feature->setting( 'from_address' ) );
		$this->assertSame( 'Example Company', $feature->setting( 'from_name' ) );
		$this->assertSame( '1', $feature->setting( 'force_from' ) );
		$this->assertSame( '', $feature->setting( 'fast_accept' ) );
		$this->assertSame( [ 'smtp2go/smtp2go-wordpress-plugin.php' ], $deactivated );
	}

	public function test_it_leaves_the_smtp2go_plugin_running_where_its_key_cannot_be_read(): void {
		Functions\expect( 'deactivate_plugins' )->never();

		$this->options += [
			'active_plugins'  => [ 'smtp2go/smtp2go-wordpress-plugin.php' ],
			'smtp2go_enabled' => '1',
			'smtp2go_api_key' => $this->theirs( 'api-456', 'a-wp-config-that-has-since-changed' ),
		];

		new Features()->start();

		$this->assertFalse( Features::isEnabled( Features::find( 'smtp2go' ) ) );
	}

	public function test_it_leaves_the_smtp2go_plugin_alone_where_that_was_not_sending(): void {
		Functions\expect( 'deactivate_plugins' )->never();

		$this->options += [
			'active_plugins'  => [ 'smtp2go/smtp2go-wordpress-plugin.php' ],
			'smtp2go_api_key' => $this->theirs( 'api-456' ),
		];

		new Features()->start();

		$this->assertFalse( Features::isEnabled( Features::find( 'smtp2go' ) ) );
	}

	/**
	 * Counts the sends, the first of which fails the way WordPress reports it, and the next gets this answer.
	 */
	private function attempts( string $failure, mixed $next ): stdClass {
		$attempts = (object) [ 'count' => 0 ];
		$error    = new class( $failure ) {

			public function __construct( private string $message ) {}

			public function get_error_message(): string {
				return $this->message;
			}
		};

		Functions\when( 'is_wp_error' )->alias( fn ( mixed $response ): bool => is_object( $response ) );
		Functions\when( 'wp_remote_post' )->alias( function () use ( $attempts, $error, $next ): mixed {
			return 1 === ++$attempts->count || is_string( $next ) ? $error : $next;
		} );

		return $attempts;
	}

	private function mailer(): Mailer {
		$mailer = new Mailer( true );
		$mailer->through( 'api-123', 'no-reply@example.nz', 'Example Company' );

		return $mailer;
	}

	/**
	 * A key as the SMTP2GO plugin saves it, locked with the password it falls back to when wp-config.php has none.
	 */
	private function theirs( string $key, string $password = 'default-key-not-secure' ): string {
		$vector = random_bytes( openssl_cipher_iv_length( self::THEIR_CIPHER ) );

		return base64_encode( $vector . openssl_encrypt( $key, self::THEIR_CIPHER, $password, 0, $vector ) );
	}
}
