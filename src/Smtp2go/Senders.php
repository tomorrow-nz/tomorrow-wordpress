<?php

namespace Tomorrow\WordPress\Smtp2go;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks SMTP2GO whether it will take email from an address: it refuses senders whose domain or address the account has not verified.
 */
final class Senders {

	private const DOMAINS = 'domain/view';

	private const ADDRESSES = 'single_sender_emails/view';

	public static function look( string $key, string $address ): Sender {
		$domain  = strtolower( substr( strrchr( $address, '@' ) ?: '@', 1 ) );
		$domains = Api::ask( $key, self::DOMAINS );
		$known   = array_find( $domains['domains'] ?? [], fn ( array $entry ): bool => $domain === strtolower( $entry['domain']['fulldomain'] ?? '' ) )['domain'] ?? null;
		$dkim    = $known ? (bool) ( $known['dkim_verified'] ?? false ) : null;
		$path    = $known ? (bool) ( $known['rpath_verified'] ?? false ) : null;

		if ( $dkim && $path ) {
			return new Sender( $address, $domain, $dkim, $path );
		}

		$addresses = Api::ask( $key, self::ADDRESSES, [ 'email_address' => strtolower( $address ) ] );
		$single    = array_find( $addresses['senders'] ?? [], fn ( array $sender ): bool => 0 === strcasecmp( $address, $sender['email_address'] ?? '' ) );
		$verified  = (bool) ( $single['verified'] ?? false );
		$unknown   = $domains['error'] ?? ( $known ? '' : $addresses['error'] ?? '' );

		return new Sender( $address, $domain, $dkim, $path, $verified, $verified ? '' : $unknown );
	}
}
