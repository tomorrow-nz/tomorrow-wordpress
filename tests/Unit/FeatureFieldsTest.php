<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Admin\FeatureFields;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Tests\TestCase;

class FeatureFieldsTest extends TestCase {

	private array $rows = [];

	private array $settings = [];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'add_settings_field' )->alias( function ( string $id, string $title, callable $render, string $page ): void {
			$this->rows[] = "{$page}: {$title}";
		} );
		Functions\when( 'register_setting' )->alias( function ( string $page, string $option ): void {
			$this->settings[ $option ] = $page;
		} );
	}

	public function test_features_share_a_row_with_their_group_on_the_screen_they_belong_to(): void {
		new FeatureFields()->register();

		$this->assertSame( [ 'general: Security', 'general: Dashboard', 'general: Email', 'writing: Revisions', 'writing: Emoji', 'writing: Editor', 'reading: Comments', 'reading: Test sites', 'media: Large images', 'media: SVG images' ], $this->rows );
		$this->assertSame( 'reading', $this->settings['tomorrow_wordpress_disable_comments'] );
		$this->assertSame( 'general', $this->settings['tomorrow_wordpress_move_login_value'] );
		$this->assertCount( count( Features::all() ) + 1, $this->settings );
	}

	public function test_a_feature_the_theme_decides_cannot_be_saved(): void {
		Features::enable( 'disable-comments' );

		new FeatureFields()->register();

		$this->assertContains( 'reading: Comments', $this->rows );
		$this->assertArrayNotHasKey( 'tomorrow_wordpress_disable_comments', $this->settings );
	}

	public function test_a_box_that_was_not_ticked_is_saved_as_off(): void {
		$this->assertSame( '0', FeatureFields::sanitise( null ) );
		$this->assertSame( '1', FeatureFields::sanitise( '1' ) );
	}
}
