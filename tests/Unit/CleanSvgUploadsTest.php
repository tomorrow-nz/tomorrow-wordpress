<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Tomorrow\WordPress\Features\CleanSvgUploads;
use Tomorrow\WordPress\Tests\TestCase;

class CleanSvgUploadsTest extends TestCase {

	private const UNSAFE = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)"><circle r="4"/></a></svg>';

	private CleanSvgUploads $feature;

	private array $files = [];

	protected function setUp(): void {
		parent::setUp();

		$this->feature = new CleanSvgUploads();
	}

	protected function tearDown(): void {
		array_map( unlink( ... ), $this->files );

		parent::tearDown();
	}

	public function test_scripts_are_stripped_and_the_drawing_is_kept(): void {
		$file = $this->feature->clean( $this->upload( 'logo.svg', self::UNSAFE ) );

		$saved = file_get_contents( $file['tmp_name'] );

		$this->assertArrayNotHasKey( 'error', $file );
		$this->assertStringContainsString( '<circle', $saved );
		$this->assertStringNotContainsString( 'alert', $saved );
	}

	public function test_an_svg_is_recognised_by_its_name_or_its_type(): void {
		foreach ( [ [ 'LOGO.SVG', 'application/octet-stream' ], [ 'logo', 'image/svg+xml' ] ] as [ $name, $type ] ) {
			$file = $this->feature->clean( $this->upload( $name, self::UNSAFE, $type ) );

			$this->assertStringNotContainsString( 'alert', file_get_contents( $file['tmp_name'] ) );
		}
	}

	public function test_a_file_that_is_not_an_svg_drawing_is_refused(): void {
		foreach ( [ '', 'not a drawing', '<html><body>hello</body></html>' ] as $contents ) {
			$file = $this->feature->clean( $this->upload( 'logo.svg', $contents ) );

			$this->assertNotEmpty( $file['error'] );
		}
	}

	public function test_other_files_are_left_alone(): void {
		$file = $this->feature->clean( $this->upload( 'notes.txt', self::UNSAFE, 'text/plain' ) );

		$this->assertArrayNotHasKey( 'error', $file );
		$this->assertSame( self::UNSAFE, file_get_contents( $file['tmp_name'] ) );
	}

	private function upload( string $name, string $contents, string $type = 'image/svg+xml' ): array {
		$path = tempnam( sys_get_temp_dir(), 'svg' );

		file_put_contents( $path, $contents );

		$this->files[] = $path;

		return [ 'name' => $name, 'type' => $type, 'tmp_name' => $path ];
	}
}
