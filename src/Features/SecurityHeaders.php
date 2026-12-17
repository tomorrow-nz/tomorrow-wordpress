<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'security-headers',
	label: 'Send security headers',
	description: 'Tells browsers to treat the site more strictly.',
	help: 'Browsers are told not to show the site inside another site, not to guess file types, to share less with sites it links to, and to always use HTTPS.',
	page: Page::Security,
	group: 'Security',
)]
final class SecurityHeaders {

	private const HEADERS = [
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options'        => 'SAMEORIGIN',
		'Referrer-Policy'        => 'strict-origin-when-cross-origin',
	];

	private const HTTPS_ONLY = [ 'Strict-Transport-Security' => 'max-age=31536000' ];

	#[Hook( 'wp_headers', Hook::LAST )]
	public function add( array $headers ): array {
		return $headers + self::HEADERS + ( is_ssl() ? self::HTTPS_ONLY : [] );
	}
}
