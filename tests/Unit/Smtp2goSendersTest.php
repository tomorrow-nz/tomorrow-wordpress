<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Admin\SenderSection;
use Tomorrow\WordPress\Check;
use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Features\SendWithSmtp2go;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Smtp2go\Senders;
use Tomorrow\WordPress\Tests\TestCase;

class Smtp2goSendersTest extends TestCase {

	private const DENIED = '{"request_id":"1","data":{"error":"You do not have permission to access this API endpoint","error_code":"E_ApiResponseCodes.ENDPOINT_PERMISSION_DENIED"}}';

	private array $replies = [];

	private array $asked = [];

	private array $transients = [];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_salt' )->justReturn( 'this-sites-keys' );
		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'home_url' )->justReturn( 'https://www.example.nz' );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( fn ( array $response ): int => $response['code'] );
		Functions\when( 'wp_remote_retrieve_body' )->alias( fn ( array $response ): string => $response['body'] );
		Functions\when( 'wp_remote_post' )->alias( function ( string $url, array $args ): array {
			$endpoint      = str_replace( 'https://api.smtp2go.com/v3/', '', $url );
			$this->asked[] = [ $endpoint, json_decode( $args['body'], true ) ];

			return $this->replies[ $endpoint ];
		} );
		Functions\when( 'get_transient' )->alias( fn ( string $name ): mixed => $this->transients[ $name ] ?? false );
		Functions\when( 'set_transient' )->alias( function ( string $name, mixed $value, int $seconds ): bool {
			$this->transients[ $name ] = $value;

			return true;
		} );

		$this->domains( [] );
		$this->singles( [] );
	}

	public function test_an_address_on_a_verified_domain_is_a_verified_sender(): void {
		$this->domains( [ [ 'example.nz', true, true ] ] );

		$sender = Senders::look( 'api-123', 'No-Reply@EXAMPLE.nz' );

		$this->assertTrue( $sender->isVerified() );
		$this->assertSame( 'example.nz', $sender->domain );
		$this->assertSame( [ [ 'domain/view', [ 'api_key' => 'api-123' ] ] ], $this->asked );
		$this->assertSame(
			[
				'Sender'             => [ CheckResult::Passed, 'No-Reply@EXAMPLE.nz is a verified sender.' ],
				'Domain'             => [ CheckResult::Passed, 'example.nz is verified.' ],
				'DKIM record'        => [ CheckResult::Passed, 'Verified' ],
				'Return path record' => [ CheckResult::Passed, 'Verified' ],
			],
			$this->rows( $sender->rows() ),
		);
	}

	public function test_an_address_verified_on_its_own_is_a_verified_sender(): void {
		$this->domains( [ [ 'tomorrowstudio.co.nz', true, true ] ] );
		$this->singles( [ [ 'no-reply@example.nz', true ] ] );

		$sender = Senders::look( 'api-123', 'no-reply@example.nz' );

		$this->assertTrue( $sender->isVerified() );
		$this->assertSame( [ 'single_sender_emails/view', [ 'api_key' => 'api-123', 'email_address' => 'no-reply@example.nz' ] ], $this->asked[1] );
		$this->assertSame(
			[
				'Sender' => [ CheckResult::Passed, 'no-reply@example.nz is a verified sender.' ],
				'Domain' => [ CheckResult::Unknown, 'example.nz is not in the SMTP2GO account. The address is verified on its own.' ],
			],
			$this->rows( $sender->rows() ),
		);
	}

	public function test_an_address_smtp2go_does_not_know_is_not_a_verified_sender(): void {
		$this->domains( [ [ 'tomorrowstudio.co.nz', true, true ] ] );
		$this->singles( [ [ 'no-reply@example.nz', false ] ] );

		$sender = Senders::look( 'api-123', 'no-reply@example.nz' );

		$this->assertFalse( $sender->isVerified() );
		$this->assertSame(
			[
				'Sender' => [ CheckResult::Failed, 'no-reply@example.nz is not a verified sender, so SMTP2GO will refuse email from it.' ],
				'Domain' => [ CheckResult::Failed, 'example.nz is not in the SMTP2GO account.' ],
			],
			$this->rows( $sender->rows() ),
		);
	}

	public function test_a_domain_whose_dns_records_are_not_verified_yet_says_which(): void {
		$this->domains( [ [ 'example.nz', true, false ] ] );

		$sender = Senders::look( 'api-123', 'no-reply@example.nz' );

		$this->assertFalse( $sender->isVerified() );
		$this->assertSame(
			[
				'Sender'             => [ CheckResult::Failed, 'no-reply@example.nz is not a verified sender, so SMTP2GO will refuse email from it.' ],
				'Domain'             => [ CheckResult::Failed, 'example.nz is in the SMTP2GO account, but its DNS records are not all verified.' ],
				'DKIM record'        => [ CheckResult::Passed, 'Verified' ],
				'Return path record' => [ CheckResult::Failed, 'Not verified' ],
			],
			$this->rows( $sender->rows() ),
		);
	}

	public function test_a_key_that_may_not_look_up_senders_leaves_it_unknown(): void {
		$this->replies['domain/view']               = [ 'code' => 400, 'body' => self::DENIED ];
		$this->replies['single_sender_emails/view'] = [ 'code' => 400, 'body' => self::DENIED ];

		$sender = Senders::look( 'api-123', 'no-reply@example.nz' );

		$this->assertFalse( $sender->isVerified() );
		$this->assertSame(
			[ 'Sender' => [ CheckResult::Unknown, 'SMTP2GO would not say whether no-reply@example.nz is verified: You do not have permission to access this API endpoint' ] ],
			$this->rows( $sender->rows() ),
		);
	}

	public function test_the_feature_looks_up_the_from_address_in_its_settings_once(): void {
		$this->domains( [ [ 'example.nz', true, true ] ] );
		$this->options['tomorrow_wordpress_smtp2go_api_key']      = Secret::seal( 'api-123' );
		$this->options['tomorrow_wordpress_smtp2go_from_address'] = 'no-reply@example.nz';

		$this->assertSame( 'no-reply@example.nz', SendWithSmtp2go::sender()->address );
		$this->assertTrue( SendWithSmtp2go::sender()->isVerified() );
		$this->assertCount( 1, $this->asked );
	}

	public function test_with_no_from_address_it_looks_up_the_one_wordpress_sends_as(): void {
		$this->options['tomorrow_wordpress_smtp2go_api_key'] = Secret::seal( 'api-123' );

		$sender = SendWithSmtp2go::sender();

		$this->assertSame( 'wordpress@example.nz', $sender->address );
		$this->assertFalse( $sender->isVerified() );
	}

	public function test_there_is_nothing_to_look_up_without_a_key(): void {
		$this->assertNull( SendWithSmtp2go::sender() );
		$this->assertSame( [], $this->asked );
	}

	public function test_the_email_page_gets_a_sender_section_only_when_there_is_a_key(): void {
		$sections = [];

		Functions\when( 'add_settings_section' )->alias( function ( string $id, string $title, callable $render, string $page ) use ( &$sections ): void {
			$sections[] = "{$page}: {$title}";
		} );

		new SenderSection()->register();
		$this->assertSame( [], $sections );

		$this->options['tomorrow_wordpress_smtp2go_api_key'] = Secret::seal( 'api-123' );

		new SenderSection()->register();
		$this->assertSame( [ 'tomorrow-email: Sender verification' ], $sections );
		$this->assertSame( [], $this->asked );
	}

	/**
	 * @param array<string, Check> $rows
	 */
	private function rows( array $rows ): array {
		return array_map( fn ( Check $check ): array => [ $check->result, $check->message ], $rows );
	}

	/**
	 * @param array<array{0: string, 1: bool, 2: bool}> $domains Each domain with whether its DKIM and return path records are verified.
	 */
	private function domains( array $domains ): void {
		$list = array_map( fn ( array $domain ): array => [ 'domain' => [ 'fulldomain' => $domain[0], 'dkim_verified' => $domain[1], 'rpath_verified' => $domain[2] ] ], $domains );

		$this->replies['domain/view'] = [ 'code' => 200, 'body' => json_encode( [ 'request_id' => '1', 'data' => [ 'domains' => $list ] ] ) ];
	}

	/**
	 * @param array<array{0: string, 1: bool}> $senders Each address with whether it is verified.
	 */
	private function singles( array $senders ): void {
		$list = array_map( fn ( array $sender ): array => [ 'email_address' => $sender[0], 'verified' => $sender[1] ], $senders );

		$this->replies['single_sender_emails/view'] = [ 'code' => 200, 'body' => json_encode( [ 'data' => [ 'request_id' => '1', 'senders' => $list ] ] ) ];
	}
}
