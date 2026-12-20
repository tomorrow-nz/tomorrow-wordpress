<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a post to the webhook waits to hear how it went.
 */
enum Delivery {

	case Waits;

	case Detached;
}
