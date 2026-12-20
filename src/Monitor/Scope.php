<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a test message may be sent from. Real errors are only ever reported from the live site.
 */
enum Scope {

	case LiveOnly;

	case Anywhere;
}
