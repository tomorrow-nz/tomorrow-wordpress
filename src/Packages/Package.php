<?php

namespace Tomorrow\WordPress\Packages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class Package {

	public function __construct(
		public string $name,
		public string $version,
		public string $source,
		public ?string $latest = null,
	) {}

	public function status(): string {
		return match ( true ) {
			! $this->latest || ! Packagist::isStable( $this->version )                        => 'Could not check',
			version_compare( self::number( $this->latest ), self::number( $this->version ), '>' ) => 'Outdated',
			default                                                                              => 'Up to date',
		};
	}

	private static function number( string $version ): string {
		return ltrim( $version, 'v' );
	}
}
