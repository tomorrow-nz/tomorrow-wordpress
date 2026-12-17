<?php

namespace Tomorrow\Forms\Acf;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers with ACF as it starts, also when the forms boot after it has: a theme can start ACF while it loads.
 */
final class Startup {

	const FIELD_TYPES = 'acf/include_field_types';

	const READY = 'acf/init';

	private const MOMENTS = [ self::FIELD_TYPES, self::READY ];

	private static array $missed = [];

	public static function on( string $moment, callable $callback, int $priority = 10 ): void {
		if ( ! did_action( $moment ) ) {
			add_action( $moment, $callback, $priority );

			return;
		}

		self::$missed[] = [ array_search( $moment, self::MOMENTS, true ), $priority, $callback ];
	}

	/**
	 * Run what missed its moment, in the order ACF would have, once every part of the forms has had its say.
	 */
	public static function catchUp(): void {
		$missed       = self::$missed;
		self::$missed = [];

		usort( $missed, fn ( array $one, array $other ): int => [ $one[0], $one[1] ] <=> [ $other[0], $other[1] ] );

		foreach ( $missed as [ , , $callback ] ) {
			$callback();
		}
	}
}
