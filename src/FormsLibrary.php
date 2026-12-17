<?php

namespace Tomorrow\WordPress;

use Closure;
use Composer\Autoload\ClassLoader;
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
	 * A theme that switches the forms off in code gets its own classes under their namespace first. The functions it was given still find theirs.
	 */
	#[Hook( 'init', Hook::FIRST )]
	public function standDown(): void {
		if ( null === self::$loader || self::isWanted() ) {
			return;
		}

		spl_autoload_unregister( self::$loader );
		spl_autoload_register( self::$loader );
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

	public static function start(): void {
		if ( self::$started || self::isRunningElsewhere() || ! self::canRun() ) {
			return;
		}

		self::load();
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
			self::$loader = Autoloader::loader( self::PREFIX, Plugin::path( self::SOURCE ) );

			spl_autoload_register( self::$loader, true, true );
		}

		foreach ( self::FUNCTIONS as $file ) {
			require_once Plugin::path( self::SOURCE . "/{$file}" );
		}
	}

	private static function isWanted(): bool {
		return Features::isEnabled( Features::find( RunForms::KEY ) );
	}

	private static function isRunningElsewhere(): bool {
		return class_exists( self::ADVANCED_FORMS, false ) || class_exists( self::OWN_PLUGIN, false );
	}
}
