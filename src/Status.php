<?php

namespace Tomorrow\WordPress;

use Tomorrow\WordPress\Monitor\Reporter;
use Tomorrow\WordPress\Packages\Packages;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's state on this site, for WP-CLI and the debug information on its settings page.
 */
final class Status {

	public static function collect(): array {
		[ 'release' => $release, 'error' => $error ] = new Updater()->check();

		return [
			'version'              => Plugin::version(),
			'channel'              => Channel::current()->value,
			'latest'               => $release?->version,
			'update_error'         => $error,
			'auto_update'          => Updater::isAutomatic(),
			'last_checked'         => Updater::lastChecked(),
			'features'             => array_map( self::feature( ... ), array_column( Features::all(), null, 'key' ) ),
			'packages_from_plugin' => Library::isLoaded(),
			'packages'             => array_column( Packages::installed(), 'version', 'name' ),
			'cron_overdue_minutes' => self::cronOverdue(),
			'fatal_reports'        => Reporter::state()->value,
			'environment'          => self::environment(),
		];
	}

	private static function environment(): array {
		$theme = wp_get_theme();

		return [
			'type'         => Environment::current()->value,
			'wordpress'    => get_bloginfo( 'version' ),
			'php'          => PHP_VERSION,
			'memory_limit' => WP_MEMORY_LIMIT,
			'debug'        => WP_DEBUG,
			'error_log'    => ErrorLog::path(),
			'object_cache' => wp_using_ext_object_cache() ?? false,
			'theme'        => trim( "{$theme->get( 'Name' )} {$theme->get( 'Version' )}" ),
			'plugins'      => array_values( array_filter( array_map( self::pluginVersion( ... ), (array) get_option( 'active_plugins', [] ) ) ) ),
		];
	}

	private static function pluginVersion( string $file ): string {
		$path = WP_PLUGIN_DIR . "/{$file}";

		return is_readable( $path ) ? trim( implode( ' ', get_file_data( $path, [ 'Plugin Name', 'Version' ] ) ) ) : '';
	}

	private static function feature( Feature $feature ): array {
		return [
			'enabled' => Features::isEnabled( $feature ),
			'source'  => Features::source( $feature )->value,
		];
	}

	/**
	 * How late the oldest scheduled event is. Updates rely on WP-Cron, so a large number means the site will not update itself.
	 */
	private static function cronOverdue(): int {
		$due = array_keys( wp_get_ready_cron_jobs() );

		return $due ? intdiv( time() - min( $due ), MINUTE_IN_SECONDS ) : 0;
	}
}
