<?php

namespace Tomorrow\WordPress\Smtp2go;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The ways of sending a site can switch on under Settings > Email.
 */
enum Option {

	case ForceSender;

	case FastAccept;
}
