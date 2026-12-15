<?php

namespace Tomorrow\WordPress;

use Throwable;
use Tomorrow\WordPress\Features\DisableComments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every feature, and whether each is on: the theme decides first, then the saved setting, then the default.
 */
final class Features {

	const OPTION = 'tomorrow_wordpress_features';

	private const CLASSES = [
		DisableComments::class,
	];

	private static array $overrides = [];

	public static function init(): void {
		add_action( 'after_setup_theme', [ self::class, 'start' ], PHP_INT_MAX );
	}

	/**
	 * Keep a feature on from theme code, which locks its setting.
	 */
	public static function enable( string $key ): void {
		self::$overrides[ $key ] = true;
	}

	/**
	 * Keep a feature off from theme code, which locks its setting.
	 */
	public static function disable( string $key ): void {
		self::$overrides[ $key ] = false;
	}

	/**
	 * Start the features that are on. One that fails is logged and skipped, so it cannot take the site or the others down.
	 */
	public static function start(): void {
		foreach ( self::all() as $feature ) {
			if ( ! self::isEnabled( $feature ) ) {
				continue;
			}

			self::run( $feature );
		}
	}

	/**
	 * @return array<string, Feature>
	 */
	public static function all(): array {
		$features = [];

		foreach ( self::CLASSES as $class ) {
			$feature = new $class();

			$features[ $feature->key() ] = $feature;
		}

		return $features;
	}

	public static function isEnabled( Feature $feature ): bool {
		return match ( self::source( $feature ) ) {
			Source::Theme    => self::$overrides[ $feature->key() ],
			Source::Setting  => (bool) self::saved()[ $feature->key() ],
			Source::Standard => $feature->enabledByDefault(),
		};
	}

	public static function source( Feature $feature ): Source {
		if ( isset( self::$overrides[ $feature->key() ] ) ) {
			return Source::Theme;
		}

		return isset( self::saved()[ $feature->key() ] ) ? Source::Setting : Source::Standard;
	}

	public static function save( Feature $feature, bool $enabled ): void {
		update_option( self::OPTION, [ $feature->key() => $enabled ] + self::saved() );
	}

	private static function saved(): array {
		$saved = get_option( self::OPTION, [] );

		return is_array( $saved ) ? $saved : [];
	}

	private static function run( Feature $feature ): void {
		try {
			$feature->register();
		} catch ( Throwable $error ) {
			error_log( sprintf( 'Tomorrow WordPress: "%s" could not start: %s', $feature->key(), $error->getMessage() ) );
		}
	}
}
