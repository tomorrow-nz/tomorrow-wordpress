<?php

namespace Tomorrow\WordPress;

use Tomorrow\WordPress\Admin\FeatureFields;
use Tomorrow\WordPress\Admin\SenderSection;
use Tomorrow\WordPress\Admin\SettingsPage;
use Tomorrow\WordPress\Admin\SupportForm;
use Tomorrow\WordPress\Admin\TestEmail;
use Tomorrow\WordPress\Cli\Command;
use Tomorrow\WordPress\Cli\MonitorCommand;
use Tomorrow\WordPress\Monitor\Reporter;
use Tomorrow\WordPress\Updates\Updater;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	const NAME = 'Tomorrow® WordPress';

	const SLUG = 'tomorrow-wordpress';

	const BASENAME = self::SLUG . '/' . self::SLUG . '.php';

	public static function init(): void {
		Reporter::watch();

		array_map( Hook::register( ... ), [
			new Library(),
			new FormsLibrary(),
			new AdvancedFormsMailchimp(),
			new Features(),
			new ActivityLog(),
			new FeatureFields(),
			new SenderSection(),
			new SettingsPage(),
			new SupportForm(),
			new TestEmail(),
			new Updater(),
		] );

		register_activation_hook( self::path( self::SLUG . '.php' ), Updater::enableOnce( ... ) );
		register_deactivation_hook( self::path( self::SLUG . '.php' ), FormsLibrary::stop( ... ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'tomorrow', Command::class );
			WP_CLI::add_command( 'tomorrow monitor', MonitorCommand::class );
		}
	}

	public static function version(): string {
		return self::header( 'Version' );
	}

	/**
	 * A line from the plugin's own header, such as "Tested up to", which WordPress does not read for us.
	 */
	public static function header( string $name ): string {
		return get_file_data( self::path( self::SLUG . '.php' ), [ 'value' => $name ] )['value'];
	}

	public static function path( string $file ): string {
		return dirname( __DIR__ ) . '/' . $file;
	}

	public static function url( string $file ): string {
		return plugins_url( $file, self::path( self::SLUG . '.php' ) );
	}

	/**
	 * When a script or stylesheet last changed, as its version, so a browser never keeps an old copy of one.
	 */
	public static function stamp( string $file ): string {
		return (string) filemtime( self::path( $file ) );
	}
}
