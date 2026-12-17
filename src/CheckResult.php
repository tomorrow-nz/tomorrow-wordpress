<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

enum CheckResult: string {

	case Passed  = 'success';
	case Failed  = 'error';
	case Unknown = 'warning';

	public function icon(): string {
		return match ( $this ) {
			self::Passed  => 'yes-alt',
			self::Failed  => 'dismiss',
			self::Unknown => 'warning',
		};
	}
}
