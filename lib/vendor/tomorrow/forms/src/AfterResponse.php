<?php

namespace Tomorrow\Forms;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the slow follow-up work of a submission (emails) once the visitor already has their response.
 */
final class AfterResponse {

	const HOOK = 'tomorrow/forms/after_response';

	// WordPress flushes its output buffers at 1; a theme's own shutdown work comes at 10.
	const ON_SHUTDOWN = 2;

	private static ?Submission $queued = null;

	/**
	 * Hooked ahead of a theme's shutdown work, which may clean up what the emails still need.
	 */
	public static function queue( Submission $submission ): void {
		self::$queued = $submission;

		add_action( 'shutdown', [ self::class, 'dispatch' ], self::ON_SHUTDOWN );
	}

	/**
	 * Fire the after-response action for the queued submission, once, logging anything a listener throws.
	 */
	public static function dispatch(): void {
		$submission   = self::$queued;
		self::$queued = null;

		if ( null === $submission ) {
			return;
		}

		self::releaseVisitor();

		try {
			do_action( self::HOOK, $submission );
		} catch ( Throwable $error ) {
			error_log( self::describe( $submission, $error ) );
		}
	}

	private static function releaseVisitor(): void {
		ignore_user_abort( true );

		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();

			return;
		}

		flush();
	}

	private static function describe( Submission $submission, Throwable $error ): string {
		return sprintf(
			'Tomorrow Forms: after-response work failed for %s: %s in %s:%d',
			$submission->form->key,
			$error->getMessage(),
			$error->getFile(),
			$error->getLine()
		);
	}
}
