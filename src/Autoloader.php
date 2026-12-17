<?php

namespace Tomorrow\WordPress;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads classes without Composer, so the plugin runs from a plain checkout.
 */
final class Autoloader {

	/**
	 * Load a namespace from the first of these folders that has the class.
	 */
	public static function register( string $prefix, string ...$folders ): void {
		spl_autoload_register( self::loader( $prefix, ...$folders ) );
	}

	public static function loader( string $prefix, string ...$folders ): Closure {
		return function ( string $class ) use ( $prefix, $folders ): void {
			if ( ! str_starts_with( $class, $prefix ) ) {
				return;
			}

			$path = '/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
			$file = array_find( array_map( fn ( string $folder ): string => $folder . $path, $folders ), fn ( string $file ): bool => is_file( $file ) );

			if ( $file ) {
				require_once $file;
			}
		};
	}
}
