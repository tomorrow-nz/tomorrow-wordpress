<?php

namespace Tomorrow\WordPress;

use Closure;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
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

	private const PREFIX = 'Tomorrow\\Forms\\';

	private const SOURCE = 'forms/src';

	private const FUNCTIONS = [ 'functions.php', 'compat.php' ];

	private const ADVANCED_FORMS = 'AF';

	private const OWN_PLUGIN = 'Tomorrow\Forms\Autoloader';

	private const OLD_FOLDER = 'tomorrow-forms';

	private const ANONYMOUS = "\0";

	private const ACF_NEEDED = '6.8';

	private static ?Closure $loader = null;

	private static bool $started = false;

	private static ?array $names = null;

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
		$taken    = array_find( $declared, self::isTaken( ... ) );

		return null === $taken ? '' : self::names()[ strtolower( $taken ) ];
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

	/**
	 * PHP lists a class made with class_alias() in lowercase, and an anonymous one with a null byte in its name.
	 */
	private static function isTaken( string $class ): bool {
		if ( 0 !== stripos( $class, self::PREFIX ) || str_contains( $class, self::ANONYMOUS ) || ! isset( self::names()[ strtolower( $class ) ] ) ) {
			return false;
		}

		$file = (string) new ReflectionClass( $class )->getFileName();

		return ! self::isIn( Plugin::path( self::SOURCE ), $file ) && ! self::isIn( self::oldPlugin(), $file );
	}

	private static function isIn( string $folder, string $file ): bool {
		$root = '' === $folder ? false : realpath( $folder );

		return false !== $root && '' !== $file && str_starts_with( (string) realpath( $file ), $root . DIRECTORY_SEPARATOR );
	}

	/**
	 * The folder of the forms' own plugin on a site that still has it active, until the switch deactivates it. A theme's class of the same name is not it.
	 */
	private static function oldPlugin(): string {
		if ( ! class_exists( self::OWN_PLUGIN, false ) || ! defined( 'WP_PLUGIN_DIR' ) ) {
			return '';
		}

		$folder = WP_PLUGIN_DIR . '/' . self::OLD_FOLDER;

		return self::isIn( $folder, (string) new ReflectionClass( self::OWN_PLUGIN )->getFileName() ) ? $folder : '';
	}

	/**
	 * @return array<string, string> The forms' class names by their lowercase.
	 */
	private static function names(): array {
		if ( null !== self::$names ) {
			return self::$names;
		}

		$source      = Plugin::path( self::SOURCE );
		$files       = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ) );
		self::$names = [];

		foreach ( $files as $file ) {
			$relative = substr( $file->getPathname(), strlen( $source ) + 1 );

			if ( 'php' !== $file->getExtension() || in_array( $relative, self::FUNCTIONS, true ) ) {
				continue;
			}

			$class                               = self::PREFIX . strtr( substr( $relative, 0, -4 ), '/', '\\' );
			self::$names[ strtolower( $class ) ] = $class;
		}

		return self::$names;
	}

	private static function isWanted(): bool {
		return Features::isEnabled( Features::find( RunForms::KEY ) );
	}

	private static function isRunningElsewhere(): bool {
		return class_exists( self::ADVANCED_FORMS, false ) || '' !== self::oldPlugin();
	}
}
