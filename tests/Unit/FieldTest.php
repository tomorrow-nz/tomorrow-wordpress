<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Field;
use Tomorrow\WordPress\Site;
use Tomorrow\WordPress\Tests\TestCase;

class FieldTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'home_url' )->justReturn( 'https://www.EXAMPLE.nz' );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
	}

	public function test_a_placeholder_can_name_the_sites_own_domain(): void {
		$this->assertSame( 'wordpress@example.nz', new Field( 'from_address', 'From address', placeholder: 'wordpress@{domain}' )->hint() );
	}

	public function test_the_sites_address_ends_in_a_slash_ready_for_a_page_name(): void {
		Functions\when( 'trailingslashit' )->alias( fn ( string $url ): string => rtrim( $url, '/' ) . '/' );

		$this->assertSame( 'https://www.EXAMPLE.nz/', Site::home() );
	}

	public function test_a_field_has_no_placeholder_unless_it_is_given_one(): void {
		$this->assertSame( '', new Field( 'from_name', 'From name' )->hint() );
	}

	public function test_the_smtp2go_fields_show_what_is_used_when_they_are_left_empty(): void {
		$hints = array_map( fn ( Field $field ): string => $field->hint(), Features::find( 'smtp2go' )->fields );

		$this->assertSame( [ 'api-…', 'wordpress@example.nz', 'WordPress', '', '' ], $hints );
	}
}
