<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\WordPress\Features\LimitLoginAttempts;
use Tomorrow\WordPress\Tests\TestCase;
use WP_Error;

#[RunTestsInSeparateProcesses]
class LimitLoginAttemptsTest extends TestCase {

	private LimitLoginAttempts $feature;

	private array $transients = [];

	protected function setUp(): void {
		parent::setUp();

		Mockery::mock( 'overload:WP_Error' );

		$this->feature    = new LimitLoginAttempts();
		$this->transients = [];

		$_SERVER['REMOTE_ADDR'] = '203.0.113.5';

		Functions\when( 'get_transient' )->alias( fn ( string $key ): mixed => $this->transients[ $key ] ?? false );
		Functions\when( 'set_transient' )->alias( function ( string $key, mixed $value ): bool {
			$this->transients[ $key ] = $value;

			return true;
		} );
		Functions\when( 'delete_transient' )->alias( function ( string $key ): bool {
			unset( $this->transients[ $key ] );

			return true;
		} );
	}

	public function test_sign_in_is_refused_after_too_many_wrong_passwords(): void {
		$this->fail_sign_in( 'nick', LimitLoginAttempts::ATTEMPTS - 1 );
		$this->assertSame( 'user', $this->feature->refuse( 'user', 'nick' ) );

		$this->fail_sign_in( 'nick', 1 );
		$this->assertInstanceOf( WP_Error::class, $this->feature->refuse( 'user', 'Nick' ) );
	}

	public function test_other_people_and_other_addresses_can_still_sign_in(): void {
		$this->fail_sign_in( 'nick', LimitLoginAttempts::ATTEMPTS );

		$this->assertSame( 'user', $this->feature->refuse( 'user', 'sam' ) );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.6';

		$this->assertSame( 'user', $this->feature->refuse( 'user', 'nick' ) );
	}

	public function test_signing_in_clears_the_count(): void {
		$this->fail_sign_in( 'nick', LimitLoginAttempts::ATTEMPTS - 1 );
		$this->feature->forget( 'nick' );
		$this->fail_sign_in( 'nick', 1 );

		$this->assertSame( 'user', $this->feature->refuse( 'user', 'nick' ) );
	}

	private function fail_sign_in( string $username, int $times ): void {
		foreach ( range( 1, $times ) as $attempt ) {
			$this->feature->count( $username );
		}
	}
}
