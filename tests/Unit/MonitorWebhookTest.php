<?php

namespace Tomorrow\WordPress\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tomorrow\WordPress\Monitor\EnvFile;
use Tomorrow\WordPress\Monitor\Webhook;
use Tomorrow\WordPress\Tests\MonitorTestCase;

class MonitorWebhookTest extends MonitorTestCase {

	private string $file = '';

	protected function setUp(): void {
		parent::setUp();

		$this->file = tempnam( sys_get_temp_dir(), 'env' );
	}

	protected function tearDown(): void {
		unlink( $this->file );

		parent::tearDown();
	}

	#[DataProvider( 'files' )]
	public function test_a_key_is_read_from_an_env_file( string $contents, string $expected ): void {
		file_put_contents( $this->file, $contents );

		$this->assertSame( $expected, EnvFile::value( Webhook::KEY, $this->file ) );
	}

	public static function files(): array {
		return [
			'plain'         => [ "APP=site\nTOMORROW_MONITOR_WEBHOOK=https://hooks.example.test/a\n", 'https://hooks.example.test/a' ],
			'double quoted' => [ 'TOMORROW_MONITOR_WEBHOOK="https://hooks.example.test/a"', 'https://hooks.example.test/a' ],
			'single quoted' => [ "TOMORROW_MONITOR_WEBHOOK='https://hooks.example.test/a' # monitor", 'https://hooks.example.test/a' ],
			'spaced'        => [ "export TOMORROW_MONITOR_WEBHOOK = https://hooks.example.test/a # monitor\r\n", 'https://hooks.example.test/a' ],
			'commented out' => [ '# TOMORROW_MONITOR_WEBHOOK=https://hooks.example.test/a', '' ],
			'longer name'   => [ 'OLD_TOMORROW_MONITOR_WEBHOOK=https://hooks.example.test/a', '' ],
			'empty'         => [ 'TOMORROW_MONITOR_WEBHOOK=', '' ],
			'absent'        => [ 'APP=site', '' ],
		];
	}

	public function test_a_missing_env_file_gives_nothing(): void {
		$this->assertSame( '', EnvFile::value( Webhook::KEY, "{$this->file}-missing" ) );
	}

	public function test_reading_the_file_leaves_the_environment_alone(): void {
		file_put_contents( $this->file, "APP=site\nTOMORROW_MONITOR_WEBHOOK=https://hooks.example.test/a" );
		$before = [ $_ENV, getenv() ];

		EnvFile::value( Webhook::KEY, $this->file );

		$this->assertSame( $before, [ $_ENV, getenv() ] );
	}

	public function test_the_webhook_must_be_a_web_address(): void {
		$this->assertTrue( Webhook::isSet() );

		$_ENV[ Webhook::KEY ] = 'not an address';
		$this->assertFalse( Webhook::isSet() );

		$_ENV[ Webhook::KEY ] = 'ftp://hooks.example.test/a';
		$this->assertFalse( Webhook::isSet() );

		unset( $_ENV[ Webhook::KEY ] );
		$this->assertFalse( Webhook::isSet() );
	}
}
