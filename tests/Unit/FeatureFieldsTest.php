<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Admin\FeatureFields;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Tests\TestCase;

class FeatureFieldsTest extends TestCase {

	public function test_comments_are_set_on_the_reading_screen(): void {
		Functions\expect( 'add_settings_field' )->once()->with( 'tomorrow_wordpress_disable_comments', 'Disable comments', \Mockery::any(), 'reading', 'default', \Mockery::any() );
		Functions\expect( 'register_setting' )->once()->with( 'reading', 'tomorrow_wordpress_disable_comments', \Mockery::any() );

		new FeatureFields()->register();
	}

	public function test_a_feature_the_theme_decides_is_shown_but_cannot_be_saved(): void {
		Features::enable( 'disable-comments' );

		Functions\expect( 'add_settings_field' )->once();
		Functions\expect( 'register_setting' )->never();

		new FeatureFields()->register();
	}

	public function test_a_box_that_was_not_ticked_is_saved_as_off(): void {
		$this->assertSame( '0', FeatureFields::sanitise( null ) );
		$this->assertSame( '1', FeatureFields::sanitise( '1' ) );
	}
}
