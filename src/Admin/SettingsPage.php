<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Updates\Channel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings > Tomorrow®: features, updates, packages, debugging and support, each on its own tab.
 */
final class SettingsPage {

	const CAPABILITY = 'manage_options';

	#[Hook( 'admin_menu' )]
	public function addMenu(): void {
		add_options_page( Plugin::NAME, 'Tomorrow®', self::CAPABILITY, Plugin::SLUG, $this->render( ... ) );
	}

	#[Hook( 'admin_init' )]
	public function registerChannel(): void {
		register_setting( Plugin::SLUG, Channel::OPTION, [
			'sanitize_callback' => fn ( mixed $value ): string => ( Channel::tryFrom( (string) $value ) ?? Channel::current() )->value,
		] );
	}

	#[Hook( 'plugin_action_links_' . Plugin::BASENAME )]
	public function addLink( array $links ): array {
		return [ sprintf( '<a href="%s">Settings</a>', esc_url( admin_url( 'options-general.php?page=' . Plugin::SLUG ) ) ), ...$links ];
	}

	private function render(): void {
		require Plugin::path( 'views/settings.php' );
	}
}
