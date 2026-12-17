<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One thing that was checked and what was found, such as a DNS record SMTP2GO needs verified.
 */
final readonly class Check {

	public function __construct(
		public CheckResult $result,
		public string $message,
	) {}
}
