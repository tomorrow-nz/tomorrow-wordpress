<?php

namespace Tomorrow\WordPress\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

enum Urgency: string {

	case Low = 'low';

	case Normal = 'normal';

	case Urgent = 'urgent';

	public function label(): string {
		return match ( $this ) {
			self::Low    => 'Whenever you can',
			self::Normal => 'Normal',
			self::Urgent => 'Urgent: the site or sales are affected',
		};
	}
}
