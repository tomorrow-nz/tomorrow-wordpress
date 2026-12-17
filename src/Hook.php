<?php

namespace Tomorrow\WordPress;

use Attribute;
use ReflectionMethod;
use ReflectionObject;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Attaches a public method to a WordPress action or filter, passing as many arguments as the method takes.
 */
#[Attribute( Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE )]
final readonly class Hook {

	const FIRST = PHP_INT_MIN;

	const LAST = PHP_INT_MAX;

	public function __construct(
		public string $name,
		public int $priority = 10,
	) {}

	public static function register( object $instance ): void {
		foreach ( new ReflectionObject( $instance )->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
			foreach ( $method->getAttributes( self::class ) as $attribute ) {
				$hook = $attribute->newInstance();

				add_filter( $hook->name, [ $instance, $method->getName() ], $hook->priority, $method->getNumberOfParameters() );
			}
		}
	}
}
