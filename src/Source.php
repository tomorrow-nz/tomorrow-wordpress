<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What decided whether a feature is on.
 */
enum Source: string {

	case Theme = 'theme';

	case Setting = 'setting';

	case Standard = 'default';
}
