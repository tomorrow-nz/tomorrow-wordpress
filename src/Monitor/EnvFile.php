<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads one value from a .env file without loading the rest, so a site whose theme never loads the file can still be given a key.
 */
final class EnvFile {

	private const LINE = '/^[ \t]*(?:export[ \t]+)?%s[ \t]*=[ \t]*(.*)$/m';

	private const QUOTED = '/^(["\'])(.*?)\1/';

	private const COMMENT = '/\s+#.*$/';

	public static function value( string $key, string $path ): string {
		if ( ! @is_readable( $path ) ) {
			return '';
		}

		if ( ! preg_match( sprintf( self::LINE, preg_quote( $key, '/' ) ), (string) file_get_contents( $path ), $line ) ) {
			return '';
		}

		$value = trim( $line[1] );

		return preg_match( self::QUOTED, $value, $quoted ) ? $quoted[2] : trim( (string) preg_replace( self::COMMENT, '', $value ) );
	}
}
