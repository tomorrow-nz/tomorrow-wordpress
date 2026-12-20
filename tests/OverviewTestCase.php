<?php

namespace Tomorrow\WordPress\Tests;

use Brain\Monkey\Functions;
use DateTimeImmutable;
use DateTimeZone;

abstract class OverviewTestCase extends TestCase {

	protected const NOW = '2026-03-10 15:30:00';

	protected array $transients = [];

	protected array $kept = [];

	protected array $capabilities = [];

	protected function setUp(): void {
		parent::setUp();

		$this->transients   = [];
		$this->kept         = [];
		$this->capabilities = [];

		Functions\stubEscapeFunctions();
		Functions\when( 'get_transient' )->alias( fn ( string $name ): mixed => $this->transients[ $name ] ?? false );
		Functions\when( 'set_transient' )->alias( function ( string $name, mixed $value, int $seconds ): bool {
			$this->transients[ $name ] = $value;
			$this->kept[ $name ]       = $seconds;

			return true;
		} );
		Functions\when( 'delete_transient' )->alias( function ( string $name ): bool {
			unset( $this->transients[ $name ] );

			return true;
		} );
		Functions\when( 'current_user_can' )->alias( fn ( string $capability, mixed ...$about ): bool => in_array( $capability, $this->capabilities, true ) );
		Functions\when( 'current_datetime' )->alias( fn (): DateTimeImmutable => new DateTimeImmutable( self::NOW, new DateTimeZone( 'Pacific/Auckland' ) ) );
		Functions\when( 'admin_url' )->alias( fn ( string $path = '' ): string => "https://example.nz/wp-admin/{$path}" );
		Functions\when( 'self_admin_url' )->alias( fn ( string $path = '' ): string => "https://example.nz/wp-admin/{$path}" );
		Functions\when( 'get_bloginfo' )->justReturn( 'Example & Co' );
		Functions\when( 'home_url' )->alias( fn ( string $path = '' ): string => "https://example.nz{$path}" );
		Functions\when( 'number_format_i18n' )->alias( fn ( int|float $number ): string => number_format( $number ) );
		Functions\when( 'human_time_diff' )->justReturn( '3 days' );
		Functions\when( 'wp_date' )->alias( fn ( string $format, ?int $time = null ): string => gmdate( $format, $time ?? strtotime( self::NOW ) ) );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
		Functions\when( 'get_file_data' )->justReturn( [ 'value' => '1.0.0' ] );
		Functions\when( 'plugins_url' )->alias( fn ( string $file ): string => "https://example.nz/wp-content/plugins/tomorrow-wordpress/{$file}" );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );

		parent::tearDown();
	}
}
