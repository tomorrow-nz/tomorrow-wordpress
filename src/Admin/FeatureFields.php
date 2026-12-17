<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the features' checkboxes to the screens they belong on, one row per group, and our own screens to the Settings menu. WordPress saves them.
 */
final class FeatureFields {

	private const STYLE = 'tomorrow-settings';

	private const BEFORE_TOMORROW = 9;

	#[Hook( 'admin_menu', self::BEFORE_TOMORROW )]
	public function addPages(): void {
		foreach ( Page::OURS as $screen ) {
			add_options_page( $screen->name, $screen->name, SettingsPage::CAPABILITY, $screen->slug(), fn () => $this->draw( $screen ) );
		}
	}

	#[Hook( 'admin_init' )]
	public function register(): void {
		$groups = [];

		foreach ( Features::all() as $feature ) {
			if ( Source::Theme !== Features::source( $feature ) ) {
				register_setting( $feature->page->group(), $feature->option(), [ 'sanitize_callback' => self::sanitise( ... ) ] );
			}

			foreach ( $feature->fields as $field ) {
				$option = $feature->fieldOption( $field->name );

				register_setting( $feature->page->group(), $option, [ 'sanitize_callback' => fn ( mixed $value ): mixed => $field->type->clean( $value, get_option( $option, '' ) ) ] );
			}

			$groups[ $feature->page->group() ][ $feature->group ][] = $feature;
		}

		foreach ( $groups as $page => $rows ) {
			foreach ( $rows as $group => $features ) {
				add_settings_field( 'tomorrow-' . sanitize_key( $group ), $group, $this->render( ... ), $page, 'default', [ 'group' => $group, 'features' => $features ] );
			}
		}
	}

	#[Hook( 'admin_enqueue_scripts' )]
	public function style( string $screen ): void {
		$screens = array_map( fn ( Page $page ): string => $page->screen(), Page::cases() );

		if ( in_array( $screen, $screens, true ) ) {
			wp_enqueue_style( self::STYLE, Plugin::url( 'assets/settings.css' ), [ 'dashicons' ], Plugin::stamp( 'assets/settings.css' ) );
		}
	}

	/**
	 * WordPress sends nothing for a box that was not ticked.
	 */
	public static function sanitise( mixed $value ): string {
		return $value ? '1' : '0';
	}

	/**
	 * @param array{group: string, features: Feature[]} $row
	 */
	private function render( array $row ): void {
		require Plugin::path( 'views/features.php' );
	}

	private function draw( Page $screen ): void {
		require Plugin::path( 'views/page.php' );
	}
}
