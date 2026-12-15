<?php

namespace Tomorrow\WordPress;

use ReflectionClass;
use Throwable;
use Tomorrow\WordPress\Features\DisableComments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every feature, and whether each is on: the theme decides first, then the saved setting, then the default.
 */
final class Features {

	private const CLASSES = [
		DisableComments::class,
	];

	private static array $overrides = [];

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
	 * Start the features that are on, once the theme has had its say. One that fails is logged and skipped, so it cannot take the site down.
	 */
	#[Hook( 'after_setup_theme', Hook::LAST )]
	public function start(): void {
		foreach ( array_filter( self::all(), self::isEnabled( ... ) ) as $class => $feature ) {
			try {
				Hook::register( new $class() );
			} catch ( Throwable $error ) {
				ActivityLog::writeDaily( "{$feature->label} could not start: {$error->getMessage()}" );
			}
		}
	}

	/**
	 * @return array<class-string, Feature>
	 */
	public static function all(): array {
		return array_combine( self::CLASSES, array_map( self::describe( ... ), self::CLASSES ) );
	}

	public static function find( string $key ): ?Feature {
		return array_find( self::all(), fn ( Feature $feature ): bool => $feature->key === $key );
	}

	public static function findByOption( string $option ): ?Feature {
		return array_find( self::all(), fn ( Feature $feature ): bool => $feature->option() === $option );
	}

	public static function isEnabled( Feature $feature ): bool {
		return self::$overrides[ $feature->key ] ?? self::saved( $feature ) ?? $feature->default;
	}

	public static function source( Feature $feature ): Source {
		return match ( true ) {
			isset( self::$overrides[ $feature->key ] ) => Source::Theme,
			null !== self::saved( $feature )           => Source::Setting,
			default                                    => Source::Standard,
		};
	}

	public static function save( Feature $feature, bool $enabled ): void {
		update_option( $feature->option(), $enabled ? '1' : '0' );
	}

	private static function saved( Feature $feature ): ?bool {
		$saved = get_option( $feature->option(), null );

		return null === $saved ? null : (bool) $saved;
	}

	private static function describe( string $class ): Feature {
		return new ReflectionClass( $class )->getAttributes( Feature::class )[0]->newInstance();
	}
}
