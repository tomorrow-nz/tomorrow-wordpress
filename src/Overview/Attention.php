<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Studio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The few things about the site someone should act on. Nothing to act on leaves the panel out.
 */
final class Attention implements Panel {

	private const SETTINGS_CAPABILITY = 'manage_options';

	private const HIDDEN = '0';

	public function view(): string {
		return 'attention';
	}

	public function data(): array {
		$items = array_values( array_filter( [ self::updates(), self::hiddenFromSearch() ] ) );

		return $items ? [ 'items' => $items ] : [];
	}

	/**
	 * The studio installs updates, so a client is not asked to. WordPress counts only those this person is allowed to install.
	 */
	private static function updates(): ?array {
		$waiting = Studio::isSignedIn() ? (int) ( wp_get_update_data()['counts']['total'] ?? 0 ) : 0;

		if ( ! $waiting ) {
			return null;
		}

		return [
			'text' => 1 === $waiting ? '1 update is waiting to be installed.' : "{$waiting} updates are waiting to be installed.",
			'link' => 'Review updates',
			'url'  => self_admin_url( 'update-core.php' ),
		];
	}

	private static function hiddenFromSearch(): ?array {
		$hidden = Environment::Production === Environment::current() && self::HIDDEN === (string) get_option( 'blog_public' );

		if ( ! $hidden || ! current_user_can( self::SETTINGS_CAPABILITY ) ) {
			return null;
		}

		return [
			'text' => 'Search engines are being asked not to list this site.',
			'link' => 'Reading settings',
			'url'  => admin_url( 'options-reading.php' ),
		];
	}
}
