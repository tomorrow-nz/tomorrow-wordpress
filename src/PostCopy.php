<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A draft copy of a post with its content, custom fields and terms, for the Duplicate link.
 */
final class PostCopy {

	private const SUFFIX = ' (copy)';

	private const KEPT = [ 'post_type', 'post_content', 'post_excerpt', 'post_parent', 'menu_order', 'post_password', 'comment_status', 'ping_status' ];

	private const LEFT_BEHIND = '/^_(edit_lock|edit_last|wp_old_|wp_trash_|wp_desired_post_slug|dp_)/';

	/**
	 * The new post's ID, or 0 if WordPress could not save it.
	 */
	public static function of( object $post ): int {
		$copy = (int) wp_insert_post( wp_slash( [
			...array_intersect_key( get_object_vars( $post ), array_flip( self::KEPT ) ),
			'post_title'  => $post->post_title . self::SUFFIX,
			'post_status' => 'draft',
			'post_author' => get_current_user_id(),
		] ) );

		if ( ! $copy ) {
			return 0;
		}

		self::copyFields( $post->ID, $copy );
		self::copyTerms( $post, $copy );

		return $copy;
	}

	private static function copyFields( int $from, int $to ): void {
		foreach ( (array) get_post_meta( $from ) as $key => $values ) {
			if ( preg_match( self::LEFT_BEHIND, $key ) ) {
				continue;
			}

			foreach ( $values as $value ) {
				add_post_meta( $to, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
	}

	private static function copyTerms( object $post, int $copy ): void {
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			wp_set_object_terms( $copy, wp_get_object_terms( $post->ID, $taxonomy, [ 'fields' => 'ids' ] ), $taxonomy );
		}
	}
}
