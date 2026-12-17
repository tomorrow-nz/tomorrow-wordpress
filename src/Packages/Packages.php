<?php

namespace Tomorrow\WordPress\Packages;

use Composer\Autoload\ClassLoader;
use Tomorrow\WordPress\FormsLibrary;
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
		$theme = get_template_directory() . '/vendor';

		return [
			...array_filter( self::read( Plugin::path( 'lib/vendor' ), 'Plugin' ), self::isRunning( ... ) ),
			...( self::isLoaded( $theme ) ? self::read( $theme, 'Theme' ) : [] ),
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
	 * The forms run on their own switch, whether or not the theme takes the rest of the plugin's packages.
	 */
	private static function isRunning( Package $package ): bool {
		return FormsLibrary::PACKAGE === $package->name ? FormsLibrary::isStarted() : Library::isLoaded();
	}

	/**
	 * A vendor folder left in a theme that now runs on the plugin's packages is not what the site runs on.
	 */
	private static function isLoaded( string $vendor ): bool {
		if ( ! class_exists( ClassLoader::class, false ) ) {
			return false;
		}

		if ( ! method_exists( ClassLoader::class, 'getRegisteredLoaders' ) ) {
			return true;
		}

		return in_array( realpath( $vendor ), array_map( realpath( ... ), array_keys( ClassLoader::getRegisteredLoaders() ) ), true );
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
