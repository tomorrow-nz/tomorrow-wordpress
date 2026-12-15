<?php

namespace Tomorrow\WordPress;

use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's state on this site, for checking a site from WP-CLI.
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
			'cron_overdue_minutes' => self::cronOverdue(),
		];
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
