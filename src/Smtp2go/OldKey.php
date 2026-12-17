<?php

namespace Tomorrow\WordPress\Smtp2go;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The API key the SMTP2GO plugin saved, which it encrypts with a constant from wp-config.php.
 */
final class OldKey {

	private const OPTION = 'smtp2go_api_key';

	private const CIPHER = 'AES-256-CTR';

	private const PREFIX = 'api-';

	private const PASSWORD_CONSTANTS = [ 'SMTP2GO_ENCRYPTION_KEY', 'AUTH_KEY' ];

	private const PASSWORD_WITHOUT_ONE = 'default-key-not-secure';

	/**
	 * The key, or nothing where there is none or wp-config.php has changed since it was saved.
	 */
	public static function read(): string {
		$saved  = (string) get_option( self::OPTION, '' );
		$raw    = (string) base64_decode( $saved, true );
		$length = (int) openssl_cipher_iv_length( self::CIPHER );
		$keys   = array_map( fn ( string $password ): string => (string) openssl_decrypt( substr( $raw, $length ), self::CIPHER, $password, 0, substr( $raw, 0, $length ) ), self::passwords() );

		return array_find( [ $saved, ...$keys ], fn ( string $key ): bool => str_starts_with( $key, self::PREFIX ) ) ?? '';
	}

	/**
	 * @return string[]
	 */
	private static function passwords(): array {
		$defined = array_map( constant( ... ), array_filter( self::PASSWORD_CONSTANTS, defined( ... ) ) );

		return [ ...array_filter( $defined ), self::PASSWORD_WITHOUT_ONE ];
	}
}
