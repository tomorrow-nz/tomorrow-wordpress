<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'tidy-dashboard',
	label: 'Tidy the dashboard',
	description: 'Hides the welcome panel, WordPress news, quick draft and site health boxes.',
	page: Page::General,
	group: 'Admin area',
)]
final class TidyDashboard {

	private const BOXES = [
		'dashboard_primary'     => 'side',
		'dashboard_quick_press' => 'side',
		'dashboard_site_health' => 'normal',
	];

	#[Hook( 'wp_dashboard_setup', Hook::LAST )]
	public function removeBoxes(): void {
		remove_action( 'welcome_panel', 'wp_welcome_panel' );

		foreach ( self::BOXES as $box => $column ) {
			remove_meta_box( $box, 'dashboard', $column );
		}
	}
}
