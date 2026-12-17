<?php

namespace Tomorrow\WordPress;

use Tomorrow\Forms\Forms;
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
