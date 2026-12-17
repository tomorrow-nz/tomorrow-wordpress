<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A setting of a feature's own, drawn under its checkbox.
 */
final readonly class Field {

	private const DOMAIN = '{domain}';

	public function __construct(
		public string $name,
		public string $label,
		public FieldType $type = FieldType::Text,
		public string $placeholder = '',
	) {}

	/**
	 * The placeholder, with `{domain}` filled in as the site's own.
	 */
	public function hint(): string {
		return str_contains( $this->placeholder, self::DOMAIN ) ? str_replace( self::DOMAIN, Site::domain(), $this->placeholder ) : $this->placeholder;
	}
}
