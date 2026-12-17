<?php

namespace Tomorrow\WordPress;

use Closure;
use Composer\Autoload\ClassLoader;
use ReflectionClass;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\Retention\Retention;
use Tomorrow\WordPress\Features\RunForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tomorrow Forms, carried in lib and started from here in place of its own plugin file.
 */
final class FormsLibrary {

	const PACKAGE = 'tomorrow/forms';

	private const PREFIX = 'Tomorrow\\Forms\\';

	private const SOURCE = 'lib/vendor/tomorrow/forms/src';

	private const FUNCTIONS = [ 'functions.php', 'compat.php' ];

	private const ADVANCED_FORMS = 'AF';

	private const OWN_PLUGIN = 'Tomorrow\Forms\Autoloader';

	private const ACF_NEEDED = '6.8';

	private static ?Closure $loader = null;

	private static bool $started = false;

	/**
	 * Give the theme the functions of forms switched on in the settings before it loads, as Advanced Forms did.
	 */
	#[Hook( 'plugins_loaded' )]
	public function defineSaved(): void {
		if ( self::isWanted() && ! self::isRunningElsewhere() ) {
			self::load();
		}
	}

	/**
	 * Stop the daily clean-up of old entries when the forms are switched off, as deactivating their plugin did.
	 */
	#[Hook( 'updated_option' )]
	public function switchedOff( string $option, mixed $old, mixed $new ): void {
		if ( $new || Features::find( RunForms::KEY )->option() !== $option ) {
			return;
		}

		self::stop();
	}

	/**
	 * Take the forms out of the packages' autoloader, so a site only meets their classes once it runs them.
	 */
	public static function withhold( ClassLoader $packages ): void {
		$packages->setPsr4( self::PREFIX, [] );
	}

	/**
	 * Whether the site has the ACF Pro the forms are built on.
	 */
	public static function canRun(): bool {
		return defined( 'ACF_PRO' ) && defined( 'ACF_VERSION' ) && version_compare( ACF_VERSION, self::ACF_NEEDED, '>=' );
	}

	/**
	 * The first class a theme has loaded under a name the forms use, which PHP will not let them load again.
	 */
	public static function clash(): string {
		$declared = array_merge( get_declared_classes(), get_declared_interfaces(), get_declared_traits() );

		return array_find( $declared, self::isTaken( ... ) ) ?? '';
	}

	public static function start(): void {
		if ( self::$started || self::isRunningElsewhere() || ! self::canRun() || '' !== self::clash() ) {
			return;
		}

		self::load();
		self::lead();
		Forms::init();

		self::$started = true;
	}

	public static function isStarted(): bool {
		return self::$started;
	}

	public static function stop(): void {
		if ( self::$started ) {
			Retention::unschedule();
		}
	}

	private static function load(): void {
		if ( null === self::$loader ) {
			self::$loader = self::lastResort( ... );

			spl_autoload_register( self::$loader );
		}

		foreach ( self::FUNCTIONS as $file ) {
			require_once Plugin::path( self::SOURCE . "/{$file}" );
		}
	}

	/**
	 * Once the forms run, their classes come before any a theme keeps under the same namespace.
	 */
	private static function lead(): void {
		spl_autoload_unregister( self::$loader );

		self::$loader = self::bundled();

		spl_autoload_register( self::$loader, true, true );
	}

	/**
	 * Until the forms run, a theme that may yet switch them off in code gets its own classes: every other loader is asked first.
	 */
	private static function lastResort( string $class ): void {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return;
		}

		foreach ( spl_autoload_functions() as $loader ) {
			if ( self::$loader === $loader ) {
				continue;
			}

			$loader( $class );

			if ( class_exists( $class, false ) || interface_exists( $class, false ) || trait_exists( $class, false ) ) {
				return;
			}
		}

		self::bundled()( $class );
	}

	private static function bundled(): Closure {
		return Autoloader::loader( self::PREFIX, Plugin::path( self::SOURCE ) );
	}

	private static function isTaken( string $class ): bool {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return false;
		}

		$bundled = realpath( Plugin::path( self::SOURCE . '/' . strtr( substr( $class, strlen( self::PREFIX ) ), '\\', '/' ) . '.php' ) );

		return false !== $bundled && realpath( (string) new ReflectionClass( $class )->getFileName() ) !== $bundled;
	}

	private static function isWanted(): bool {
		return Features::isEnabled( Features::find( RunForms::KEY ) );
	}

	private static function isRunningElsewhere(): bool {
		return class_exists( self::ADVANCED_FORMS, false ) || class_exists( self::OWN_PLUGIN, false );
	}
}
