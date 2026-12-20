<?php

namespace Tomorrow\WordPress\Monitor;

use Tomorrow\WordPress\CheckResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this site would report a fatal error, and what stops it if not.
 */
enum State: string {

	case Ready = 'ready';

	case Off = 'off';

	case NoKey = 'no-key';

	case NotLive = 'not-live';

	public function message(): string {
		return match ( $this ) {
			self::Ready   => 'Fatal errors on this site are reported to Tomorrow.',
			self::Off     => 'Reporting fatal errors is switched off.',
			self::NoKey   => 'Waiting for the key: nothing is reported until ' . Webhook::KEY . ' is in the .env file above the site\'s folder.',
			self::NotLive => 'This is a local or staging copy, which never reports. The live site does.',
		};
	}

	public function result(): CheckResult {
		return self::Ready === $this ? CheckResult::Passed : CheckResult::Unknown;
	}
}
