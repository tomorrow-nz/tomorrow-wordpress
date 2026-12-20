<?php

namespace Tomorrow\WordPress\Monitor;

use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Site;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Slack messages a site posts to the monitoring channel, as Block Kit.
 */
final class Message {

	const TIME = 'j M Y, g:i a T';

	private const HOUR = 'g:i a';

	private const HEADER_LENGTH = 150;

	private const ESCAPES = [
		'&' => '&amp;',
		'<' => '&lt;',
		'>' => '&gt;',
	];

	public static function fatal( Fatal $fatal ): array {
		$fields = [
			'Type'       => $fatal->type(),
			'Where'      => self::code( $fatal->place() ),
			'Belongs to' => self::escape( $fatal->owner() ),
			'Request'    => self::code( Request::line() ),
			'From'       => Context::current()->value,
			'When'       => wp_date( self::TIME ),
		];

		return [
			'text'   => self::escape( sprintf( 'Fatal error on %s: %s', self::site(), $fatal->summary() ) ),
			'blocks' => [
				self::header( 'Fatal error' ),
				self::section( sprintf( "*%s*\n```%s```", self::link(), self::plain( $fatal->summary() ) ) ),
				self::fields( $fields ),
				self::footer(),
			],
		];
	}

	public static function muted( int $until ): array {
		$text = sprintf( 'More than %d different fatal errors in an hour. Further errors from %s are muted until %s.', Throttle::CAP, self::link(), wp_date( self::HOUR, $until ) );

		return [
			'text'   => self::escape( sprintf( 'Errors muted on %s', self::site() ) ),
			'blocks' => [ self::header( 'Errors muted' ), self::section( $text ), self::footer() ],
		];
	}

	public static function test(): array {
		$text = sprintf( 'A test from %s, sent with `wp tomorrow monitor test`. Nothing is wrong. Fatal errors on the live site are posted here.', self::link() );

		return [
			'text'   => self::escape( sprintf( 'Test message from %s', self::site() ) ),
			'blocks' => [ self::header( 'Test message' ), self::section( $text ), self::footer() ],
		];
	}

	private static function header( string $title ): array {
		return [
			'type' => 'header',
			'text' => [
				'type' => 'plain_text',
				'text' => mb_substr( "{$title} · " . self::site(), 0, self::HEADER_LENGTH ),
			],
		];
	}

	private static function section( string $text ): array {
		return [
			'type' => 'section',
			'text' => self::markdown( $text ),
		];
	}

	/**
	 * @param array<string, string> $fields
	 */
	private static function fields( array $fields ): array {
		return [
			'type'   => 'section',
			'fields' => array_map( fn ( string $label, string $value ): array => self::markdown( "*{$label}*\n{$value}" ), array_keys( $fields ), $fields ),
		];
	}

	private static function footer(): array {
		return [
			'type'     => 'context',
			'elements' => [ self::markdown( sprintf( 'PHP %s · WordPress %s · Plugin %s', PHP_VERSION, wp_get_wp_version(), Plugin::version() ) ) ],
		];
	}

	private static function markdown( string $text ): array {
		return [
			'type' => 'mrkdwn',
			'text' => $text,
		];
	}

	private static function site(): string {
		return wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) ?: Site::domain();
	}

	private static function link(): string {
		return sprintf( '<%s|%s>', str_replace( [ '<', '>', '|' ], '', Site::home() ), self::escape( Site::domain() ) );
	}

	private static function code( string $text ): string {
		return '`' . self::plain( $text ) . '`';
	}

	/**
	 * Text for inside a code span or block, which a backtick would close.
	 */
	private static function plain( string $text ): string {
		return str_replace( '`', "'", self::escape( $text ) );
	}

	private static function escape( string $text ): string {
		return strtr( $text, self::ESCAPES );
	}
}
