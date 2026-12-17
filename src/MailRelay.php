<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The relay a server's own mail goes through, which sending through SMTP2GO overrules for a site.
 */
final class MailRelay {

	private const POSTFIX = '/etc/postfix/main.cf';

	private const SETTING = '/^relayhost[ \t]*=[ \t]*(.*)$/m';

	private const HOST = '/^\[?([^\]]+?)\]?(?::\d+)?$/';

	/**
	 * The host Postfix passes email on to, or nothing when it delivers email itself or its settings cannot be read.
	 */
	public static function host( string $settings = self::POSTFIX ): string {
		if ( ! @is_readable( $settings ) ) {
			return '';
		}

		preg_match_all( self::SETTING, (string) file_get_contents( $settings ), $found );

		return preg_replace( self::HOST, '$1', trim( (string) end( $found[1] ) ) );
	}
}
