<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One part of the dashboard's site overview, drawn by the file of the same name in views/overview.
 */
interface Panel {

	public function view(): string;

	/**
	 * What the view prints. Empty when the panel has no source on this site or this person may not see it, which leaves it out.
	 */
	public function data(): array;
}
