<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

enum Tab: string {

	case Content = 'content';

	case Updates = 'updates';

	public function label(): string {
		return match ( $this ) {
			self::Content => __( 'Content', 'tomorrow-wordpress' ),
			self::Updates => __( 'Updates', 'tomorrow-wordpress' ),
		};
	}
}
