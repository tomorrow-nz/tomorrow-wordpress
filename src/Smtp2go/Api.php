<?php

namespace Tomorrow\WordPress\Smtp2go;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asks SMTP2GO about the account behind an API key.
 */
final class Api {

	private const URL = 'https://api.smtp2go.com/v3/';

	private const TIMEOUT = 5;

	private const HTTP_OK = 200;

	private const HTTP_REFUSED = [ 400, 401, 403 ];

	/**
	 * The `data` of SMTP2GO's answer, its refusal included, or the reason there is none under `error` alone.
	 */
	public static function ask( string $key, string $endpoint, array $filter = [] ): array {
		$response = wp_remote_post( self::URL . $endpoint, [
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

		$answered = self::HTTP_OK === $code || ( isset( $data['error'] ) && in_array( $code, self::HTTP_REFUSED, true ) );

		return $answered ? $data : [ 'error' => "HTTP {$code}" ];
	}
}
