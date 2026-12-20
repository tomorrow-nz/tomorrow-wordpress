<?php

namespace Tomorrow\WordPress\Monitor;

use Tomorrow\WordPress\ActivityLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a failing site from flooding the channel: each error once an hour, and only so many different errors.
 */
final class Throttle {

	const OPTION = 'tomorrow_wordpress_fatal_reports';

	const CAP = 10;

	private const WINDOW = HOUR_IN_SECONDS;

	private const EMPTY = [
		'sent'   => [],
		'muted'  => 0,
		'failed' => 0,
	];

	/**
	 * Decide on an error and record the decision first, so an error that cannot be recorded is never sent twice.
	 */
	public static function claim( string $fingerprint ): Verdict {
		$state = self::state();

		if ( isset( $state['sent'][ $fingerprint ] ) ) {
			return Verdict::Skip;
		}

		if ( count( $state['sent'] ) < self::CAP ) {
			$state['sent'][ $fingerprint ] = time();

			return self::save( $state ) ? Verdict::Send : Verdict::Skip;
		}

		if ( $state['muted'] > time() ) {
			return Verdict::Skip;
		}

		$state['muted'] = min( $state['sent'] ) + self::WINDOW;

		return self::save( $state ) ? Verdict::Mute : Verdict::Skip;
	}

	/**
	 * When the oldest of the hour's reports is an hour old and the next error can be sent.
	 */
	public static function mutedUntil(): int {
		return self::state()['muted'];
	}

	/**
	 * Note a report that could not be sent in the activity log, at most once an hour.
	 */
	public static function noteFailure( string $reason ): void {
		$state = self::state();

		if ( $state['failed'] > time() - self::WINDOW ) {
			return;
		}

		$state['failed'] = time();

		if ( self::save( $state ) ) {
			ActivityLog::write( "A fatal error could not be reported to Tomorrow: {$reason}" );
		}
	}

	/**
	 * @return array{sent: array<string, int>, muted: int, failed: int}
	 */
	private static function state(): array {
		$state = (array) get_option( self::OPTION, [] ) + self::EMPTY;

		$state['sent'] = array_filter( (array) $state['sent'], fn ( int $time ): bool => $time > time() - self::WINDOW );

		return $state;
	}

	private static function save( array $state ): bool {
		return (bool) update_option( self::OPTION, $state, false );
	}
}
