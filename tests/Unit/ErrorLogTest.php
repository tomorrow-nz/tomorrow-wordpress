<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\ErrorLog;
use Tomorrow\WordPress\Tests\TestCase;

class ErrorLogTest extends TestCase {

	private string $before;

	protected function setUp(): void {
		parent::setUp();

		$this->before = (string) ini_get( 'error_log' );

		Functions\when( 'trailingslashit' )->alias( fn ( string $path ): string => rtrim( $path, '/' ) . '/' );
	}

	protected function tearDown(): void {
		ini_set( 'error_log', $this->before );
		array_map( unlink( ... ), glob( ABSPATH . 'error-*.log' ) );

		parent::tearDown();
	}

	public function test_the_end_of_the_sites_own_log_is_shown(): void {
		$this->log( ABSPATH, implode( "\n", range( 1, 200 ) ) . "\n" );

		$lines = explode( "\n", ErrorLog::tail() );

		$this->assertCount( ErrorLog::LINES, $lines );
		$this->assertSame( '200', end( $lines ) );
	}

	public function test_a_log_outside_the_site_is_never_shown(): void {
		$file = $this->log( sys_get_temp_dir() . '/', "another site's error" );

		$this->assertNull( ErrorLog::path() );
		$this->assertSame( '', ErrorLog::tail() );

		unlink( $file );
	}

	public function test_no_log_is_not_a_problem(): void {
		ini_set( 'error_log', '' );

		$this->assertSame( '', ErrorLog::tail() );
	}

	private function log( string $folder, string $contents ): string {
		$file = $folder . 'error-' . uniqid() . '.log';

		file_put_contents( $file, $contents );
		ini_set( 'error_log', $file );

		return $file;
	}
}
