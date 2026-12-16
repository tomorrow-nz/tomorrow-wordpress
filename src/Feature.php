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
		public ?string $input = null,
		public ?string $replaces = null,
	) {}

	public function option(): string {
		return 'tomorrow_wordpress_' . str_replace( '-', '_', $this->key );
	}

	public function inputOption(): string {
		return $this->option() . '_value';
	}

	/**
	 * What was typed into the feature's text box, for a feature whose attribute names one with `input`.
	 */
	public function value(): string {
		return (string) get_option( $this->inputOption(), '' );
	}
}
