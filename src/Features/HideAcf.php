<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'hide-acf',
	label: 'Hide the ACF field editor',
	description: 'Removes the ACF menu on staging and live, so fields are only changed in the theme.',
	help: 'Editing content is not affected.',
	page: Page::General,
	group: 'Admin area',
)]
final class HideAcf {

	#[Hook( 'acf/settings/show_admin', Hook::LAST )]
	public function hide( bool $shown ): bool {
		return Environment::Local === Environment::current() ? $shown : false;
	}
}
