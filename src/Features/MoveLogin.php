<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'move-login',
	label: 'Move the login address',
	description: 'Signing in moves from /wp-login.php to the address below, and the old address and the dashboard show "not found" to anyone signed out. Left empty, it uses the address from WPS Hide Login, or /login. Takes over from WPS Hide Login, which can then be deleted.',
	page: Page::General,
	group: 'Signing in',
	input: 'Login address',
	replaces: 'wps-hide-login/wps-hide-login.php',
)]
final class MoveLogin {

	const KEY = 'move-login';

	private const LOGIN = 'wp-login.php';

	private const OLD_PLUGIN_OPTION = 'whl_page';

	private const FALLBACK = 'login';

	private const OPEN_TO_VISITORS = [ 'admin-ajax.php', 'admin-post.php' ];

	#[Hook( 'site_url' )]
	#[Hook( 'network_site_url' )]
	#[Hook( 'wp_redirect' )]
	public function rewrite( string $url ): string {
		if ( self::oldPluginRuns() || ! str_contains( $url, self::LOGIN ) || str_contains( $url, 'action=postpass' ) ) {
			return $url;
		}

		$query = strstr( $url, '?' );

		return self::address() . ( $query ?: '' );
	}

	#[Hook( 'wp_loaded' )]
	public function route(): void {
		if ( self::oldPluginRuns() || self::isPostPassword() || wp_doing_cron() || defined( 'WP_CLI' ) ) {
			return;
		}

		if ( self::isAt( self::address() ) ) {
			self::showLogin();
		}

		if ( self::isOldAddress() || self::isDashboardForVisitor() ) {
			wp_die( 'This page could not be found.', 'Not found', [ 'response' => 404 ] );
		}
	}

	#[Hook( 'init' )]
	public function keepAddressSecret(): void {
		if ( self::oldPluginRuns() ) {
			return;
		}

		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}

	public static function address(): string {
		$chosen = Features::find( self::KEY )->value() ?: (string) get_option( self::OLD_PLUGIN_OPTION, '' );

		return user_trailingslashit( home_url( sanitize_title_with_dashes( $chosen ) ?: self::FALLBACK ) );
	}

	/**
	 * WPS Hide Login does the same job with the same address, so it is left to it until it is removed.
	 */
	private static function oldPluginRuns(): bool {
		return defined( 'WPS_HIDE_LOGIN_VERSION' );
	}

	private static function showLogin(): never {
		global $pagenow, $error, $interim_login, $action, $user_login;

		$pagenow = self::LOGIN;

		require_once ABSPATH . self::LOGIN;

		exit;
	}

	private static function isAt( string $url ): bool {
		$requested = (string) wp_parse_url( rawurldecode( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );

		return untrailingslashit( $requested ) === untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}

	private static function isOldAddress(): bool {
		return self::LOGIN === basename( $_SERVER['SCRIPT_NAME'] ?? '' );
	}

	private static function isDashboardForVisitor(): bool {
		$open = in_array( basename( $_SERVER['SCRIPT_NAME'] ?? '' ), self::OPEN_TO_VISITORS, true );

		return is_admin() && ! is_user_logged_in() && ! $open;
	}

	/**
	 * The password form on a protected post still posts to wp-login.php.
	 */
	private static function isPostPassword(): bool {
		return 'postpass' === ( $_REQUEST['action'] ?? '' ) && isset( $_POST['post_password'] );
	}
}
