<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Admin\FeatureFields;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Tests\TestCase;

class FeatureFieldsTest extends TestCase {

	private array $rows = [];

	private array $settings = [];

	private array $grouped = [];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_key' )->alias( 'strtolower' );
		Functions\when( 'add_settings_field' )->alias( function ( string $id, string $title, callable $render, string $page, string $section, array $row ): void {
			$this->rows[]            = "{$page}: {$title}";
			$this->grouped[ $title ] = array_column( $row['features'], 'key' );
		} );
		Functions\when( 'register_setting' )->alias( function ( string $page, string $option ): void {
			$this->settings[ $option ] = $page;
		} );
	}

	public function test_features_share_a_row_with_their_group_on_the_screen_they_belong_to(): void {
		new FeatureFields()->register();

		$this->assertSame( [ 'tomorrow-security: Security', 'tomorrow-security: Signing in', 'tomorrow-security: Monitoring', 'general: Admin area', 'general: Test sites', 'general: Forms', 'writing: Content', 'writing: Post lists', 'reading: Content', 'reading: Test sites', 'media: Uploads', 'tomorrow-email: Email' ], $this->rows );
		$this->assertSame( 'reading', $this->settings['tomorrow_wordpress_disable_comments'] );
		$this->assertSame( 'tomorrow-security', $this->settings['tomorrow_wordpress_move_login_value'] );
		$this->assertSame( 'writing', $this->settings['tomorrow_wordpress_order_posts_types'] );
		$this->assertSame( 'tomorrow-email', $this->settings['tomorrow_wordpress_smtp2go_api_key'] );
		$this->assertCount( count( Features::all() ) + 7, $this->settings );
	}

	public function test_everything_about_email_is_in_one_row(): void {
		new FeatureFields()->register();

		$this->assertSame( [ 'smtp2go', 'hold-local-email' ], $this->grouped['Email'] );
	}

	public function test_our_own_screens_are_pages_in_the_settings_menu(): void {
		$pages = [];

		Functions\when( 'add_options_page' )->alias( function ( string $title, string $menu, string $capability, string $slug ) use ( &$pages ): void {
			$pages[] = "{$menu}: {$slug} ({$capability})";
		} );

		new FeatureFields()->addPages();

		$this->assertSame( [ 'Security: tomorrow-security (manage_options)', 'Email: tomorrow-email (manage_options)' ], $pages );
	}

	public function test_the_tooltip_styles_load_only_on_the_screens_with_features(): void {
		$styled = [];

		Functions\when( 'get_file_data' )->justReturn( [ 'value' => '1.0.0' ] );
		Functions\when( 'plugins_url' )->alias( fn ( string $file ): string => "https://example.nz/wp-content/plugins/tomorrow-wordpress/{$file}" );
		Functions\when( 'wp_enqueue_style' )->alias( function ( string $handle, string $url ) use ( &$styled ): void {
			$styled[] = basename( $url );
		} );

		new FeatureFields()->style( 'settings_page_tomorrow-security' );
		new FeatureFields()->style( 'options-media.php' );
		new FeatureFields()->style( 'options-general.php' );
		new FeatureFields()->style( 'settings_page_tomorrow-wordpress' );
		new FeatureFields()->style( 'edit.php' );

		$this->assertSame( [ 'settings.css', 'settings.css', 'settings.css' ], $styled );
	}

	public function test_the_styles_get_a_new_address_whenever_the_file_changes(): void {
		$version = '';

		Functions\when( 'get_file_data' )->justReturn( [ 'value' => '1.0.0' ] );
		Functions\when( 'plugins_url' )->returnArg();
		Functions\when( 'wp_enqueue_style' )->alias( function ( string $handle, string $url, array $needs, string $stamp ) use ( &$version ): void {
			$version = $stamp;
		} );

		new FeatureFields()->style( 'settings_page_tomorrow-security' );

		$this->assertSame( (string) filemtime( dirname( __DIR__, 2 ) . '/assets/settings.css' ), $version );
	}

	public function test_a_feature_the_theme_decides_cannot_be_saved(): void {
		Features::enable( 'disable-comments' );

		new FeatureFields()->register();

		$this->assertContains( 'reading: Content', $this->rows );
		$this->assertArrayNotHasKey( 'tomorrow_wordpress_disable_comments', $this->settings );
	}

	public function test_a_box_that_was_not_ticked_is_saved_as_off(): void {
		$this->assertSame( '0', FeatureFields::sanitise( null ) );
		$this->assertSame( '1', FeatureFields::sanitise( '1' ) );
	}
}
