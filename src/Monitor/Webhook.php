<?php

namespace Tomorrow\WordPress\Monitor;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The studio's monitoring channel. Its address is never saved in the database: it comes from wp-config.php or the .env file above the site's folder.
 */
final class Webhook {

	const KEY = 'TOMORROW_MONITOR_WEBHOOK';

	private const TIMEOUT = 3;

	private const SCHEMES = [ 'http', 'https' ];

	private const OK = 200;

	public static function url(): string {
		$url   = trim( self::configured() );
		$parts = (array) wp_parse_url( $url );

		return in_array( $parts['scheme'] ?? '', self::SCHEMES, true ) && ! empty( $parts['host'] ) ? $url : '';
	}

	public static function isSet(): bool {
		return '' !== self::url();
	}

	/**
	 * Post a message, returning why it failed or nothing. A detached post is never known to have failed.
	 */
	public static function post( array $message, Delivery $delivery ): string {
		try {
			$answer = wp_remote_post( self::url(), [
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'blocking'    => Delivery::Waits === $delivery,
				'headers'     => [ 'Content-Type' => 'application/json' ],
				'body'        => wp_json_encode( $message ),
			] );
		} catch ( Throwable $error ) {
			return Scrubber::clean( $error->getMessage() );
		}

		if ( is_wp_error( $answer ) ) {
			return Scrubber::clean( $answer->get_error_message() );
		}

		if ( Delivery::Detached === $delivery || self::OK === wp_remote_retrieve_response_code( $answer ) ) {
			return '';
		}

		return 'the webhook answered ' . wp_remote_retrieve_response_code( $answer );
	}

	private static function configured(): string {
		if ( defined( self::KEY ) ) {
			return (string) constant( self::KEY );
		}

		return (string) ( $_ENV[ self::KEY ] ?? ( getenv( self::KEY ) ?: EnvFile::value( self::KEY, dirname( ABSPATH ) . '/.env' ) ) );
	}
}
