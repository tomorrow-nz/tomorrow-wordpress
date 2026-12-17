<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\PostCopy;
use Tomorrow\WordPress\PostTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'duplicate-posts',
	label: 'Duplicate posts',
	description: 'Adds a Duplicate link to each row of a post list.',
	help: 'The copy is a draft with the same content, custom fields, featured image and categories, and it opens for editing. Takes over from Duplicate Post and Duplicate Page, which it deactivates.',
	page: Page::Writing,
	group: 'Post lists',
	replaces: [ 'duplicate-post/duplicate-post.php', 'duplicate-page/duplicatepage.php' ],
)]
final class DuplicatePosts {

	const ACTION = 'tomorrow_duplicate_post';

	private const HAVE_THEIR_OWN = [ 'product' ];

	#[Hook( 'post_row_actions' )]
	#[Hook( 'page_row_actions' )]
	public function addLink( array $actions, object $post ): array {
		if ( ! self::mayDuplicate( $post ) ) {
			return $actions;
		}

		$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION . "&post={$post->ID}" ), self::nonce( $post ) );

		return [ ...$actions, 'duplicate' => sprintf( '<a href="%s">Duplicate</a>', esc_url( $url ) ) ];
	}

	#[Hook( 'admin_post_' . self::ACTION )]
	public function duplicate(): void {
		$post = get_post( (int) ( $_GET['post'] ?? 0 ) );

		if ( ! $post || ! self::mayDuplicate( $post ) ) {
			wp_die( 'You cannot duplicate this.', '', [ 'response' => 403 ] );
		}

		check_admin_referer( self::nonce( $post ) );

		$copy = PostCopy::of( $post ) ?: wp_die( 'The copy could not be saved.' );

		wp_safe_redirect( get_edit_post_link( $copy, 'raw' ) );
		exit;
	}

	private static function mayDuplicate( object $post ): bool {
		if ( 'trash' === $post->post_status || ! PostTypes::isContent( $post->post_type ) || in_array( $post->post_type, self::HAVE_THEIR_OWN, true ) ) {
			return false;
		}

		return current_user_can( 'edit_post', $post->ID ) && current_user_can( get_post_type_object( $post->post_type )->cap->create_posts );
	}

	private static function nonce( object $post ): string {
		return self::ACTION . "_{$post->ID}";
	}
}
