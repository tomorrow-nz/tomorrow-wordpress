<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Field;
use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'move-login',
	label: 'Move the login address',
	description: 'Signing in moves from /wp-login.php to the address below.',
	help: 'The old address and the dashboard show "not found" to anyone signed out. Left empty, it uses the address from WPS Hide Login, or /login. Takes over from WPS Hide Login, which it deactivates.',
	page: Page::Security,
	group: 'Signing in',
	replaces: [ 'wps-hide-login/wps-hide-login.php' ],
	fields: [ new Field( self::ADDRESS, 'Login address', FieldType::Slug, self::FALLBACK ) ],
)]
final class MoveLogin {

	const KEY = 'move-login';

	const ADDRESS = 'value';

	private const LOGIN = 'wp-login.php';

	private const OLD_PLUGIN_OPTION = 'whl_page';

	private const FALLBACK = 'login';

	private const OPEN_TO_VISITORS = [ 'admin-ajax.php', 'admin-post.php' ];

	private const SIGNUP = 'wp-signup.php';

	private const OLD_REGISTER = 'wp-register.php';

	private const NOWHERE = '/-/-/-/-/-/-/-/-/-/-/';

	private const NOT_FOUND = 404;

	private const MISSING_PAGE = '404';

	private const STAYS_ON_LOGIN = [ 'action', 'reauth', 'interim-login' ];

	#[Hook( 'site_url' )]
	#[Hook( 'network_site_url' )]
	#[Hook( 'wp_redirect' )]
	public function rewrite( string $url ): string {
		if ( self::oldPluginRuns() || ! str_contains( $url, self::LOGIN ) || str_contains( $url, 'action=postpass' ) || ! self::isOurs( $url ) ) {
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

		if ( self::isOldAddress() || self::leadsToLogin() ) {
			self::showNotFound();
		}

		// The theme cannot draw a page inside wp-admin, so a visitor there is sent to one that is not found.
		if ( self::isDashboardForVisitor() ) {
			wp_safe_redirect( user_trailingslashit( home_url( self::MISSING_PAGE ) ) );

			exit;
		}
	}

	#[Hook( 'init' )]
	public function keepAddressSecret(): void {
		if ( self::oldPluginRuns() ) {
			return;
		}

		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}

	/**
	 * Deleting WPS Hide Login deletes the address it saved, so keep a copy of it.
	 */
	#[Hook( 'init' )]
	public function keepAddress(): void {
		$feature = Features::find( self::KEY );
		$old     = (string) get_option( self::OLD_PLUGIN_OPTION, '' );

		if ( '' === $feature->setting( self::ADDRESS ) && '' !== $old ) {
			update_option( $feature->fieldOption( self::ADDRESS ), $old );
		}
	}

	public static function address(): string {
		$chosen = (string) Features::find( self::KEY )->setting( self::ADDRESS ) ?: (string) get_option( self::OLD_PLUGIN_OPTION, '' );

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

		if ( is_user_logged_in() && ! array_intersect_key( $_REQUEST, array_flip( self::STAYS_ON_LOGIN ) ) ) {
			wp_safe_redirect( admin_url() );

			exit;
		}

		$pagenow = self::LOGIN;

		require_once ABSPATH . self::LOGIN;

		exit;
	}

	/**
	 * The theme's own page-not-found, as any missing page gets. WordPress would redirect some of these addresses to the login if it saw them, so it is given one that leads nowhere.
	 */
	private static function showNotFound(): never {
		global $pagenow, $wp_query;

		$pagenow                = 'index.php';
		$_SERVER['REQUEST_URI'] = self::NOWHERE;

		defined( 'WP_USE_THEMES' ) || define( 'WP_USE_THEMES', true );

		wp();

		$wp_query->set_404();
		status_header( self::NOT_FOUND );
		nocache_headers();

		require_once ABSPATH . WPINC . '/template-loader.php';

		exit;
	}

	private static function isOurs( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );

		return ! $host || wp_parse_url( home_url(), PHP_URL_HOST ) === $host;
	}

	private static function isAt( string $url ): bool {
		$requested = (string) wp_parse_url( rawurldecode( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );

		return untrailingslashit( $requested ) === untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}

	private static function isOldAddress(): bool {
		return self::LOGIN === basename( $_SERVER['SCRIPT_NAME'] ?? '' );
	}

	/**
	 * Addresses WordPress redirects to the login, which would give the new address away.
	 */
	private static function leadsToLogin(): bool {
		$signup   = self::SIGNUP === basename( $_SERVER['SCRIPT_NAME'] ?? '' ) && ! is_multisite();
		$register = self::OLD_REGISTER === basename( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) );

		return $signup || $register;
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
