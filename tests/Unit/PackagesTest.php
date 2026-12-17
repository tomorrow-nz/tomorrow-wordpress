<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Composer\Autoload\ClassLoader;
use Tomorrow\WordPress\Packages\Packages;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Tests\TestCase;

class PackagesTest extends TestCase {

	private string $theme;

	protected function setUp(): void {
		parent::setUp();

		$this->theme = sys_get_temp_dir() . '/' . uniqid( 'theme' );

		mkdir( "{$this->theme}/vendor/composer", recursive: true );
		file_put_contents( "{$this->theme}/vendor/composer/installed.json", json_encode( [ 'packages' => [ [ 'name' => 'stripe/stripe-php', 'version' => '16.0.0' ] ] ] ) );

		Functions\when( 'get_template_directory' )->justReturn( $this->theme );
	}

	public function test_a_vendor_folder_the_theme_never_loads_is_not_listed(): void {
		$this->assertSame( [], Packages::installed() );
	}

	public function test_the_forms_are_no_package_of_the_plugin(): void {
		$carried = json_decode( (string) file_get_contents( Plugin::path( 'lib/vendor/composer/installed.json' ) ), true )['packages'];

		$this->assertNotContains( 'tomorrow/forms', array_column( $carried, 'name' ) );
		$this->assertFileExists( Plugin::path( 'forms/src/Forms.php' ) );
	}

	public function test_the_packages_a_theme_loads_are_listed_as_the_themes(): void {
		$loader = new ClassLoader( "{$this->theme}/vendor" );

		$loader->register();

		$packages = Packages::installed();

		$loader->unregister();

		$this->assertSame( [ 'stripe/stripe-php' ], array_column( $packages, 'name' ) );
		$this->assertSame( 'Theme', $packages[0]->source );
	}
}
