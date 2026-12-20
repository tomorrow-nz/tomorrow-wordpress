<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Tests\TestCase;

class PageTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'admin_url' )->alias( fn ( string $path ): string => "https://example.nz/wp-admin/{$path}" );
	}

	public function test_a_screen_of_our_own_is_a_page_under_settings(): void {
		$this->assertTrue( Page::Email->isOurs() );
		$this->assertSame( 'tomorrow-email', Page::Email->slug() );
		$this->assertSame( 'https://example.nz/wp-admin/options-general.php?page=tomorrow-email', Page::Email->url() );
		$this->assertSame( 'settings_page_tomorrow-email', Page::Email->screen() );
		$this->assertSame( 'Settings › Email', Page::Email->label() );
	}

	public function test_each_of_our_pages_saves_only_its_own_settings(): void {
		$this->assertSame( 'tomorrow-security', Page::Security->group() );
		$this->assertSame( 'tomorrow-email', Page::Email->group() );
		$this->assertSame( 'general', Page::General->group() );
	}

	public function test_a_wordpress_screen_keeps_its_own_address_and_settings(): void {
		$this->assertFalse( Page::Media->isOurs() );
		$this->assertSame( 'https://example.nz/wp-admin/options-media.php', Page::Media->url() );
		$this->assertSame( 'options-media.php', Page::Media->screen() );
		$this->assertSame( 'media', Page::Media->group() );
		$this->assertSame( 'Settings › Media', Page::Media->label() );
	}

	public function test_every_feature_sits_on_a_screen(): void {
		$placed = array_map( fn ( $feature ): string => $feature->page->name, Features::all() );

		$this->assertSame(
			[ 'Security' => 10, 'General' => 6, 'Writing' => 5, 'Reading' => 2, 'Media' => 2, 'Email' => 2 ],
			array_count_values( $placed ),
		);
	}
}
