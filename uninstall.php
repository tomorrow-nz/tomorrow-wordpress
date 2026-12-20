<?php

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\SiteOverview;
use Tomorrow\WordPress\Field;
use Tomorrow\WordPress\Monitor\Throttle;
use Tomorrow\WordPress\Overview\Cache;
use Tomorrow\WordPress\Packages\Packagist;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/src/Autoloader.php';

Autoloader::register( 'Tomorrow\\WordPress\\', __DIR__ . '/src' );

foreach ( Features::all() as $feature ) {
	delete_option( $feature->option() );

	array_map( fn ( Field $field ): bool => delete_option( $feature->fieldOption( $field->name ) ), $feature->fields );
}

delete_option( ActivityLog::OPTION );
delete_option( Channel::OPTION );
delete_option( Throttle::OPTION );
delete_site_option( Updater::ENABLED_OPTION );
delete_site_transient( Updater::CACHE_KEY );
delete_site_transient( Packagist::CACHE_KEY );
array_map( Cache::forget( ... ), Cache::KEYS );
array_map( fn ( string $choice ): bool => delete_metadata( 'user', 0, $choice, '', true ), [ SiteOverview::CHOSE_BOXES, SiteOverview::CHOSE_WELCOME ] );
