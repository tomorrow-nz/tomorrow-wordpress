<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use WP_Admin_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'environment-badge',
	label: 'Label test sites in the admin bar',
	description: 'Shows "Local" or "Staging" so nobody mistakes a copy for the live site. Nothing shows on the live site.',
	page: Page::General,
	group: 'Test sites',
	default: true,
)]
final class EnvironmentBadge {

	#[Hook( 'admin_bar_menu', 1 )]
	public function add( WP_Admin_Bar $admin_bar ): void {
		$environment = Environment::current();

		if ( Environment::Production === $environment ) {
			return;
		}

		$admin_bar->add_node( [
			'id'     => 'tomorrow-environment',
			'parent' => 'top-secondary',
			'title'  => sprintf( '<span style="padding: 2px 8px; border-radius: 3px; background: #f0b849; color: #1e1e1e;">%s</span>', esc_html( $environment->name ) ),
		] );
	}
}
