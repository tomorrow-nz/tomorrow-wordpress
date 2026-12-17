<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A feature that needs what its old plugin saved before that plugin can go.
 */
interface TakesOver {

	/**
	 * Copy the old plugin's settings into the feature's own. False leaves that plugin running, because the feature cannot do its job on this site.
	 */
	public static function adopt(): bool;
}
