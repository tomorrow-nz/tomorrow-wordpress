<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Error;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\MoveLogin;
use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\Tests\TestCase;

class MoveLoginTest extends TestCase {

	private bool $inAdmin = false;

	private bool $signedIn = false;

	private string $requested = '';

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_title_with_dashes' )->alias( fn ( string $title ): string => strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', $title ), '-' ) ) );
		Functions\when( 'home_url' )->alias( fn ( string $path = '' ): string => 'https://example.nz/' . ltrim( $path, '/' ) );
		Functions\when( 'user_trailingslashit' )->alias( fn ( string $url ): string => rtrim( $url, '/' ) . '/' );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
		Functions\when( 'is_multisite' )->justReturn( false );
	}

	public function test_login_links_point_at_the_new_address_and_keep_their_query(): void {
		$this->options[ Features::find( 'move-login' )->fieldOption( MoveLogin::ADDRESS ) ] = 'Studio Door';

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

	public function test_the_address_from_wps_hide_login_survives_that_plugin_being_deleted(): void {
		$this->options['whl_page'] = 'team';

		new MoveLogin()->keepAddress();
		unset( $this->options['whl_page'] );

		$this->assertSame( 'https://example.nz/team/', MoveLogin::address() );
	}

	public function test_an_address_chosen_here_is_not_replaced_by_the_one_from_wps_hide_login(): void {
		$this->options['whl_page'] = 'team';
		$this->options[ Features::find( 'move-login' )->fieldOption( MoveLogin::ADDRESS ) ] = 'studio';

		new MoveLogin()->keepAddress();

		$this->assertSame( 'https://example.nz/studio/', MoveLogin::address() );
	}

	public function test_the_address_is_login_when_none_was_chosen(): void {
		$this->assertSame( 'https://example.nz/login/', MoveLogin::address() );
	}

	public function test_the_address_box_shows_the_address_used_when_it_is_left_empty(): void {
		[ $field ] = Features::find( 'move-login' )->fields;

		$this->assertSame( 'Login address', $field->label );
		$this->assertSame( FieldType::Slug, $field->type );
		$this->assertSame( 'login', $field->hint() );
	}

	public function test_the_address_is_still_saved_where_sites_already_keep_it(): void {
		$this->assertSame( 'tomorrow_wordpress_move_login_value', Features::find( 'move-login' )->fieldOption( MoveLogin::ADDRESS ) );
	}

	public function test_the_address_can_be_typed_with_or_without_slashes(): void {
		$this->options['tomorrow_wordpress_move_login_value'] = '/studio/';

		$this->assertSame( 'https://example.nz/studio/', MoveLogin::address() );
	}

	public function test_links_to_another_sites_login_are_left_alone(): void {
		$this->assertSame( 'https://wordpress.com/wp-login.php?redirect_to=x', new MoveLogin()->rewrite( 'https://wordpress.com/wp-login.php?redirect_to=x' ) );
	}

	public function test_the_old_login_address_shows_the_themes_page_not_found(): void {
		$this->assertSame( 'theme 404', $this->visit( '/wp-login.php', '/wp-login.php' ) );
	}

	public function test_a_visitor_to_the_dashboard_is_sent_to_a_page_that_is_not_found(): void {
		$this->inAdmin = true;

		$this->assertSame( 'sent to https://example.nz/404/', $this->visit( '/wp-admin/', '/wp-admin/index.php' ) );
		$this->assertSame( 'left alone', $this->visit( '/wp-admin/admin-ajax.php', '/wp-admin/admin-ajax.php' ) );
	}

	public function test_addresses_that_would_redirect_a_visitor_to_the_login_show_page_not_found(): void {
		$this->assertSame( 'theme 404', $this->visit( '/wp-signup.php', '/wp-signup.php' ) );
		$this->assertSame( 'theme 404', $this->visit( '/wp-register.php', '/index.php' ) );
	}

	public function test_a_network_keeps_its_signup_page(): void {
		Functions\when( 'is_multisite' )->justReturn( true );

		$this->assertSame( 'left alone', $this->visit( '/wp-signup.php', '/wp-signup.php' ) );
	}

	public function test_page_not_found_does_not_give_the_requested_address_to_wordpress(): void {
		$this->visit( '/wp-register.php', '/index.php' );

		$this->assertStringNotContainsString( 'wp-register', $this->requested );
	}

	public function test_a_visitor_gets_the_login_form_at_the_new_address(): void {
		$this->assertSame( 'login form', $this->visit( '/login/', '/index.php' ) );
	}

	public function test_someone_signed_in_goes_from_the_login_address_to_the_dashboard(): void {
		$this->signedIn = true;

		$this->assertSame( 'sent to https://example.nz/wp-admin/', $this->visit( '/login/', '/index.php' ) );
	}

	public function test_someone_signed_in_can_still_sign_out_or_sign_in_again_at_the_login_address(): void {
		$this->signedIn = true;

		$_REQUEST['action'] = 'logout';
		$out                = $this->visit( '/login/?action=logout', '/index.php' );
		unset( $_REQUEST['action'] );

		$_REQUEST['reauth'] = '1';
		$again              = $this->visit( '/login/?reauth=1', '/index.php' );
		unset( $_REQUEST['reauth'] );

		$this->assertSame( [ 'login form', 'login form' ], [ $out, $again ] );
	}

	/**
	 * What a request ends in. There is no wp-login.php here to draw, so failing to open it counts as reaching the login form.
	 */
	private function visit( string $address, string $script ): string {
		$_SERVER['REQUEST_URI'] = $address;
		$_SERVER['SCRIPT_NAME'] = $script;

		Functions\when( 'wp_doing_cron' )->justReturn( false );
		Functions\when( 'is_admin' )->alias( fn (): bool => $this->inAdmin );
		Functions\when( 'is_user_logged_in' )->alias( fn (): bool => $this->signedIn );
		Functions\when( 'untrailingslashit' )->alias( fn ( string $text ): string => rtrim( $text, '/' ) );
		Functions\when( 'admin_url' )->justReturn( 'https://example.nz/wp-admin/' );
		Functions\when( 'wp_safe_redirect' )->alias( fn ( string $url ) => throw new RuntimeException( "sent to {$url}" ) );
		Functions\when( 'wp' )->alias( function (): never {
			$this->requested = $_SERVER['REQUEST_URI'];

			throw new RuntimeException( 'theme 404' );
		} );

		set_error_handler( fn (): bool => true, E_WARNING );

		try {
			new MoveLogin()->route();
		} catch ( RuntimeException $shown ) {
			return $shown->getMessage();
		} catch ( Error $missing ) {
			return str_contains( $missing->getMessage(), 'wp-login.php' ) ? 'login form' : throw $missing;
		} finally {
			restore_error_handler();

			unset( $_SERVER['REQUEST_URI'], $_SERVER['SCRIPT_NAME'] );
		}

		return 'left alone';
	}

	#[RunInSeparateProcess]
	public function test_it_leaves_the_work_to_wps_hide_login_while_that_is_running(): void {
		define( 'WPS_HIDE_LOGIN_VERSION', '1.9.22' );

		$this->assertSame( 'https://example.nz/wp-login.php', new MoveLogin()->rewrite( 'https://example.nz/wp-login.php' ) );
	}
}
