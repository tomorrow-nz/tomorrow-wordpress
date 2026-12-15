<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who changed which setting, shown on the Updates tab.
 */
final class Changes {

	const OPTION = 'tomorrow_wordpress_changes';

	const KEPT = 50;

	public static function record( string $setting, string $value ): void {
		$change = [
			'time'    => time(),
			'user'    => wp_get_current_user()->user_login ?: 'WP-CLI',
			'setting' => $setting,
			'value'   => $value,
		];

		update_option( self::OPTION, array_slice( [ $change, ...self::all() ], 0, self::KEPT ), false );
	}

	public static function all(): array {
		return (array) get_option( self::OPTION, [] );
	}
}
