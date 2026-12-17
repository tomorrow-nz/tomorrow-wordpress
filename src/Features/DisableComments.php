<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use WP_Admin_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'disable-comments',
	label: 'Disable comments',
	description: 'Blocks new comments and pingbacks everywhere, and hides existing ones.',
	help: 'Applies whatever each post says. Nothing is deleted, and product reviews are not affected.',
	page: Page::Reading,
	group: 'Content',
	default: true,
)]
final class DisableComments {

	private const REVIEW_POST_TYPE = 'product';

	/**
	 * Remove comment support, which also makes new posts default to closed.
	 */
	#[Hook( 'init', Hook::LAST )]
	public function removeSupport(): void {
		foreach ( get_post_types() as $post_type ) {
			if ( self::REVIEW_POST_TYPE === $post_type ) {
				continue;
			}

			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}

	#[Hook( 'admin_menu', Hook::LAST )]
	public function removeMenus(): void {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	#[Hook( 'admin_bar_menu', Hook::LAST )]
	public function removeAdminBarLink( WP_Admin_Bar $admin_bar ): void {
		$admin_bar->remove_node( 'comments' );
	}

	#[Hook( 'comments_open', Hook::LAST )]
	#[Hook( 'pings_open', Hook::LAST )]
	public function close( mixed $open, mixed $post_id ): bool {
		return $this->hasReviews( $post_id ) && $open;
	}

	#[Hook( 'comments_array', Hook::LAST )]
	public function hideExisting( mixed $comments, mixed $post_id ): mixed {
		return $this->hasReviews( $post_id ) ? $comments : [];
	}

	#[Hook( 'get_comments_number', Hook::LAST )]
	public function hideCount( mixed $count, mixed $post_id ): mixed {
		return $this->hasReviews( $post_id ) ? $count : 0;
	}

	#[Hook( 'feed_links_show_comments_feed' )]
	public function hideFeed(): bool {
		return false;
	}

	/**
	 * WooCommerce product reviews are comments, with their own on/off setting.
	 */
	private function hasReviews( mixed $post_id ): bool {
		return self::REVIEW_POST_TYPE === get_post_type( $post_id );
	}
}
