<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'limit-login-attempts',
	label: 'Limit password guessing',
	description: '5 wrong passwords for a username lock it for 15 minutes.',
	help: 'The lock only applies to the address the guesses came from, so the real person can still sign in from somewhere else.',
	page: Page::Security,
	group: 'Signing in',
)]
final class LimitLoginAttempts {

	const ATTEMPTS = 5;

	private const MINUTES = 15;

	#[Hook( 'wp_login_failed' )]
	public function count( string $username ): void {
		set_transient( self::key( $username ), self::failures( $username ) + 1, self::MINUTES * MINUTE_IN_SECONDS );
	}

	#[Hook( 'authenticate', 99 )]
	public function refuse( mixed $user, string $username ): mixed {
		if ( self::failures( $username ) < self::ATTEMPTS ) {
			return $user;
		}

		return new WP_Error( 'too_many_attempts', sprintf( 'Too many wrong passwords. Try again in %d minutes.', self::MINUTES ) );
	}

	#[Hook( 'wp_login' )]
	public function forget( string $username ): void {
		delete_transient( self::key( $username ) );
	}

	private static function failures( string $username ): int {
		return (int) get_transient( self::key( $username ) );
	}

	private static function key( string $username ): string {
		return 'tomorrow_login_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . '|' . strtolower( trim( $username ) ) );
	}
}
