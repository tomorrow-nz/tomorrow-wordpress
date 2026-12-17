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

	/**
	 * @param string[] $replaces
	 * @param Field[]  $fields
	 */
	public function __construct(
		public string $key,
		public string $label,
		public string $description,
		public Page $page,
		public string $group,
		public bool $default = false,
		public array $replaces = [],
		public array $fields = [],
		public string $help = '',
	) {}

	/**
	 * The description with the detail the settings screen keeps in a tooltip, for a page with room for both.
	 */
	public function explained(): string {
		return trim( "{$this->description} {$this->help}" );
	}

	public function option(): string {
		return 'tomorrow_wordpress_' . str_replace( '-', '_', $this->key );
	}

	public function fieldOption( string $name ): string {
		return "{$this->option()}_{$name}";
	}

	/**
	 * What was saved in one of the feature's `fields`, or an empty string if it never was.
	 */
	public function setting( string $name ): mixed {
		return get_option( $this->fieldOption( $name ), '' );
	}
}
