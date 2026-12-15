<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

array_map( delete_option( ... ), [
	'tomorrow_wordpress_features',
	'tomorrow_wordpress_changes',
	'tomorrow_wordpress_channel',
] );

delete_site_option( 'tomorrow_wordpress_auto_update_enabled' );
delete_site_transient( 'tomorrow_wordpress_manifest' );
