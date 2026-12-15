<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Tab;
use Tomorrow\WordPress\Updates\Channel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsPage {

	const ACTION = 'tomorrow_wordpress_save';

	const CAPABILITY = 'manage_options';

	#[Hook( 'admin_menu' )]
	public function addMenu(): void {
		add_menu_page( Plugin::NAME, 'Tomorrow®', self::CAPABILITY, Plugin::SLUG, $this->render( ... ), 'dashicons-admin-generic' );
		add_options_page( Plugin::NAME, 'Tomorrow® Settings', self::CAPABILITY, 'admin.php?page=' . Plugin::SLUG );
	}

	#[Hook( 'plugin_action_links_' . Plugin::BASENAME )]
	public function addLink( array $links ): array {
		return [ sprintf( '<a href="%s">Settings</a>', esc_url( self::url() ) ), ...$links ];
	}

	#[Hook( 'admin_enqueue_scripts' )]
	public function enqueue( string $page ): void {
		if ( 'toplevel_page_' . Plugin::SLUG !== $page ) {
			return;
		}

		wp_enqueue_style( Plugin::SLUG, Plugin::url( 'assets/admin.css' ), [], Plugin::version() );
	}

	#[Hook( 'admin_post_' . self::ACTION )]
	public function handle(): void {
		check_admin_referer( self::ACTION );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( 'You cannot change these settings.', 403 );
		}

		$tab = $this->tab( $_POST['tab'] ?? '' );

		$this->save( $tab, (array) ( $_POST['features'] ?? [] ) );

		if ( Tab::Updates === $tab ) {
			Channel::tryFrom( (string) ( $_POST['channel'] ?? '' ) )?->choose();
		}

		wp_safe_redirect( add_query_arg( 'saved', 1, self::url( $tab ) ) );
		exit;
	}

	/**
	 * Save a tab's features from the keys that were ticked, leaving alone those the theme decides.
	 */
	public function save( Tab $tab, array $ticked ): void {
		foreach ( $this->features( $tab ) as $feature ) {
			$enabled = isset( $ticked[ $feature->key ] );

			if ( Source::Theme === Features::source( $feature ) || Features::isEnabled( $feature ) === $enabled ) {
				continue;
			}

			Features::save( $feature, $enabled );
		}
	}

	public static function url( Tab $tab = Tab::Content ): string {
		return admin_url( 'admin.php?page=' . Plugin::SLUG . "&tab={$tab->value}" );
	}

	private function render(): void {
		$current  = $this->tab( $_GET['tab'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$features = $this->features( $current );

		require Plugin::path( 'views/settings.php' );
	}

	private function tab( mixed $value ): Tab {
		return Tab::tryFrom( is_string( $value ) ? $value : '' ) ?? Tab::Content;
	}

	/**
	 * @return array<class-string, Feature>
	 */
	private function features( Tab $tab ): array {
		return array_filter( Features::all(), fn ( Feature $feature ): bool => $feature->tab === $tab );
	}
}
