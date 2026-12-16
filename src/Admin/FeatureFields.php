<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the features' checkboxes to the WordPress settings screens they belong on, one row per group. WordPress saves them.
 */
final class FeatureFields {

	#[Hook( 'admin_init' )]
	public function register(): void {
		$groups = [];

		foreach ( Features::all() as $feature ) {
			if ( Source::Theme !== Features::source( $feature ) ) {
				register_setting( $feature->page->value, $feature->option(), [ 'sanitize_callback' => self::sanitise( ... ) ] );
			}

			if ( $feature->input ) {
				register_setting( $feature->page->value, $feature->inputOption(), [ 'sanitize_callback' => 'sanitize_text_field' ] );
			}

			$groups[ $feature->page->value ][ $feature->group ][] = $feature;
		}

		foreach ( $groups as $page => $rows ) {
			foreach ( $rows as $group => $features ) {
				add_settings_field( 'tomorrow-' . sanitize_key( $group ), $group, $this->render( ... ), $page, 'default', [ 'group' => $group, 'features' => $features ] );
			}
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
}
