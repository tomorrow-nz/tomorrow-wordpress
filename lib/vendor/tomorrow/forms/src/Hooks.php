<?php

namespace Tomorrow\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fires the af/ hooks in the generic, per-post and per-key variants themes already listen on.
 */
final class Hooks {

	public static function action( string $hook, Form $form, mixed ...$args ): void {
		foreach ( self::formNames( $hook, $form ) as $name ) {
			do_action( $name, ...$args );
		}
	}

	public static function filter( string $hook, Form $form, mixed $value, mixed ...$args ): mixed {
		foreach ( self::formNames( $hook, $form ) as $name ) {
			$value = apply_filters( $name, $value, ...$args );
		}

		return $value;
	}

	/**
	 * For the filters Advanced Forms also fired as /post=<id>, which it ran before the /key= one.
	 */
	public static function postFilter( string $hook, Form $form, mixed $value, mixed ...$args ): mixed {
		foreach ( [ $hook, "{$hook}/id={$form->postId}", "{$hook}/post={$form->postId}", "{$hook}/key={$form->key}" ] as $name ) {
			$value = apply_filters( $name, $value, ...$args );
		}

		return $value;
	}

	/**
	 * Whether a callback runs after the given priority of the hook; its per-form variants all fire after the plain one.
	 */
	public static function runsAfter( string $hook, Form $form, int $priority ): bool {
		global $wp_filter;

		[ $plain, $by_id, $by_key ] = self::formNames( $hook, $form );

		$later = array_filter( array_keys( $wp_filter[ $plain ]->callbacks ?? [] ), fn ( int $at ): bool => $at > $priority );

		return $later || has_action( $by_id ) || has_action( $by_key );
	}

	public static function fieldAction( string $hook, array $field, mixed ...$args ): void {
		foreach ( self::fieldNames( $hook, $field ) as $name ) {
			do_action( $name, ...$args );
		}
	}

	public static function fieldFilter( string $hook, array $field, mixed $value, mixed ...$args ): mixed {
		foreach ( self::fieldNames( $hook, $field ) as $name ) {
			$value = apply_filters( $name, $value, ...$args );
		}

		return $value;
	}

	private static function formNames( string $hook, Form $form ): array {
		return [ $hook, "{$hook}/id={$form->postId}", "{$hook}/key={$form->key}" ];
	}

	private static function fieldNames( string $hook, array $field ): array {
		return [ $hook, "{$hook}/name={$field['name']}", "{$hook}/key={$field['key']}" ];
	}
}
