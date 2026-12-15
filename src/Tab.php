<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

enum Tab: string {

	case Content = 'content';

	case Updates = 'updates';
}
