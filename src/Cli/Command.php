<?php

namespace Tomorrow\WordPress\Cli;

use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Status;
use Tomorrow\WordPress\Updates\Channel;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check and set up the Tomorrow WordPress plugin.
 */
final class Command {

	/**
	 * Print the plugin's state on this site as JSON.
	 */
	public function status(): void {
		WP_CLI::line( wp_json_encode( Status::collect(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Switch a feature on or off.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The feature's key, from `wp tomorrow status`.
	 *
	 * <state>
	 * : Whether it should be on.
	 * ---
	 * options:
	 *   - on
	 *   - off
	 * ---
	 */
	public function feature( array $args ): void {
		[ $key, $state ] = $args;

		$feature = Features::find( $key ) ?? WP_CLI::error( "There is no feature called {$key}." );

		if ( Source::Theme === Features::source( $feature ) ) {
			WP_CLI::error( "The theme decides {$key}." );
		}

		Features::save( $feature, 'on' === $state );

		WP_CLI::success( "{$feature->label}: {$state}." );
	}

	/**
	 * Choose which releases this site receives.
	 *
	 * ## OPTIONS
	 *
	 * <channel>
	 * : The channel to follow.
	 * ---
	 * options:
	 *   - stable
	 *   - early
	 * ---
	 */
	public function channel( array $args ): void {
		update_option( Channel::OPTION, Channel::from( $args[0] )->value );

		WP_CLI::success( "This site now follows {$args[0]}." );
	}
}
