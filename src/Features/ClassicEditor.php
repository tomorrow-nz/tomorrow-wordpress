<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'classic-editor',
	label: 'Use the classic editor',
	description: 'Switches the block editor off for every post type, in place of the Classic Editor plugin.',
	page: Page::Writing,
	group: 'Editor',
)]
final class ClassicEditor {

	#[Hook( 'use_block_editor_for_post_type', Hook::LAST )]
	#[Hook( 'use_block_editor_for_post', Hook::LAST )]
	public function useClassic(): bool {
		return false;
	}
}
