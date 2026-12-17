<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves the order rows were dragged into as each post's menu_order.
 */
final class PostOrder {

	/**
	 * Put the posts dragged on one page of a list into their new order, in the places they already held among the rest.
	 *
	 * @param int[] $moved
	 */
	public static function arrange( string $type, array $moved ): void {
		global $wpdb;

		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT ID, menu_order FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('auto-draft', 'inherit') ORDER BY menu_order ASC, post_date DESC", $type ) );
		$places = array_column( $rows, 'menu_order', 'ID' );

		foreach ( self::reorder( array_keys( $places ), $moved ) as $index => $id ) {
			if ( (int) $places[ $id ] === $index + 1 ) {
				continue;
			}

			$wpdb->update( $wpdb->posts, [ 'menu_order' => $index + 1 ], [ 'ID' => $id ] );
			clean_post_cache( $id );
		}
	}

	private static function reorder( array $all, array $moved ): array {
		$moved = array_values( array_intersect( $moved, $all ) );
		$slots = array_keys( array_intersect( $all, $moved ) );

		return array_replace( $all, array_combine( $slots, $moved ) );
	}
}
