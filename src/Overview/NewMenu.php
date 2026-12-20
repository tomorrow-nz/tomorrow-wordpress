<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kinds of content this person may start from the overview's "New" button.
 */
final class NewMenu {

	private const SKIPPED = [ 'attachment' ];

	private const POSTS = 'post';

	private const LIST_SCREEN = 'edit.php';

	private const MENU_SLUG = 2;

	/**
	 * @return array<array{label: string, url: string, icon: string}>
	 */
	public static function items(): array {
		$types = array_filter( get_post_types( [ 'public' => true ], 'objects' ), self::isOffered( ... ) );

		return array_values( array_map(
			fn ( object $type ): array => [
				'label' => (string) $type->labels->singular_name,
				'url'   => admin_url( "post-new.php?post_type={$type->name}" ),
				'icon'  => Overview::icon( $type ),
			],
			$types
		) );
	}

	private static function isOffered( object $type ): bool {
		if ( ! $type->show_ui || in_array( $type->name, self::SKIPPED, true ) ) {
			return false;
		}

		return self::isInMenu( $type ) && current_user_can( $type->cap->create_posts );
	}

	/**
	 * A type listed under another menu counts as shown. One with a menu of its own is hidden once a site removes that menu.
	 */
	private static function isInMenu( object $type ): bool {
		global $menu;

		if ( true !== $type->show_in_menu ) {
			return (bool) $type->show_in_menu;
		}

		$screen = self::POSTS === $type->name ? self::LIST_SCREEN : self::LIST_SCREEN . "?post_type={$type->name}";

		return in_array( $screen, array_column( (array) $menu, self::MENU_SLUG ), true );
	}
}
