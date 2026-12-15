<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where this copy of the site is running. The domain is checked first, as a copied site usually still says it is in production.
 */
enum Environment: string {

	case Local = 'local';

	case Staging = 'staging';

	case Production = 'production';

	public static function current(): self {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		return match ( true ) {
			(bool) preg_match( '/(^|\.)(localhost|test|local)$/', $host ) => self::Local,
			str_ends_with( $host, '.tmrw.nz' )                            => self::Staging,
			default                                                       => self::declared(),
		};
	}

	private static function declared(): self {
		return match ( wp_get_environment_type() ) {
			'local', 'development' => self::Local,
			'staging'              => self::Staging,
			default                => self::Production,
		};
	}
}
