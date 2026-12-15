<?php

namespace Tomorrow\WordPress\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Keys {

	/**
	 * Public keys a release may be signed with, base64 encoded: the everyday key and an offline spare. With none, nothing is ever installed.
	 */
	const PUBLIC = [];
}
