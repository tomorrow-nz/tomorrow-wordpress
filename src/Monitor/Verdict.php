<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What to do with an error once the hour's reports are counted.
 */
enum Verdict {

	case Send;

	case Mute;

	case Skip;
}
