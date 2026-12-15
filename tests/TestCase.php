<?php

namespace Tomorrow\WordPress\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as BaseTestCase;
use ReflectionClass;
use Tomorrow\WordPress\Features;

abstract class TestCase extends BaseTestCase {

	use MockeryPHPUnitIntegration;

	protected array $options = [];

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->options = [];

		new ReflectionClass( Features::class )->setStaticPropertyValue( 'overrides', [] );

		Functions\when( 'get_option' )->alias( fn ( string $name, mixed $default = false ): mixed => $this->options[ $name ] ?? $default );
		Functions\when( 'update_option' )->alias( function ( string $name, mixed $value ): bool {
			$this->options[ $name ] = $value;

			return true;
		} );
		Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'user_login' => 'nick' ] );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
