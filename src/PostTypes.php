<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post types that hold a site's own content, as opposed to the records WordPress, ACF, the forms and WooCommerce keep for themselves.
 */
final class PostTypes {

	private const TOOLS = [ 'wp_', 'acf-', 'af_', 'shop_' ];

	/**
	 * @return array<string, string> Each post type's label, by its name.
	 */
	public static function content(): array {
		$types = array_filter( get_post_types( [ 'show_ui' => true ], 'objects' ), fn ( object $type ): bool => self::isContent( $type->name ) );

		return array_map( fn ( object $type ): string => $type->label, $types );
	}

	public static function isContent( string $type ): bool {
		return 'attachment' !== $type && ! array_any( self::TOOLS, fn ( string $prefix ): bool => str_starts_with( $type, $prefix ) );
	}
}
