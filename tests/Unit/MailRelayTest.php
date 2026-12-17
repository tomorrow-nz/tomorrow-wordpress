<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\MailRelay;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Tests\TestCase;

class MailRelayTest extends TestCase {

	public function test_a_server_that_passes_its_email_on_names_the_relay(): void {
		$this->assertSame( 'mail.example.nz', MailRelay::host( $this->postfix( "myhostname = web1\nrelayhost = [mail.example.nz]:2525\n" ) ) );
		$this->assertSame( 'mail.example.nz', MailRelay::host( $this->postfix( "relayhost=mail.example.nz\n" ) ) );
	}

	public function test_the_last_relay_named_is_the_one_postfix_uses(): void {
		$this->assertSame( 'second.example.nz', MailRelay::host( $this->postfix( "relayhost = first.example.nz\nrelayhost = [second.example.nz]:587\n" ) ) );
		$this->assertSame( '', MailRelay::host( $this->postfix( "relayhost = first.example.nz\nrelayhost =\n" ) ) );
	}

	public function test_a_server_that_delivers_its_own_email_has_no_relay(): void {
		$this->assertSame( '', MailRelay::host( $this->postfix( "myhostname = web1\n#relayhost = [mail.example.nz]:587\nrelayhost =\n" ) ) );
		$this->assertSame( '', MailRelay::host( $this->postfix( "myhostname = web1\n" ) ) );
	}

	public function test_a_relay_named_by_address_keeps_its_colons(): void {
		$this->assertSame( '2001:db8::25', MailRelay::host( $this->postfix( "relayhost = [2001:db8::25]:587\n" ) ) );
	}

	public function test_the_email_settings_warn_that_smtp2go_overrules_the_relay(): void {
		Functions\when( 'esc_html' )->alias( fn ( string $text ): string => htmlspecialchars( $text, ENT_QUOTES ) );

		$relay = 'mail.example.nz';

		ob_start();
		require Plugin::path( 'views/relay-warning.php' );
		$warning = (string) ob_get_clean();

		$this->assertStringContainsString( 'notice-warning', $warning );
		$this->assertStringContainsString( 'through a mail relay, mail.example.nz.', $warning );
	}

	public function test_a_server_whose_settings_cannot_be_read_claims_no_relay(): void {
		$this->assertSame( '', MailRelay::host( sys_get_temp_dir() . '/' . uniqid( 'missing' ) ) );
	}

	private function postfix( string $settings ): string {
		$file = tempnam( sys_get_temp_dir(), 'postfix' );

		file_put_contents( $file, $settings );

		return $file;
	}
}
