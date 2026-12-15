<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Tab;
use WP_Admin_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DisableComments implements Feature {

	const KEY = 'disable-comments';

	private const REVIEW_POST_TYPE = 'product';

	public function key(): string {
		return self::KEY;
	}

	public function label(): string {
		return __( 'Disable comments', 'tomorrow-wordpress' );
	}

	public function description(): string {
		return __( 'Blocks new comments and pingbacks everywhere, whatever each post says, and hides existing ones. Nothing is deleted. Product reviews are not affected.', 'tomorrow-wordpress' );
	}

	public function tab(): Tab {
		return Tab::Content;
	}

	public function enabledByDefault(): bool {
		return true;
	}

	public function register(): void {
		add_action( 'init', [ $this, 'removeSupport' ], PHP_INT_MAX );
		add_action( 'admin_menu', [ $this, 'removeMenus' ], PHP_INT_MAX );
		add_action( 'admin_bar_menu', [ $this, 'removeAdminBarLink' ], PHP_INT_MAX );
		add_filter( 'comments_open', [ $this, 'close' ], PHP_INT_MAX, 2 );
		add_filter( 'pings_open', [ $this, 'close' ], PHP_INT_MAX, 2 );
		add_filter( 'comments_array', [ $this, 'hideExisting' ], PHP_INT_MAX, 2 );
		add_filter( 'get_comments_number', [ $this, 'hideCount' ], PHP_INT_MAX, 2 );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );
	}

	/**
	 * Remove comment support, which also makes new posts default to closed.
	 */
	public function removeSupport(): void {
		foreach ( get_post_types() as $post_type ) {
			if ( self::REVIEW_POST_TYPE === $post_type ) {
				continue;
			}

			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}

	public function removeMenus(): void {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	public function removeAdminBarLink( WP_Admin_Bar $admin_bar ): void {
		$admin_bar->remove_node( 'comments' );
	}

	public function close( mixed $open, mixed $post_id ): bool {
		return $this->hasReviews( $post_id ) && $open;
	}

	public function hideExisting( mixed $comments, mixed $post_id ): mixed {
		return $this->hasReviews( $post_id ) ? $comments : [];
	}

	public function hideCount( mixed $count, mixed $post_id ): mixed {
		return $this->hasReviews( $post_id ) ? $count : 0;
	}

	/**
	 * WooCommerce product reviews are comments, with their own on/off setting.
	 */
	private function hasReviews( mixed $post_id ): bool {
		return self::REVIEW_POST_TYPE === get_post_type( $post_id );
	}
}
