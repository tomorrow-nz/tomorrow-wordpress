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
	key: 'hide-test-sites',
	label: 'Keep test sites out of search engines',
	description: 'Only affects local and staging copies.',
	help: 'On the live site it warns administrators if search engines are being turned away.',
	page: Page::Reading,
	group: 'Test sites',
	default: true,
)]
final class HideTestSites {

	#[Hook( 'wp_headers', Hook::LAST )]
	public function discourage( array $headers ): array {
		return Environment::Production === Environment::current() ? $headers : [ 'X-Robots-Tag' => 'noindex, nofollow' ] + $headers;
	}

	#[Hook( 'admin_notices' )]
	public function warn(): void {
		if ( Environment::Production !== Environment::current() || get_option( 'blog_public' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf( '<div class="notice notice-warning"><p>This site is telling search engines not to list it. <a href="%s">Change this under Settings &rsaquo; Reading</a>.</p></div>', esc_url( Page::Reading->url() ) );
	}
}
