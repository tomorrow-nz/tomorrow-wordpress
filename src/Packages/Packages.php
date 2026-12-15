<?php

namespace Tomorrow\WordPress\Packages;

use Tomorrow\WordPress\Library;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Composer packages this site runs on: the plugin's, the theme's, or both.
 */
final class Packages {

	/**
	 * @return Package[]
	 */
	public static function installed(): array {
		return [
			...( Library::isLoaded() ? self::read( Plugin::path( 'lib/vendor' ), 'Plugin' ) : [] ),
			...self::read( get_template_directory() . '/vendor', 'Theme' ),
		];
	}

	/**
	 * @return Package[]
	 */
	public static function checked(): array {
		$packages = self::installed();
		$latest   = Packagist::latest( array_column( $packages, 'name' ) );

		return array_map( fn ( Package $package ): Package => new Package( $package->name, $package->version, $package->source, $latest[ $package->name ] ?? null ), $packages );
	}

	/**
	 * @return Package[]
	 */
	private static function read( string $vendor, string $source ): array {
		$file = "{$vendor}/composer/installed.json";

		if ( ! is_readable( $file ) ) {
			return [];
		}

		$installed = json_decode( (string) file_get_contents( $file ), true );

		$used      = array_filter( $installed['packages'] ?? [], fn ( array $package ): bool => ! in_array( $package['name'], $installed['dev-package-names'] ?? [], true ) );

		return array_map( fn ( array $package ): Package => new Package( $package['name'], $package['version'], $source ), array_values( $used ) );
	}
}
