<?php

namespace Tomorrow\WordPress\Smtp2go;

use Tomorrow\WordPress\Check;
use Tomorrow\WordPress\CheckResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether SMTP2GO lets an API key send email.
 */
final class Key {

	private const PERMISSIONS = 'api_keys/permissions';

	private const SEND = '/email/send';

	private const MAY_NOT_ASK = 'E_ApiResponseCodes.ENDPOINT_PERMISSION_DENIED';

	public static function check( string $key ): Check {
		$answer = Api::ask( $key, self::PERMISSIONS );

		if ( in_array( self::SEND, $answer, true ) ) {
			return new Check( CheckResult::Passed, 'This site\'s SMTP2GO API key may send email.' );
		}

		if ( self::isTurnedDown( $answer ) ) {
			return new Check( CheckResult::Failed, sprintf( 'SMTP2GO turned down this site\'s API key: %s.', rtrim( $answer['error'], '.' ) ) );
		}

		if ( $answer && ! isset( $answer['error'] ) ) {
			return new Check( CheckResult::Failed, 'This site\'s SMTP2GO API key is not allowed to send email. Give it the ' . self::SEND . ' permission in SMTP2GO.' );
		}

		return new Check( CheckResult::Unknown, 'SMTP2GO would not say whether this site\'s API key may send email.' );
	}

	/**
	 * SMTP2GO names a code when it answers for the key, and none when the answer never came.
	 */
	private static function isTurnedDown( array $answer ): bool {
		return isset( $answer['error'], $answer['error_code'] ) && self::MAY_NOT_ASK !== $answer['error_code'];
	}
}
