<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\Forms\Emails;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\RunForms;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
class RunFormsTest extends TestCase {

	private const KEY = 'forms';

	private const ADVANCED_FORMS = 'advanced-forms-pro/advanced-forms.php';

	public function test_an_update_leaves_advanced_forms_running(): void {
		Functions\expect( 'deactivate_plugins' )->never();

		$this->options['active_plugins'] = [ self::ADVANCED_FORMS ];
		new Features()->start();

		$this->assertFalse( Features::isEnabled( Features::find( self::KEY ) ) );
		$this->assertArrayNotHasKey( Features::find( self::KEY )->option(), $this->options );
	}

	public function test_switching_the_forms_on_deactivates_advanced_forms(): void {
		$deactivated = $this->deactivated( [ 'advanced-custom-fields-pro/acf.php', self::ADVANCED_FORMS ] );

		$this->assertSame( [ self::ADVANCED_FORMS ], $deactivated );
		$this->assertContains( 'Deactivated advanced-forms-pro: Use Tomorrow Forms does its job now', array_column( ActivityLog::all(), 'message' ) );
	}

	public function test_the_free_advanced_forms_and_the_forms_plugin_itself_go_too(): void {
		$plugins = [ 'advanced-forms/advanced-forms.php', 'tomorrow-forms/tomorrow-forms.php' ];

		$this->assertSame( $plugins, $this->deactivated( $plugins ) );
	}

	public function test_the_old_forms_plugin_goes_though_its_classes_are_already_loaded(): void {
		define( 'WP_PLUGIN_DIR', dirname( __DIR__ ) . '/fixtures/plugins' );

		require WP_PLUGIN_DIR . '/tomorrow-forms/src/Autoloader.php';
		require WP_PLUGIN_DIR . '/tomorrow-forms/src/Restrictions.php';

		$this->assertSame( [ 'tomorrow-forms/tomorrow-forms.php' ], $this->deactivated( [ 'tomorrow-forms/tomorrow-forms.php' ] ) );
	}

	public function test_gravity_forms_is_never_deactivated(): void {
		$this->assertSame( [], $this->deactivated( [ 'gravityforms/gravityforms.php' ] ) );
		$this->assertNotContains( 'gravityforms/gravityforms.php', Features::find( self::KEY )->replaces );
	}

	public function test_advanced_forms_stays_on_a_site_without_acf_pro(): void {
		$this->assertSame( [], $this->deactivated( [ self::ADVANCED_FORMS ], acf: null ) );
	}

	public function test_advanced_forms_stays_on_an_acf_pro_too_old_for_the_forms(): void {
		$this->assertSame( [], $this->deactivated( [ self::ADVANCED_FORMS ], acf: '6.7.2' ) );
	}

	public function test_an_administrator_is_told_when_the_forms_are_on_but_cannot_run(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'esc_html' )->returnArg();

		ob_start();
		new RunForms()->warn();

		$this->assertStringContainsString( 'Use Tomorrow Forms is switched on, but the forms are not running: they need ACF Pro 6.8 or later.', (string) ob_get_clean() );
	}

	public function test_advanced_forms_stays_while_the_theme_has_a_class_under_the_forms_name(): void {
		$this->themeClass();

		$this->assertSame( [], $this->deactivated( [ self::ADVANCED_FORMS ] ) );
	}

	public function test_an_administrator_is_told_which_class_of_the_theme_stops_the_forms(): void {
		$this->acfPro( '6.8.0' );
		$this->themeClass();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'esc_html' )->returnArg();

		ob_start();
		new RunForms()->warn();

		$this->assertStringContainsString( 'Use Tomorrow Forms is switched on, but the forms are not running: the theme has its own Tomorrow\\Forms\\Emails class.', (string) ob_get_clean() );
	}

	public function test_nothing_is_said_while_the_forms_can_run(): void {
		$this->acfPro( '6.8.0' );

		Functions\when( 'current_user_can' )->justReturn( true );

		ob_start();
		new RunForms()->warn();

		$this->assertSame( '', ob_get_clean() );
	}

	public function test_a_theme_that_switches_the_forms_on_deactivates_advanced_forms(): void {
		$this->acfPro( '6.8.0' );

		Functions\expect( 'deactivate_plugins' )->once()->with( self::ADVANCED_FORMS );

		Features::enable( self::KEY );
		$this->options['active_plugins'] = [ self::ADVANCED_FORMS ];
		new Features()->start();
	}

	private function themeClass(): void {
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );
		class_exists( Emails::class );
	}

	private function acfPro( string $version ): void {
		define( 'ACF_PRO', true );
		define( 'ACF_VERSION', $version );
	}

	private function deactivated( array $active, ?string $acf = '6.8.13' ): array {
		if ( null !== $acf ) {
			$this->acfPro( $acf );
		}

		$deactivated = [];
		Functions\when( 'deactivate_plugins' )->alias( function ( string $plugin ) use ( &$deactivated ): void {
			$deactivated[] = $plugin;
		} );

		Features::save( Features::find( self::KEY ), true );
		$this->options['active_plugins'] = $active;
		new Features()->start();

		return $deactivated;
	}
}
