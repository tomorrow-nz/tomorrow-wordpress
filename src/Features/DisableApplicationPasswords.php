<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'disable-application-passwords',
	label: 'Disable application passwords',
	description: 'Leave this off if another service signs in to this site, such as a CRM or an automation tool.',
	page: Page::General,
	group: 'Signing in',
)]
final class DisableApplicationPasswords {

	#[Hook( 'wp_is_application_passwords_available', Hook::LAST )]
	public function disable(): bool {
		return false;
	}
}
