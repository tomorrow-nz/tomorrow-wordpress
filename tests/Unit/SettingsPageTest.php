<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use RuntimeException;
use Tomorrow\WordPress\Admin\SettingsPage;
use Tomorrow\WordPress\Changes;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Tab;
use Tomorrow\WordPress\Tests\TestCase;

class SettingsPageTest extends TestCase {

	private const KEY = 'disable-comments';

	public function test_an_unticked_feature_is_switched_off_and_the_change_is_recorded(): void {
		new SettingsPage()->save( Tab::Content, [] );

		$this->assertFalse( Features::isEnabled( Features::find( self::KEY ) ) );

		[ $change ] = Changes::all();

		$this->assertSame( [ 'nick', 'Disable comments', 'Off' ], [ $change['user'], $change['setting'], $change['value'] ] );
	}

	public function test_saving_without_a_change_stores_nothing(): void {
		new SettingsPage()->save( Tab::Content, [ self::KEY => '1' ] );

		$this->assertSame( [], $this->options );
	}

	public function test_a_feature_the_theme_decides_cannot_be_changed(): void {
		Features::enable( self::KEY );

		new SettingsPage()->save( Tab::Content, [] );

		$this->assertSame( [], $this->options );
	}

	public function test_someone_without_permission_cannot_save(): void {
		Functions\when( 'check_admin_referer' )->justReturn( 1 );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wp_die' )->alias( fn () => throw new RuntimeException( 'denied' ) );

		try {
			new SettingsPage()->handle();
		} catch ( RuntimeException $error ) {
			$this->assertSame( 'denied', $error->getMessage() );
		}

		$this->assertSame( [], $this->options );
	}

	public function test_only_the_latest_changes_are_kept(): void {
		array_map( fn ( int $number ) => Changes::record( "Setting {$number}", 'On' ), range( 1, Changes::KEPT + 5 ) );

		$this->assertCount( Changes::KEPT, Changes::all() );
		$this->assertSame( 'Setting 55', Changes::all()[0]['setting'] );
	}
}
