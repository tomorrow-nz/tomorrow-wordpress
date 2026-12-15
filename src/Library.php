<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Timber, the bootstrap classes and the theme's own classes, for themes that have no copy of Timber themselves.
 */
final class Library {

	private const TIMBER = 'Timber\Timber';

	private static bool $loaded = false;

	#[Hook( 'plugins_loaded', Hook::LAST )]
	public function load(): void {
		if ( self::themeHasTimber() || class_exists( self::TIMBER ) ) {
			return;
		}

		require_once Plugin::path( 'lib/vendor/autoload.php' );

		Autoloader::register( 'Tomorrow\\', get_template_directory() . '/inc', Plugin::path( 'lib/bootstrap' ) );

		self::$loaded = true;
	}

	/**
	 * Stop the plugin being deactivated from the dashboard while the theme runs on it. WP-CLI still can.
	 */
	#[Hook( 'map_meta_cap' )]
	public function keepActive( array $capabilities, string $capability, int $user, array $arguments ): array {
		$deactivating = 'deactivate_plugin' === $capability && Plugin::BASENAME === ( $arguments[0] ?? '' );

		return $deactivating && self::isUsed() ? [ 'do_not_allow' ] : $capabilities;
	}

	public static function isLoaded(): bool {
		return self::$loaded;
	}

	private static function isUsed(): bool {
		return self::$loaded && class_exists( self::TIMBER, false );
	}

	private static function themeHasTimber(): bool {
		return is_dir( get_template_directory() . '/vendor/timber/timber' );
	}
}
