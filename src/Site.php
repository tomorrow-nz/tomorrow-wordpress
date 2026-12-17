<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Site {

	/**
	 * The domain WordPress sends email from: the site's address without its www.
	 */
	public static function domain(): string {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		return (string) preg_replace( '/^www\./', '', $host );
	}

	/**
	 * The site's address with its closing slash, shown in front of a field that takes a page name.
	 */
	public static function home(): string {
		return trailingslashit( home_url() );
	}
}
