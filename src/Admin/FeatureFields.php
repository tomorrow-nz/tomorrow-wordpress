<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds each feature's checkbox to the WordPress settings screen it belongs on, which also saves it.
 */
final class FeatureFields {

	#[Hook( 'admin_init' )]
	public function register(): void {
		foreach ( Features::all() as $feature ) {
			add_settings_field( $feature->option(), $feature->label, $this->render( ... ), $feature->page->value, 'default', [ 'feature' => $feature ] );

			if ( Source::Theme !== Features::source( $feature ) ) {
				register_setting( $feature->page->value, $feature->option(), [ 'sanitize_callback' => self::sanitise( ... ) ] );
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
	 * @param array{feature: Feature} $arguments
	 */
	private function render( array $arguments ): void {
		$feature = $arguments['feature'];
		$locked  = Source::Theme === Features::source( $feature );

		require dirname( __DIR__, 2 ) . '/views/feature.php';
	}
}
