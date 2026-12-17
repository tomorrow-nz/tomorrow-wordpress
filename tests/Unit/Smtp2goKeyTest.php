<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Features\SendWithSmtp2go;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Smtp2go\Key;
use Tomorrow\WordPress\Tests\TestCase;

class Smtp2goKeyTest extends TestCase {

	private const KEY_OPTION = 'tomorrow_wordpress_smtp2go_api_key';

	private const CAN_SEND = '{"request_id":"1","data":["/email/send","/stats/email_summary"]}';

	private const CANNOT_SEND = '{"request_id":"1","data":["/stats/email_summary"]}';

	private const REJECTED = '{"request_id":"1","data":{"error":"An API User matching the passed \'api_key\' was not found.","error_code":"E_ApiResponseCodes.API_EXCEPTION"}}';

	private const MAY_NOT_ASK = '{"request_id":"1","data":{"error":"You do not have permission to access this API endpoint","error_code":"E_ApiResponseCodes.ENDPOINT_PERMISSION_DENIED"}}';

	private array $reply = [ 'code' => 200, 'body' => self::CAN_SEND ];

	private array $asked = [];

	private array $transients = [];

	private array $kept = [];

	private bool $administrator = true;

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_salt' )->justReturn( 'this-sites-keys' );
		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'admin_url' )->alias( fn ( string $path = '' ): string => "https://example.nz/wp-admin/{$path}" );
		Functions\when( 'esc_html' )->alias( fn ( string $text ): string => htmlspecialchars( $text, ENT_QUOTES ) );
		Functions\when( 'esc_url' )->returnArg();
		Functions\when( 'current_user_can' )->alias( fn (): bool => $this->administrator );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( fn ( array $response ): int => $response['code'] );
		Functions\when( 'wp_remote_retrieve_body' )->alias( fn ( array $response ): string => $response['body'] );
		Functions\when( 'wp_remote_post' )->alias( function ( string $url ): array {
			$this->asked[] = $url;

			return $this->reply;
		} );
		Functions\when( 'get_transient' )->alias( fn ( string $name ): mixed => $this->transients[ $name ] ?? false );
		Functions\when( 'set_transient' )->alias( function ( string $name, mixed $value, int $seconds ): bool {
			$this->transients[ $name ] = $value;
			$this->kept[]              = $seconds;

			return true;
		} );
	}

	public function test_a_key_that_may_send_passes(): void {
		$this->assertSame( CheckResult::Passed, Key::check( 'api-123' )->result );
		$this->assertSame( [ 'https://api.smtp2go.com/v3/api_keys/permissions' ], $this->asked );
	}

	public function test_a_key_smtp2go_turns_down_fails_with_its_reason(): void {
		$this->reply = [ 'code' => 400, 'body' => self::REJECTED ];

		$check = Key::check( 'api-123' );

		$this->assertSame( CheckResult::Failed, $check->result );
		$this->assertSame( 'SMTP2GO turned down this site\'s API key: An API User matching the passed \'api_key\' was not found.', $check->message );
	}

	public function test_a_key_without_the_send_permission_fails(): void {
		$this->reply['body'] = self::CANNOT_SEND;

		$check = Key::check( 'api-123' );

		$this->assertSame( CheckResult::Failed, $check->result );
		$this->assertSame( 'This site\'s SMTP2GO API key is not allowed to send email. Give it the /email/send permission in SMTP2GO.', $check->message );
	}

	public function test_nothing_is_claimed_when_smtp2go_cannot_be_asked(): void {
		foreach ( [ [ 'code' => 500, 'body' => '' ], [ 'code' => 400, 'body' => self::MAY_NOT_ASK ], [ 'code' => 200, 'body' => '{"data":[]}' ] ] as $reply ) {
			$this->reply = $reply;

			$this->assertSame( CheckResult::Unknown, Key::check( 'api-123' )->result );
		}
	}

	public function test_a_fault_or_a_limit_at_smtp2go_is_not_read_as_a_key_turned_down(): void {
		foreach ( [ 500, 503, 429 ] as $code ) {
			$this->reply = [ 'code' => $code, 'body' => '{"request_id":"1","data":{"error":"Something went wrong, try again shortly","error_code":"E_ApiResponseCodes.NON_VALIDATING_IN_PAYLOAD"}}' ];

			$this->assertSame( CheckResult::Unknown, Key::check( 'api-123' )->result );
		}
	}

	public function test_an_administrator_is_told_that_the_key_cannot_send(): void {
		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );
		$this->reply                       = [ 'code' => 400, 'body' => self::REJECTED ];

		$feature = new SendWithSmtp2go();

		ob_start();
		$feature->warnOfKey();
		$feature->warnOfKey();
		$notice = (string) ob_get_clean();

		$this->assertSame( 2, substr_count( $notice, 'Email is not being sent. SMTP2GO turned down this site&#039;s API key: An API User matching the passed &#039;api_key&#039; was not found.' ) );
		$this->assertStringContainsString( 'options-general.php?page=tomorrow-email', $notice );
		$this->assertCount( 1, $this->asked );
		$this->assertSame( [ 300 ], $this->kept );
	}

	public function test_nobody_is_alarmed_while_smtp2go_cannot_be_asked(): void {
		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );
		$this->reply                       = [ 'code' => 500, 'body' => '' ];

		ob_start();
		new SendWithSmtp2go()->warnOfKey();

		$this->assertSame( '', ob_get_clean() );
		$this->assertSame( [ 300 ], $this->kept );
	}

	public function test_a_key_that_works_is_not_asked_about_again_for_an_hour(): void {
		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );

		$feature = new SendWithSmtp2go();

		ob_start();
		$feature->warnOfKey();
		$feature->warnOfKey();

		$this->assertSame( '', ob_get_clean() );
		$this->assertCount( 1, $this->asked );
		$this->assertSame( [ 3600 ], $this->kept );
	}

	public function test_nobody_else_and_no_site_without_a_key_is_asked_about(): void {
		$feature = new SendWithSmtp2go();

		ob_start();
		$feature->warnOfKey();

		$this->options[ self::KEY_OPTION ] = Secret::seal( 'api-123' );
		$this->administrator               = false;

		$feature->warnOfKey();

		$this->assertSame( '', ob_get_clean() );
		$this->assertSame( [], $this->asked );
	}
}
