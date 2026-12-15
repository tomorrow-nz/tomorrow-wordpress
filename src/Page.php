<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WordPress settings screen a feature's checkbox is added to.
 */
enum Page: string {

	case General = 'general';

	case Writing = 'writing';

	case Reading = 'reading';

	case Media = 'media';

	public function url(): string {
		return admin_url( "options-{$this->value}.php" );
	}
}
