<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use RuntimeException;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Tests\TestCase;

class FeaturesTest extends TestCase {

	private const KEY = 'disable-comments';

	public function test_a_feature_uses_its_default_until_something_decides_otherwise(): void {
		$feature = Features::find( self::KEY );

		$this->assertTrue( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Standard, Features::source( $feature ) );
	}

	public function test_a_saved_setting_beats_the_default(): void {
		$feature = Features::find( self::KEY );

		Features::save( $feature, false );

		$this->assertFalse( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Setting, Features::source( $feature ) );
	}

	public function test_the_theme_beats_a_saved_setting(): void {
		$feature = Features::find( self::KEY );

		Features::save( $feature, true );
		Features::disable( self::KEY );

		$this->assertFalse( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Theme, Features::source( $feature ) );
	}

	public function test_saving_one_feature_keeps_the_others(): void {
		$this->options[ Features::OPTION ] = [ 'another' => false ];

		Features::save( Features::find( self::KEY ), false );

		$this->assertSame( [ self::KEY => false, 'another' => false ], $this->options[ Features::OPTION ] );
	}

	public function test_a_damaged_option_falls_back_to_the_defaults(): void {
		$this->options[ Features::OPTION ] = 'broken';

		$this->assertTrue( Features::isEnabled( Features::find( self::KEY ) ) );
	}

	public function test_every_feature_has_its_own_key(): void {
		$keys = array_column( Features::all(), 'key' );

		$this->assertSame( array_unique( $keys ), $keys );
		$this->assertNull( Features::find( 'missing' ) );
	}

	public function test_hooks_pass_as_many_arguments_as_the_method_takes(): void {
		Filters\expectAdded( 'comments_open' )->once()->with( Mockery::type( 'array' ), PHP_INT_MAX, 2 );
		Filters\expectAdded( 'init' )->once()->with( Mockery::type( 'array' ), PHP_INT_MAX, 0 );

		new Features()->start();
	}

	public function test_only_features_that_are_on_start(): void {
		new Features()->start();
		$this->assertNotFalse( has_filter( 'comments_open' ) );
	}

	public function test_a_feature_that_is_off_adds_no_hooks(): void {
		Features::disable( self::KEY );
		new Features()->start();

		$this->assertFalse( has_filter( 'comments_open' ) );
	}

	public function test_a_feature_that_fails_does_not_stop_the_site(): void {
		Functions\when( 'add_filter' )->alias( fn () => throw new RuntimeException( 'broken' ) );
		Functions\expect( 'error_log' )->once();

		new Features()->start();
	}
}
