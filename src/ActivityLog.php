<?php

namespace Tomorrow\WordPress;

use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What has happened to the plugin on this site: settings changed, updates installed or refused, and features that failed.
 */
final class ActivityLog {

	const OPTION = 'tomorrow_wordpress_log';

	const KEPT = 50;

	const SYSTEM = 'System';

	#[Hook( 'added_option' )]
	public function settingAdded( string $option, mixed $value ): void {
		if ( Features::findByOption( $option )?->default === (bool) $value ) {
			return;
		}

		$this->settingChanged( $option, null, $value );
	}

	#[Hook( 'updated_option' )]
	public function settingChanged( string $option, mixed $before, mixed $value ): void {
		$feature = Features::findByOption( $option );

		// Other plugins save options while plugins load, before WordPress can say who is signed in.
		if ( ! $feature && Channel::OPTION !== $option ) {
			return;
		}

		$user = wp_get_current_user()->user_login ?: 'WP-CLI';

		if ( $feature ) {
			self::write( "{$feature->label}: " . ( $value ? 'on' : 'off' ), $user );
		}

		if ( Channel::OPTION === $option ) {
			self::write( "Release channel: {$value}", $user );
		}
	}

	#[Hook( 'upgrader_process_complete' )]
	public function updated( object $upgrader, array $extra ): void {
		$plugins = $extra['plugins'] ?? [ $extra['plugin'] ?? '' ];

		if ( 'update' === ( $extra['action'] ?? '' ) && in_array( Plugin::BASENAME, $plugins, true ) ) {
			self::write( 'Updated to ' . Plugin::version() );
		}
	}

	#[Hook( 'wp_error_added' )]
	public function updateRefused( string|int $code, string $message ): void {
		if ( in_array( $code, Updater::ERRORS, true ) ) {
			self::write( $message );
		}
	}

	public static function write( string $message, string $user = self::SYSTEM ): void {
		$entry = [
			'time'    => time(),
			'user'    => $user,
			'message' => $message,
		];

		update_option( self::OPTION, array_slice( [ $entry, ...self::all() ], 0, self::KEPT ), false );
	}

	/**
	 * Write a message that could repeat on every request, at most once a day.
	 */
	public static function writeDaily( string $message ): void {
		$repeats = fn ( array $entry ): bool => $entry['message'] === $message && $entry['time'] > time() - DAY_IN_SECONDS;

		if ( ! array_any( self::all(), $repeats ) ) {
			self::write( $message );
		}
	}

	/**
	 * @return array<array{time: int, user: string, message: string}>
	 */
	public static function all(): array {
		return (array) get_option( self::OPTION, [] );
	}
}
