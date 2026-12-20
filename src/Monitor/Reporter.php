<?php

namespace Tomorrow\WordPress\Monitor;

use Throwable;
use Tomorrow\WordPress\Check;
use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Features;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the studio's monitoring channel when a request on the live site ends in a fatal error.
 */
final class Reporter {

	const FEATURE = 'report-fatal-errors';

	private const RESERVE = 512 * KB_IN_BYTES;

	private static ?string $reserve = null;

	/**
	 * Watch from the moment the plugin loads, so an error in a theme or a later plugin is caught. Memory is held back for an error that ran out of it.
	 */
	public static function watch(): void {
		self::$reserve = str_repeat( ' ', self::RESERVE );

		register_shutdown_function( self::shutdown( ... ) );
	}

	public static function shutdown(): void {
		self::$reserve = null;

		self::report( error_get_last() );
	}

	/**
	 * Report a request's last error if it was fatal. It runs on a site that is already failing, so nothing it does may fail in turn.
	 */
	public static function report( ?array $error ): void {
		if ( null === $error ) {
			return;
		}

		try {
			$fatal = Fatal::from( $error );

			if ( ! $fatal || $fatal->isOurs() || self::isCommandLine() || wp_is_maintenance_mode() || State::Ready !== self::state() ) {
				return;
			}

			self::send( $fatal );
		} catch ( Throwable ) {
			return;
		}
	}

	public static function state(): State {
		return match ( true ) {
			! Features::isEnabled( Features::find( self::FEATURE ) ) => State::Off,
			! Webhook::isSet()                                       => State::NoKey,
			Environment::Production !== Environment::current()       => State::NotLive,
			default                                                  => State::Ready,
		};
	}

	/**
	 * Send a labelled test message and say how it went, or why it was not sent.
	 */
	public static function test( Scope $scope ): Check {
		$state = self::state();

		if ( State::NotLive === $state && Scope::LiveOnly === $scope ) {
			return new Check( CheckResult::Unknown, $state->message() );
		}

		if ( in_array( $state, [ State::Off, State::NoKey ], true ) ) {
			return new Check( CheckResult::Unknown, $state->message() );
		}

		$failure = Webhook::post( Message::test(), Delivery::Waits );

		return '' === $failure
			? new Check( CheckResult::Passed, 'Sent a test message to the monitoring channel.' )
			: new Check( CheckResult::Failed, "The test message could not be sent: {$failure}." );
	}

	private static function send( Fatal $fatal ): void {
		$message = match ( Throttle::claim( $fatal->fingerprint() ) ) {
			Verdict::Send => Message::fatal( $fatal ),
			Verdict::Mute => Message::muted( Throttle::mutedUntil() ),
			Verdict::Skip => null,
		};

		if ( null === $message ) {
			return;
		}

		$failure = Webhook::post( $message, self::finishResponse() ? Delivery::Waits : Delivery::Detached );

		if ( '' !== $failure ) {
			Throttle::noteFailure( $failure );
		}
	}

	/**
	 * Hand the page to the visitor before talking to Slack, where PHP runs in a way that can.
	 */
	private static function finishResponse(): bool {
		return function_exists( 'fastcgi_finish_request' ) && fastcgi_finish_request();
	}

	private static function isCommandLine(): bool {
		return defined( 'WP_CLI' ) && WP_CLI;
	}
}
