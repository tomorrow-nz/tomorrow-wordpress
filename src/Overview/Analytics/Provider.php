<?php

namespace Tomorrow\WordPress\Overview\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Somewhere the site's visitor numbers can be read from without credentials of the plugin's own.
 */
interface Provider {

	public function name(): string;

	/**
	 * Where the full report is, for the link under the numbers.
	 */
	public function url(): string;

	public function isConnected(): bool;

	public function canView(): bool;

	/**
	 * The last run of whole days beside the run before it, or null when the source would not answer.
	 */
	public function traffic( int $days ): ?Traffic;
}
