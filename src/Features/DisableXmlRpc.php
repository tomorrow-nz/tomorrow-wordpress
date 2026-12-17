<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'disable-xmlrpc',
	label: 'Disable XML-RPC',
	description: 'An old way for apps to sign in to WordPress, and a common target for password guessing.',
	page: Page::Security,
	group: 'Security',
	default: true,
)]
final class DisableXmlRpc {

	#[Hook( 'xmlrpc_enabled', Hook::LAST )]
	public function disable(): bool {
		return false;
	}

	#[Hook( 'xmlrpc_methods', Hook::LAST )]
	public function removeMethods(): array {
		return [];
	}

	#[Hook( 'init' )]
	public function removeLink(): void {
		remove_action( 'wp_head', 'rsd_link' );
	}
}
