<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Tomorrow\WordPress\Changelog;
use Tomorrow\WordPress\Tests\TestCase;

class ChangelogTest extends TestCase {

	private const MARKDOWN = <<<'MD'
	# Changelog

	## 0.2.0 (2026-12-16)

	- Added: A list of the site's packages
	- Changed: Updates wait for pages that are still loading
	- A line without a kind

	## 0.1.0 (2026-12-15)

	- Fixed: `bin/release` refusing a tag
	MD;

	public function test_each_release_has_its_version_date_and_changes(): void {
		[ $latest, $first ] = Changelog::parse( self::MARKDOWN );

		$this->assertSame( '0.2.0', $latest['version'] );
		$this->assertSame( '2026-12-16', $latest['date'] );
		$this->assertSame( [ 'kind' => 'Added', 'text' => "A list of the site's packages" ], $latest['changes'][0] );
		$this->assertSame( 'Changed', $latest['changes'][1]['kind'] );
		$this->assertSame( '0.1.0', $first['version'] );
		$this->assertSame( 'Fixed', $first['changes'][0]['kind'] );
	}

	public function test_a_change_without_a_kind_is_kept_as_a_note(): void {
		[ $latest ] = Changelog::parse( self::MARKDOWN );

		$this->assertSame( [ 'kind' => '', 'text' => 'A line without a kind' ], $latest['changes'][2] );
	}

	public function test_the_plugins_own_changelog_starts_with_a_release(): void {
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', Changelog::releases()[0]['version'] );
	}
}
