<?php

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Packages\Packagist;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/src/Autoloader.php';

Autoloader::register( 'Tomorrow\\WordPress\\', __DIR__ . '/src' );

array_map( fn ( Feature $feature ): bool => delete_option( $feature->option() ), Features::all() );

delete_option( ActivityLog::OPTION );
delete_option( Channel::OPTION );
delete_site_option( Updater::ENABLED_OPTION );
delete_site_transient( Updater::CACHE_KEY );
delete_site_transient( Packagist::CACHE_KEY );
