<?php

namespace Tomorrow\WordPress\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tomorrow\WordPress\Packages\Package;
use Tomorrow\WordPress\Tests\TestCase;

class PackageTest extends TestCase {

	#[DataProvider( 'versions' )]
	public function test_a_package_knows_if_it_is_outdated( string $installed, ?string $latest, string $status ): void {
		$this->assertSame( $status, new Package( 'timber/timber', $installed, 'Theme', $latest )->status() );
	}

	public static function versions(): array {
		return [
			[ 'v2.3.3', 'v2.6.0', 'Outdated' ],
			[ 'v2.9.0', '2.10.0', 'Outdated' ],
			[ 'v2.6.0', '2.6.0', 'Up to date' ],
			[ '1.2', '1.1', 'Up to date' ],
			[ 'dev-master', 'v1.5.0', 'Could not check' ],
			[ 'v1.5.0', null, 'Could not check' ],
		];
	}
}
