<?php

namespace Tomorrow\WordPress;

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

	private const SOURCE = 'lib/vendor/tomorrow/forms/src';

	private const ADVANCED_FORMS = 'AF';

	private const OWN_PLUGIN = 'Tomorrow\Forms\Autoloader';

	private const OWN_LOADER = [ self::OWN_PLUGIN, 'load' ];

	private static bool $started = false;

	/**
	 * Start forms switched on in the settings before the theme loads, so the theme finds their functions.
	 */
	#[Hook( 'plugins_loaded' )]
	public function startSaved(): void {
		if ( Features::isEnabled( Features::find( RunForms::KEY ) ) ) {
			self::start();
		}
	}

	/**
	 * Stop the daily clean-up of old entries when the forms are switched off, as deactivating their plugin did.
	 */
	#[Hook( 'updated_option' )]
	public function switchedOff( string $option, mixed $old, mixed $new ): void {
		if ( $new || ! self::$started || Features::find( RunForms::KEY )->option() !== $option ) {
			return;
		}

		Retention::unschedule();
	}

	/**
	 * Put the forms' own plugin back ahead of the packages' autoloader, which would hand it the copy carried here.
	 */
	public static function deferToOwnPlugin(): void {
		if ( ! class_exists( self::OWN_PLUGIN, false ) ) {
			return;
		}

		spl_autoload_unregister( self::OWN_LOADER );
		spl_autoload_register( self::OWN_LOADER, true, true );
	}

	public static function start(): void {
		if ( self::$started || self::isRunningElsewhere() ) {
			return;
		}

		Autoloader::register( self::PREFIX, Plugin::path( self::SOURCE ) );
		Forms::init();

		self::$started = true;
	}

	private static function isRunningElsewhere(): bool {
		return class_exists( self::ADVANCED_FORMS, false ) || class_exists( self::OWN_PLUGIN, false );
	}
}
