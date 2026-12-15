<?php

namespace Tomorrow\WordPress\Packages;

use Throwable;
use WpOrg\Requests\Requests;
use WpOrg\Requests\Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks Packagist, Composer's public directory, for the newest stable version of each package.
 */
final class Packagist {

	const CACHE_KEY = 'tomorrow_wordpress_packages';

	const CACHE_SECONDS = 12 * HOUR_IN_SECONDS;

	const RETRY_SECONDS = 300;

	const TIMEOUT = 5;

	/**
	 * @param string[] $names
	 * @return array<string, ?string>
	 */
	public static function latest( array $names ): array {
		$names  = array_values( array_unique( $names ) );
		$cached = get_site_transient( self::CACHE_KEY );

		if ( is_array( $cached ) && ! array_diff( $names, array_keys( $cached ) ) ) {
			return $cached;
		}

		$latest = $names ? self::fetch( $names ) : [];

		set_site_transient( self::CACHE_KEY, $latest, in_array( null, $latest, true ) ? self::RETRY_SECONDS : self::CACHE_SECONDS );

		return $latest;
	}

	public static function isStable( string $version ): bool {
		return (bool) preg_match( '/^v?\d+(\.\d+)*$/', $version );
	}

	private static function fetch( array $names ): array {
		$requests = array_map( fn ( string $name ): array => [ 'url' => "https://repo.packagist.org/p2/{$name}.json" ], $names );

		try {
			$responses = Requests::request_multiple( $requests, [
				'timeout'   => self::TIMEOUT,
				'useragent' => 'Tomorrow WordPress',
				'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
			] );
		} catch ( Throwable ) {
			$responses = [];
		}

		return array_combine( $names, array_map( fn ( string $name, int $index ): ?string => self::newest( $name, $responses[ $index ] ?? null ), $names, array_keys( $names ) ) );
	}

	private static function newest( string $name, mixed $response ): ?string {
		if ( ! $response instanceof Response || ! $response->success ) {
			return null;
		}

		$releases = json_decode( $response->body, true )['packages'][ $name ] ?? [];
		$versions = array_filter( array_column( $releases, 'version' ), self::isStable( ... ) );

		usort( $versions, fn ( string $a, string $b ): int => version_compare( ltrim( $b, 'v' ), ltrim( $a, 'v' ) ) );

		return $versions[0] ?? null;
	}
}
