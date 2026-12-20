<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps what a panel counted for a few minutes, so opening the dashboard does not count it again.
 */
final class Cache {

	const KEYS = [ Submissions::CACHE, Content::CACHE, Visitors::CACHE ];

	private const PREFIX = 'tomorrow_overview_';

	public static function remember( string $key, int $seconds, callable $count ): array {
		$kept = get_transient( self::PREFIX . $key );

		if ( is_array( $kept ) ) {
			return $kept;
		}

		$fresh = $count();

		set_transient( self::PREFIX . $key, $fresh, $seconds );

		return $fresh;
	}

	public static function forget( string $key ): void {
		delete_transient( self::PREFIX . $key );
	}
}
