<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What kind of setting a feature's field holds, which decides how it is drawn and saved.
 */
enum FieldType {

	case Text;

	case Secret;

	case PostTypes;

	case Slug;

	case Toggle;

	private const WORDPRESS_OWN = [ 'wp-admin', 'wp-content', 'wp-includes', 'wp-json' ];

	/**
	 * Tidy what the settings screen posted. A secret still showing its dots keeps the one already saved, and an emptied one is removed.
	 */
	public function clean( mixed $value, mixed $saved ): mixed {
		return match ( $this ) {
			self::Text      => sanitize_text_field( (string) $value ),
			self::Secret    => self::seal( sanitize_text_field( (string) $value ), (string) $saved ),
			self::PostTypes => array_values( array_filter( array_map( sanitize_key( ... ), (array) $value ) ) ),
			self::Slug      => self::address( sanitize_title_with_dashes( (string) $value ) ),
			self::Toggle    => $value ? '1' : '',
		};
	}

	private static function address( string $slug ): string {
		return in_array( $slug, self::WORDPRESS_OWN, true ) ? '' : $slug;
	}

	private static function seal( string $value, string $saved ): string {
		if ( str_contains( $value, Secret::MASK ) ) {
			return $saved;
		}

		if ( '' === $value ) {
			return '';
		}

		return '' === Secret::open( $value ) ? Secret::seal( $value ) : $value;
	}
}
