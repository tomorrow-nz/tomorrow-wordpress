<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The end of this site's PHP error log.
 */
final class ErrorLog {

	const LINES = 50;

	const BYTES = 64 * KB_IN_BYTES;

	/**
	 * Only a log inside this site's own folder: a server's log can hold other sites' errors.
	 */
	public static function path(): ?string {
		$path = realpath( (string) ini_get( 'error_log' ) );
		$root = trailingslashit( (string) realpath( ABSPATH ) );

		return $path && is_readable( $path ) && is_file( $path ) && str_starts_with( $path, $root ) ? $path : null;
	}

	public static function tail(): string {
		$path = self::path();

		if ( ! $path ) {
			return '';
		}

		$end = (string) file_get_contents( $path, offset: max( 0, filesize( $path ) - self::BYTES ) );

		return implode( "\n", array_slice( explode( "\n", trim( $end ) ), -self::LINES ) );
	}
}
