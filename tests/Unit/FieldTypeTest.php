<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Tests\TestCase;

class FieldTypeTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_salt' )->justReturn( 'this-sites-keys' );
		Functions\when( 'sanitize_text_field' )->alias( fn ( string $text ): string => trim( strip_tags( $text ) ) );
		Functions\when( 'sanitize_key' )->alias( fn ( string $key ): string => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) );
	}

	public function test_text_is_cleaned(): void {
		$this->assertSame( 'Example Company', FieldType::Text->clean( ' <b>Example Company</b> ', '' ) );
	}

	public function test_an_address_on_the_site_is_saved_without_slashes_spaces_or_capitals(): void {
		Functions\when( 'sanitize_title_with_dashes' )->alias( fn ( string $title ): string => strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', $title ), '-' ) ) );

		$this->assertSame( 'team-door', FieldType::Slug->clean( '/Team Door/', '' ) );
		$this->assertSame( '', FieldType::Slug->clean( '', 'login' ) );
	}

	public function test_an_address_on_the_site_cannot_be_one_of_wordpresss_own(): void {
		Functions\when( 'sanitize_title_with_dashes' )->alias( fn ( string $title ): string => strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', $title ), '-' ) ) );

		$this->assertSame( '', FieldType::Slug->clean( '/wp-admin/', 'login' ) );
		$this->assertSame( '', FieldType::Slug->clean( 'WP-JSON', 'login' ) );
	}

	public function test_a_secret_is_sealed_before_it_is_saved(): void {
		$saved = FieldType::Secret->clean( ' api-123 ', '' );

		$this->assertNotSame( 'api-123', $saved );
		$this->assertSame( 'api-123', Secret::open( $saved ) );
	}

	public function test_the_dots_shown_for_a_saved_secret_keep_it(): void {
		$saved = Secret::seal( 'api-123' );

		$this->assertSame( $saved, FieldType::Secret->clean( Secret::MASK, $saved ) );
		$this->assertSame( $saved, FieldType::Secret->clean( Secret::MASK . 'api-456', $saved ) );
	}

	public function test_a_secret_that_was_emptied_is_removed(): void {
		$saved = Secret::seal( 'api-123' );

		$this->assertSame( '', FieldType::Secret->clean( '', $saved ) );
		$this->assertSame( '', FieldType::Secret->clean( null, $saved ) );
	}

	public function test_a_secret_that_is_already_sealed_is_not_sealed_twice(): void {
		$saved = Secret::seal( 'api-123' );

		$this->assertSame( $saved, FieldType::Secret->clean( $saved, '' ) );
	}

	public function test_a_tick_box_is_saved_as_ticked_or_empty(): void {
		$this->assertSame( '1', FieldType::Toggle->clean( 'on', '' ) );
		$this->assertSame( '1', FieldType::Toggle->clean( '1', '' ) );
		$this->assertSame( '', FieldType::Toggle->clean( null, '1' ) );
		$this->assertSame( '', FieldType::Toggle->clean( '', '1' ) );
	}

	public function test_post_types_are_saved_as_a_list_of_names(): void {
		$this->assertSame( [ 'page', 'case_study' ], FieldType::PostTypes->clean( [ 'page', 'Case_Study!', '' ], [] ) );
		$this->assertSame( [], FieldType::PostTypes->clean( null, [ 'page' ] ) );
	}
}
