<?php

namespace Tomorrow\WordPress\Cli;

use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Monitor\Reporter;
use Tomorrow\WordPress\Monitor\Scope;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check the fatal error reports this site sends to Tomorrow Studio.
 */
final class MonitorCommand {

	/**
	 * Send a test message to the monitoring channel, the way a fatal error would be sent.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Send it from a local or staging copy, which never reports real errors.
	 */
	public function test( array $args, array $flags ): void {
		$check = Reporter::test( isset( $flags['force'] ) ? Scope::Anywhere : Scope::LiveOnly );

		match ( $check->result ) {
			CheckResult::Passed  => WP_CLI::success( $check->message ),
			CheckResult::Failed  => WP_CLI::error( $check->message ),
			CheckResult::Unknown => WP_CLI::warning( "Skipped. {$check->message}" ),
		};
	}
}
