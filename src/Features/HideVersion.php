<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'hide-version',
	label: 'Hide the WordPress version',
	description: 'Removes the tag that announces the version in the site\'s pages and feeds.',
	page: Page::Security,
	group: 'Security',
	default: true,
)]
final class HideVersion {

	#[Hook( 'the_generator', Hook::LAST )]
	public function remove(): string {
		return '';
	}
}
