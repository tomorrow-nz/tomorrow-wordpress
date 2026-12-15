<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WordPress settings screen a feature's checkbox is added to.
 */
enum Page: string {

	case Reading = 'reading';

	public function url(): string {
		return admin_url( "options-{$this->value}.php" );
	}
}
