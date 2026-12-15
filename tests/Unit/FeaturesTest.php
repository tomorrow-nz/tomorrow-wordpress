<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use RuntimeException;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\DisableComments;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Tests\TestCase;

class FeaturesTest extends TestCase {

	public function test_a_feature_uses_its_default_until_something_decides_otherwise(): void {
		$feature = new DisableComments();

		$this->assertTrue( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Standard, Features::source( $feature ) );
	}

	public function test_a_saved_setting_beats_the_default(): void {
		$feature = new DisableComments();

		Features::save( $feature, false );

		$this->assertFalse( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Setting, Features::source( $feature ) );
	}

	public function test_the_theme_beats_a_saved_setting(): void {
		$feature = new DisableComments();

		Features::save( $feature, true );
		Features::disable( DisableComments::KEY );

		$this->assertFalse( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Theme, Features::source( $feature ) );
	}

	public function test_saving_one_feature_keeps_the_others(): void {
		$this->options[ Features::OPTION ] = [ 'another' => false ];

		Features::save( new DisableComments(), false );

		$this->assertSame( [ DisableComments::KEY => false, 'another' => false ], $this->options[ Features::OPTION ] );
	}

	public function test_a_damaged_option_falls_back_to_the_defaults(): void {
		$this->options[ Features::OPTION ] = 'broken';

		$this->assertTrue( Features::isEnabled( new DisableComments() ) );
	}

	public function test_only_features_that_are_on_start(): void {
		Features::start();
		$this->assertNotFalse( has_filter( 'comments_open' ) );
	}

	public function test_a_feature_that_is_off_adds_no_hooks(): void {
		Features::disable( DisableComments::KEY );
		Features::start();

		$this->assertFalse( has_filter( 'comments_open' ) );
	}

	public function test_a_feature_that_fails_does_not_stop_the_site(): void {
		Functions\when( 'add_action' )->alias( fn () => throw new RuntimeException( 'broken' ) );
		Functions\expect( 'error_log' )->once();

		Features::start();
	}
}
