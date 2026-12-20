<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Takes anything that could be a secret or a person's details out of text before it leaves the site.
 */
final class Scrubber {

	private const WEBHOOK = '[webhook]';

	private const PATTERNS = [
		'/\b(https?:\/\/)[^\s\/@]+@/i'                           => '$1',
		'/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i'               => '[email]',
		'/\b(bearer|basic)\s+[A-Z0-9._~+\/=-]+/i'                => '$1 [redacted]',
		'/\b([\w-]*(?:pass(?:word|wd)?|pwd|secret|token|key|auth|signature)[\w-]*)(["\']?\s*(?:=>|[:=])\s*)(["\']?)[^\s"\',;&)]+/i' => '$1$2$3[redacted]',
		'/([?&][^=&\s#]+)=[^&\s#]*/'                             => '$1=…',
		'/\b(?=[A-Za-z]*\d)(?=\d*[A-Za-z])[A-Za-z0-9]{20,}\b/' => '[redacted]',
	];

	public static function clean( string $text ): string {
		$webhook = Webhook::url();

		if ( '' !== $webhook ) {
			$text = str_replace( $webhook, self::WEBHOOK, $text );
		}

		return (string) preg_replace( array_keys( self::PATTERNS ), array_values( self::PATTERNS ), $text );
	}
}
