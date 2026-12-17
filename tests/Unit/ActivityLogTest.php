<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Error;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Tests\TestCase;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

class ActivityLogTest extends TestCase {

	private const COMMENTS = 'tomorrow_wordpress_disable_comments';

	public function test_a_changed_setting_is_logged_with_who_changed_it(): void {
		new ActivityLog()->settingAdded( self::COMMENTS, '0' );
		new ActivityLog()->settingChanged( Channel::OPTION, 'stable', 'early' );

		$this->assertSame( [ 'Release channel: early', 'Disable comments: off' ], $this->messages() );
		$this->assertSame( 'nick', ActivityLog::all()[0]['user'] );
	}

	public function test_saving_a_screen_without_changing_the_default_is_not_logged(): void {
		new ActivityLog()->settingAdded( self::COMMENTS, '1' );

		$this->assertSame( [], $this->messages() );
	}

	public function test_other_options_and_plugins_are_ignored(): void {
		new ActivityLog()->settingAdded( 'blogname', 'A site' );
		new ActivityLog()->settingChanged( 'blogname', 'A site', 'Another' );
		new ActivityLog()->updateRefused( 'http_404', 'Not found' );
		new ActivityLog()->updated( (object) [], [ 'action' => 'update', 'plugins' => [ 'akismet/akismet.php' ] ] );

		$this->assertSame( [], $this->messages() );
	}

	public function test_an_option_another_plugin_saves_while_plugins_load_does_not_look_up_the_user(): void {
		Functions\when( 'wp_get_current_user' )->alias( fn () => throw new Error( 'Call to undefined function wp_get_current_user()' ) );

		new ActivityLog()->settingAdded( '_transient_another_plugin_installed', '1' );
		new ActivityLog()->settingChanged( '_transient_timeout_another_plugin_installed', 1, 2 );

		$this->assertSame( [], $this->messages() );
	}

	public function test_a_refused_update_is_logged(): void {
		new ActivityLog()->updateRefused( Updater::ALTERED, 'Not the signed file' );

		$this->assertSame( [ 'Not the signed file' ], $this->messages() );
	}

	public function test_a_repeating_message_is_logged_once_a_day(): void {
		ActivityLog::writeDaily( 'Broken' );
		ActivityLog::writeDaily( 'Broken' );
		$this->assertCount( 1, ActivityLog::all() );

		$this->options[ ActivityLog::OPTION ][0]['time'] -= DAY_IN_SECONDS + 1;

		ActivityLog::writeDaily( 'Broken' );
		$this->assertCount( 2, ActivityLog::all() );
	}

	public function test_only_the_latest_entries_are_kept(): void {
		array_map( ActivityLog::write( ... ), array_map( strval( ... ), range( 1, ActivityLog::KEPT + 5 ) ) );

		$this->assertCount( ActivityLog::KEPT, ActivityLog::all() );
		$this->assertSame( '55', ActivityLog::all()[0]['message'] );
	}

	private function messages(): array {
		return array_column( ActivityLog::all(), 'message' );
	}
}
