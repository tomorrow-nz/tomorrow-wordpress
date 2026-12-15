<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One thing the plugin does to a site, which can be switched on or off.
 */
interface Feature {

	public function key(): string;

	public function label(): string;

	public function description(): string;

	public function tab(): Tab;

	public function enabledByDefault(): bool;

	/**
	 * Add the feature's hooks. Runs once the theme has loaded, and only when the feature is on.
	 */
	public function register(): void;
}
