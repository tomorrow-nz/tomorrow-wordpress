<?php

namespace Tomorrow\WordPress;

use Attribute;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Marks a class as something the plugin can switch on or off, and describes it for the settings screen it appears on.
 */
#[Attribute( Attribute::TARGET_CLASS )]
final readonly class Feature {

	public function __construct(
		public string $key,
		public string $label,
		public string $description,
		public Page $page,
		public string $group,
		public bool $default = false,
	) {}

	public function option(): string {
		return 'tomorrow_wordpress_' . str_replace( '-', '_', $this->key );
	}
}
