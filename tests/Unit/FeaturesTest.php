<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use RuntimeException;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Tests\TestCase;

class FeaturesTest extends TestCase {

	private const KEY = 'disable-comments';

	private const SCANNABLE = 90;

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

	public function test_a_feature_takes_over_from_the_plugin_it_replaces_and_stays_on_once_that_is_gone(): void {
		$feature = Features::find( 'classic-editor' );

		new Features()->start();
		$this->assertFalse( Features::isEnabled( $feature ) );

		$deactivated = [];
		Functions\when( 'deactivate_plugins' )->alias( function ( string $plugin ) use ( &$deactivated ): void {
			$deactivated[] = $plugin;
		} );

		$this->options['active_plugins'] = [ 'classic-editor/classic-editor.php' ];
		new Features()->start();
		$this->options['active_plugins'] = [];

		$this->assertTrue( Features::isEnabled( $feature ) );
		$this->assertSame( Source::Setting, Features::source( $feature ) );
		$this->assertSame( [ 'classic-editor/classic-editor.php' ], $deactivated );
		$this->assertContains( 'Deactivated classic-editor: Use the classic editor does its job now', array_column( ActivityLog::all(), 'message' ) );
	}

	public function test_a_feature_takes_over_from_every_plugin_that_does_its_job(): void {
		$deactivated = [];
		Functions\when( 'deactivate_plugins' )->alias( function ( string $plugin ) use ( &$deactivated ): void {
			$deactivated[] = $plugin;
		} );

		$this->options['active_plugins'] = [ 'duplicate-post/duplicate-post.php', 'redirection/redirection.php', 'duplicate-page/duplicatepage.php' ];
		new Features()->start();

		$this->assertTrue( Features::isEnabled( Features::find( 'duplicate-posts' ) ) );
		$this->assertSame( [ 'duplicate-post/duplicate-post.php', 'duplicate-page/duplicatepage.php' ], $deactivated );
	}

	public function test_a_site_already_on_the_feature_has_the_old_plugin_deactivated(): void {
		Functions\expect( 'deactivate_plugins' )->once()->with( 'wps-hide-login/wps-hide-login.php' );

		Features::save( Features::find( 'move-login' ), true );
		$this->options['active_plugins'] = [ 'wps-hide-login/wps-hide-login.php' ];
		new Features()->start();
	}

	public function test_a_feature_someone_switched_off_does_not_take_over(): void {
		$feature = Features::find( 'move-login' );

		Functions\expect( 'deactivate_plugins' )->never();

		Features::save( $feature, false );
		$this->options['active_plugins'] = [ 'wps-hide-login/wps-hide-login.php' ];
		new Features()->start();

		$this->assertFalse( Features::isEnabled( $feature ) );
	}

	public function test_every_description_is_short_enough_to_scan(): void {
		$long = array_filter( Features::all(), fn ( Feature $feature ): bool => mb_strlen( $feature->description ) > self::SCANNABLE );

		$this->assertSame( [], array_column( $long, 'key' ) );
	}

	public function test_the_detail_behind_a_description_reads_on_from_it(): void {
		$feature = Features::find( 'classic-editor' );

		$this->assertSame( 'Switches the block editor off for every post type.', $feature->description );
		$this->assertSame( 'Switches the block editor off for every post type. Takes over from the Classic Editor plugin, which it deactivates.', $feature->explained() );
		$this->assertSame( Features::find( 'tidy-dashboard' )->description, Features::find( 'tidy-dashboard' )->explained() );
	}

	public function test_every_feature_has_its_own_key(): void {
		$keys = array_column( Features::all(), 'key' );

		$this->assertSame( array_unique( $keys ), $keys );
		$this->assertNull( Features::find( 'missing' ) );
	}

	public function test_hooks_pass_as_many_arguments_as_the_method_takes(): void {
		Filters\expectAdded( 'comments_open' )->once()->with( Mockery::type( 'array' ), PHP_INT_MAX, 2 );
		Filters\expectAdded( 'feed_links_show_comments_feed' )->once()->with( Mockery::type( 'array' ), 10, 0 );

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
		new Features()->start();
		new Features()->start();

		$messages = array_column( ActivityLog::all(), 'message' );

		$this->assertContains( 'Disable comments could not start: broken', $messages );
		$this->assertSame( array_unique( $messages ), $messages );
	}
}
