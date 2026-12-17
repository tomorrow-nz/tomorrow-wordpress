<?php

namespace Tomorrow\WordPress\Smtp2go;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks SMTP2GO whether it will take email from an address: it refuses senders whose domain or address the account has not verified.
 */
final class Senders {

	private const API = 'https://api.smtp2go.com/v3/';

	private const DOMAINS = 'domain/view';

	private const ADDRESSES = 'single_sender_emails/view';

	private const TIMEOUT = 5;

	private const HTTP_OK = 200;

	public static function look( string $key, string $address ): Sender {
		$domain  = strtolower( substr( strrchr( $address, '@' ) ?: '@', 1 ) );
		$domains = self::ask( $key, self::DOMAINS );
		$known   = array_find( $domains['domains'] ?? [], fn ( array $entry ): bool => $domain === strtolower( $entry['domain']['fulldomain'] ?? '' ) )['domain'] ?? null;
		$dkim    = $known ? (bool) ( $known['dkim_verified'] ?? false ) : null;
		$path    = $known ? (bool) ( $known['rpath_verified'] ?? false ) : null;

		if ( $dkim && $path ) {
			return new Sender( $address, $domain, $dkim, $path );
		}

		$addresses = self::ask( $key, self::ADDRESSES, [ 'email_address' => strtolower( $address ) ] );
		$single    = array_find( $addresses['senders'] ?? [], fn ( array $sender ): bool => 0 === strcasecmp( $address, $sender['email_address'] ?? '' ) );
		$verified  = (bool) ( $single['verified'] ?? false );
		$unknown   = $domains['error'] ?? ( $known ? '' : $addresses['error'] ?? '' );

		return new Sender( $address, $domain, $dkim, $path, $verified, $verified ? '' : $unknown );
	}

	/**
	 * The `data` of SMTP2GO's answer, or the reason there is none under `error`.
	 */
	private static function ask( string $key, string $endpoint, array $filter = [] ): array {
		$response = wp_remote_post( self::API . $endpoint, [
			'timeout' => self::TIMEOUT,
			'headers' => [ 'Content-Type' => 'application/json' ],
			'body'    => wp_json_encode( [ 'api_key' => $key ] + $filter ),
		] );

		if ( is_wp_error( $response ) ) {
			return [ 'error' => $response->get_error_message() ];
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = (array) ( $body['data'] ?? $body ?? [] );

		return self::HTTP_OK === $code || isset( $data['error'] ) ? $data : [ 'error' => "HTTP {$code}" ];
	}
}
