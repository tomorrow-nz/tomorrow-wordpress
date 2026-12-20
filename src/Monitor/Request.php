<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The request that failed, as far as it can be told without saying anything about who made it.
 */
final class Request {

	private const NONE = 'No request';

	private const LENGTH = 200;

	private const NAMES = 10;

	private const METHODS = [ 'GET', 'POST', 'HEAD', 'PUT', 'PATCH', 'DELETE', 'OPTIONS' ];

	private const OTHER = 'OTHER';

	/**
	 * The method and path, with each parameter's name and none of their values.
	 */
	public static function line(): string {
		$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) );

		if ( '' === $method ) {
			return self::NONE;
		}

		$method = in_array( $method, self::METHODS, true ) ? $method : self::OTHER;

		[ $path, $query ] = explode( '?', (string) ( $_SERVER['REQUEST_URI'] ?? '' ), 2 ) + [ '', '' ];

		$names = implode( '&', array_slice( array_filter( array_map( self::name( ... ), explode( '&', $query ) ) ), 0, self::NAMES ) );

		return mb_substr( rtrim( $method . ' ' . Scrubber::clean( $path ) . "?{$names}", '?' ), 0, self::LENGTH );
	}

	private static function name( string $parameter ): string {
		$name = (string) preg_replace( '/[^\w\[\].-]/', '', Scrubber::clean( rawurldecode( explode( '=', $parameter, 2 )[0] ) ) );

		return '' === $name || ! str_contains( $parameter, '=' ) ? $name : "{$name}=…";
	}
}
