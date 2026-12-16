<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\ClassicEditor;
use Tomorrow\WordPress\Features\HideAcf;
use Tomorrow\WordPress\Tests\TestCase;

class EditorAndAcfTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'wp_get_environment_type' )->justReturn( 'production' );
	}

	public function test_the_block_editor_is_switched_off(): void {
		$this->assertFalse( new ClassicEditor()->useClassic( true ) );
	}

	public function test_a_site_that_set_classic_editor_to_blocks_keeps_them(): void {
		$this->options['classic-editor-replace'] = 'block';

		$this->assertTrue( new ClassicEditor()->useClassic( true ) );
	}

	public function test_acf_field_editing_is_hidden_on_staging_and_live(): void {
		foreach ( [ 'https://site.tmrw.nz', 'https://example.nz' ] as $home ) {
			Functions\when( 'home_url' )->justReturn( $home );

			$this->assertFalse( new HideAcf()->hide( true ) );
		}
	}

	public function test_acf_field_editing_stays_on_a_developers_machine(): void {
		Functions\when( 'home_url' )->justReturn( 'https://site.test' );

		$this->assertTrue( new HideAcf()->hide( true ) );
	}
}
