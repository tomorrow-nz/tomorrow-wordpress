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
	description: 'Switches the block editor off for every post type.',
	help: 'Takes over from the Classic Editor plugin, which it deactivates.',
	page: Page::Writing,
	group: 'Content',
	replaces: [ 'classic-editor/classic-editor.php' ],
)]
final class ClassicEditor {

	private const OLD_PLUGIN_OPTION = 'classic-editor-replace';

	private const SITE_CHOSE_BLOCKS = 'block';

	#[Hook( 'use_block_editor_for_post_type', Hook::LAST )]
	#[Hook( 'use_block_editor_for_post', Hook::LAST )]
	public function useClassic( bool $blocks ): bool {
		return self::SITE_CHOSE_BLOCKS === get_option( self::OLD_PLUGIN_OPTION ) ? $blocks : false;
	}
}
