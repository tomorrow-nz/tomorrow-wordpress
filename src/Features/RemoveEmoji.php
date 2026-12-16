<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'remove-emoji',
	label: 'Remove WordPress\'s emoji script',
	description: 'Every current browser shows emoji without it, so pages load a little faster.',
	page: Page::Writing,
	group: 'Content',
	default: true,
)]
final class RemoveEmoji {

	#[Hook( 'init' )]
	public function remove(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	}

	#[Hook( 'emoji_svg_url' )]
	public function removeHint(): bool {
		return false;
	}
}
