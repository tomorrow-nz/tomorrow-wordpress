<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Exception;
use Tomorrow\WordPress\Tests\TestCase;
use WP_Mail;

class MailTest extends TestCase {

	private const BODY = __DIR__ . '/../fixtures/mail/body.php';

	private const HEADER = __DIR__ . '/../fixtures/mail/header.html';

	private array $sent = [];

	protected function setUp(): void {
		parent::setUp();

		require_once dirname( __DIR__, 2 ) . '/lib/WP_Mail.php';

		Functions\when( 'wp_mail' )->alias( function ( ...$mail ): bool {
			$this->sent = $mail;

			return true;
		} );
	}

	public function test_it_sends_a_php_template_with_its_variables(): void {
		$sent = WP_Mail::init()
			->to( 'client@example.nz' )
			->subject( 'Order for {{ name }}' )
			->template( self::BODY, [ 'name' => 'Aroha' ] )
			->send();

		$this->assertTrue( $sent );
		$this->assertSame( [ 'client@example.nz' ], $this->sent[0] );
		$this->assertSame( 'Order for Aroha', $this->sent[1] );
		$this->assertSame( '<p>Hello Aroha</p>', $this->sent[2] );
	}

	public function test_html_templates_fill_in_their_placeholders_around_the_body(): void {
		$mail = WP_Mail::init()
			->templateHeader( self::HEADER, [ 'site' => 'Tomorrow' ] )
			->template( self::BODY, [ 'name' => 'Aroha' ] );

		$this->assertSame( '<h1>Tomorrow</h1><p>Hello Aroha</p>', $mail->render() );
	}

	public function test_headers_carry_the_sender_and_copied_recipients(): void {
		WP_Mail::init()
			->to( [ 'a@example.nz', 'b@example.nz' ] )
			->from( 'Studio <studio@example.nz>' )
			->cc( 'c@example.nz' )
			->bcc( [ 'd@example.nz' ] )
			->headers( 'Reply-To: reply@example.nz' )
			->template( self::BODY, [ 'name' => 'x' ] )
			->attach( self::BODY )
			->send();

		$this->assertSame( [ 'a@example.nz', 'b@example.nz' ], $this->sent[0] );
		$this->assertSame(
			[ 'Reply-To: reply@example.nz', 'Bcc: d@example.nz', 'Cc: c@example.nz', 'From: Studio <studio@example.nz>' ],
			$this->sent[3]
		);
		$this->assertSame( [ self::BODY ], $this->sent[4] );
	}

	public function test_html_is_the_content_type_only_while_sending(): void {
		Functions\expect( 'add_filter' )->once()->with( 'wp_mail_content_type', \Mockery::type( 'callable' ) );
		Functions\expect( 'remove_filter' )->once()->with( 'wp_mail_content_type', \Mockery::type( 'callable' ) );

		WP_Mail::init()->to( 'a@example.nz' )->template( self::BODY, [ 'name' => 'x' ] )->send();
	}

	public function test_plain_text_mail_leaves_the_content_type_alone(): void {
		Functions\expect( 'add_filter' )->never();

		WP_Mail::init()->to( 'a@example.nz' )->sendAsHTML( false )->template( self::BODY, [ 'name' => 'x' ] )->send();

		$this->assertSame( '<p>Hello x</p>', $this->sent[2] );
	}

	public function test_it_refuses_to_send_without_a_recipient_or_template(): void {
		foreach ( [ WP_Mail::init()->template( self::BODY ), WP_Mail::init()->to( 'a@example.nz' ) ] as $mail ) {
			try {
				$mail->send();
				$this->fail( 'Sent an incomplete email' );
			} catch ( Exception $refused ) {
				$this->assertSame( [], $this->sent );
			}
		}
	}

	public function test_a_missing_template_or_attachment_is_refused(): void {
		foreach ( [ 'template', 'templateHeader', 'templateFooter', 'attach' ] as $method ) {
			try {
				WP_Mail::init()->$method( '/nowhere/missing.php' );
				$this->fail( "{$method} accepted a missing file" );
			} catch ( Exception $refused ) {
				$this->addToAssertionCount( 1 );
			}
		}
	}
}
