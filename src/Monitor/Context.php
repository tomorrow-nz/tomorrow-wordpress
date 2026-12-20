<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The part of WordPress a request was for.
 */
enum Context: string {

	case FrontEnd = 'Front end';

	case Admin = 'Admin';

	case Rest = 'REST API';

	case Ajax = 'AJAX';

	case Cron = 'Cron';

	public static function current(): self {
		return match ( true ) {
			wp_doing_cron() => self::Cron,
			wp_doing_ajax() => self::Ajax,
			self::isRest()  => self::Rest,
			is_admin()      => self::Admin,
			default         => self::FrontEnd,
		};
	}

	/**
	 * WordPress only says a request is for the REST API once it is routed, which a fatal error can come before.
	 */
	private static function isRest(): bool {
		$address = (string) ( $_SERVER['REQUEST_URI'] ?? '' );

		return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || str_contains( $address, '/' . rest_get_url_prefix() . '/' ) || str_contains( $address, 'rest_route=' );
	}
}
