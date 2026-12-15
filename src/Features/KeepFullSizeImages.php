<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'keep-full-size-images',
	label: 'Keep large images at full size',
	description: 'WordPress shrinks anything over 2560 pixels when it is uploaded. Turn this on if the theme resizes images itself.',
	page: Page::Media,
	group: 'Large images',
)]
final class KeepFullSizeImages {

	#[Hook( 'big_image_size_threshold', Hook::LAST )]
	public function keep(): bool {
		return false;
	}
}
