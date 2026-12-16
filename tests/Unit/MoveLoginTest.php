<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\MoveLogin;
use Tomorrow\WordPress\Tests\TestCase;

class MoveLoginTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_title_with_dashes' )->alias( fn ( string $title ): string => strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', $title ), '-' ) ) );
		Functions\when( 'home_url' )->alias( fn ( string $path = '' ): string => 'https://example.nz/' . ltrim( $path, '/' ) );
		Functions\when( 'user_trailingslashit' )->alias( fn ( string $url ): string => rtrim( $url, '/' ) . '/' );
	}

	public function test_login_links_point_at_the_new_address_and_keep_their_query(): void {
		$this->options[ Features::find( 'move-login' )->inputOption() ] = 'Studio Door';

		$feature = new MoveLogin();

		$this->assertSame( 'https://example.nz/studio-door/', $feature->rewrite( 'https://example.nz/wp-login.php' ) );
		$this->assertSame( 'https://example.nz/studio-door/?action=lostpassword&x=1', $feature->rewrite( 'https://example.nz/wp-login.php?action=lostpassword&x=1' ) );
		$this->assertSame( 'https://example.nz/studio-door/?checkemail=confirm', $feature->rewrite( 'wp-login.php?checkemail=confirm' ) );
	}

	public function test_other_links_and_password_protected_posts_are_left_alone(): void {
		$feature = new MoveLogin();

		foreach ( [ 'https://example.nz/about/', 'https://example.nz/wp-login.php?action=postpass' ] as $url ) {
			$this->assertSame( $url, $feature->rewrite( $url ) );
		}
	}

	public function test_a_site_keeps_the_address_it_had_in_wps_hide_login(): void {
		$this->options['whl_page'] = 'team';

		$this->assertSame( 'https://example.nz/team/', MoveLogin::address() );
	}

	public function test_the_address_is_login_when_none_was_chosen(): void {
		$this->assertSame( 'https://example.nz/login/', MoveLogin::address() );
	}

	#[RunInSeparateProcess]
	public function test_it_leaves_the_work_to_wps_hide_login_while_that_is_running(): void {
		define( 'WPS_HIDE_LOGIN_VERSION', '1.9.22' );

		$this->assertSame( 'https://example.nz/wp-login.php', new MoveLogin()->rewrite( 'https://example.nz/wp-login.php' ) );
	}
}
