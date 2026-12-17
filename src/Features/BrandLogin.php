<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'brand-login',
	label: 'Show the site\'s own logo on the login screen',
	description: 'Uses the theme\'s logo, or the site icon if there is none, and links it to the home page.',
	page: Page::General,
	group: 'Admin area',
)]
final class BrandLogin {

	#[Hook( 'login_enqueue_scripts' )]
	public function showLogo(): void {
		$logo = $this->logo();

		if ( $logo ) {
			wp_add_inline_style( 'login', ".login h1 a { width: 100%; background: url('{$logo}') center / contain no-repeat; }" );
		}
	}

	#[Hook( 'login_headerurl' )]
	public function link(): string {
		return home_url();
	}

	#[Hook( 'login_headertext' )]
	public function name(): string {
		return get_bloginfo( 'name' );
	}

	private function logo(): string {
		$logo = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) ?: get_site_icon_url( 192 );

		return esc_url( $logo );
	}
}
