<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'disable-file-editor',
	label: 'Disable the theme and plugin file editors',
	description: 'Removes the screens that let administrators edit the site\'s code from the dashboard.',
	page: Page::Security,
	group: 'Security',
	default: true,
)]
final class DisableFileEditor {

	private const CAPABILITIES = [ 'edit_files', 'edit_plugins', 'edit_themes' ];

	#[Hook( 'map_meta_cap' )]
	public function deny( array $capabilities, string $capability ): array {
		return in_array( $capability, self::CAPABILITIES, true ) ? [ 'do_not_allow' ] : $capabilities;
	}
}
