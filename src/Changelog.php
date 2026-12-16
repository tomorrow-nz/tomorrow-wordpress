<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's CHANGELOG.md as a list of releases, for the Updates tab.
 */
final class Changelog {

	private const RELEASE = '/^## (\d+\.\d+\.\d+) \((\d{4}-\d{2}-\d{2})\)$/';

	private const CHANGE = '/^- (?:(Added|Changed|Fixed|Removed): )?(.+)$/';

	/**
	 * @return array<array{version: string, date: string, changes: array<array{kind: string, text: string}>}>
	 */
	public static function releases(): array {
		return self::parse( (string) file_get_contents( Plugin::path( 'CHANGELOG.md' ) ) );
	}

	public static function parse( string $markdown ): array {
		$releases = [];

		foreach ( array_map( trim( ... ), explode( "\n", $markdown ) ) as $line ) {
			if ( preg_match( self::RELEASE, $line, $release ) ) {
				$releases[] = [ 'version' => $release[1], 'date' => $release[2], 'changes' => [] ];

				continue;
			}

			if ( $releases && preg_match( self::CHANGE, $line, $change ) ) {
				$releases[ array_key_last( $releases ) ]['changes'][] = [ 'kind' => $change[1], 'text' => $change[2] ];
			}
		}

		return $releases;
	}
}
