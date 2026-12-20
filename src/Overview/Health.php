<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Studio;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How Site Health rates the site, the few things someone should act on, and a way to ask the studio for help. Someone who may see none of them gets no panel.
 */
final class Health implements Panel {

	private const HEALTH_CAPABILITY = 'view_site_health_checks';

	private const SETTINGS_CAPABILITY = 'manage_options';

	private const COMMENTS_CAPABILITY = 'moderate_comments';

	private const HIDDEN = '0';

	public function view(): string {
		return 'health';
	}

	public function data(): array {
		$rated   = current_user_can( self::HEALTH_CAPABILITY );
		$items   = array_values( array_filter( [ self::updates(), self::hiddenFromSearch(), self::comments() ] ) );
		$support = Overview::support();

		if ( ! $rated && ! $items && ! $support ) {
			return [];
		}

		return [
			'health'  => $rated ? SiteHealth::latest() : null,
			'url'     => $rated ? admin_url( 'site-health.php' ) : '',
			'items'   => $items,
			'support' => $support,
		];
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
			'icon' => 'update',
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
			'icon' => 'hidden',
			'text' => 'Search engines are being asked not to list this site.',
			'link' => 'Reading settings',
			'url'  => admin_url( 'options-reading.php' ),
		];
	}

	private static function comments(): ?array {
		$waiting = current_user_can( self::COMMENTS_CAPABILITY ) ? (int) wp_count_comments()->moderated : 0;

		if ( ! $waiting ) {
			return null;
		}

		return [
			'icon' => 'admin-comments',
			'text' => 1 === $waiting ? '1 comment is waiting to be approved.' : "{$waiting} comments are waiting to be approved.",
			'link' => 'Moderate',
			'url'  => admin_url( 'edit-comments.php?comment_status=moderated' ),
		];
	}
}
