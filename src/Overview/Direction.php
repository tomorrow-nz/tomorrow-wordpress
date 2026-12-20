<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

enum Direction: string {

	case Up = 'up';

	case Down = 'down';

	case Level = 'level';

	public function arrow(): string {
		return match ( $this ) {
			self::Up    => '↑',
			self::Down  => '↓',
			self::Level => '→',
		};
	}
}
