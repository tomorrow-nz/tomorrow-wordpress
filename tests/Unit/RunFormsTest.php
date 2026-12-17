<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Tests\TestCase;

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

	public function test_a_theme_that_switches_the_forms_on_deactivates_advanced_forms(): void {
		Functions\expect( 'deactivate_plugins' )->once()->with( self::ADVANCED_FORMS );

		Features::enable( self::KEY );
		$this->options['active_plugins'] = [ self::ADVANCED_FORMS ];
		new Features()->start();
	}

	private function deactivated( array $active ): array {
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
