<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Features\SendWithSmtp2go;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "Sender verification" section on Settings > Email, for a site with an SMTP2GO key. SMTP2GO is only asked when the page is drawn.
 */
final class SenderSection {

	private const ID = 'tomorrow-sender';

	#[Hook( 'admin_init' )]
	public function register(): void {
		if ( SendWithSmtp2go::hasKey() ) {
			add_settings_section( self::ID, 'Sender verification', $this->render( ... ), Page::Email->group() );
		}
	}

	private function render(): void {
		$sender = SendWithSmtp2go::sender();

		require Plugin::path( 'views/sender.php' );
	}
}
