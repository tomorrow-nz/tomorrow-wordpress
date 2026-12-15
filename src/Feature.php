<?php

namespace Tomorrow\WordPress;

use Attribute;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Marks a class as something the plugin can switch on or off, and describes it for the settings page.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Feature {

	public function __construct(
		public string $key,
		public string $label,
		public string $description,
		public Tab $tab,
		public bool $default = false,
	) {}
}
