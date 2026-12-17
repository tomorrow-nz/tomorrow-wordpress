<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Composer\Autoload\ClassLoader;
use ReflectionProperty;
use Tomorrow\WordPress\FormsLibrary;
use Tomorrow\WordPress\Packages\Packages;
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

	public function test_the_forms_carried_here_are_only_listed_on_a_site_that_runs_them(): void {
		$this->assertNotContains( 'tomorrow/forms', array_column( Packages::installed(), 'name' ) );

		$started = new ReflectionProperty( FormsLibrary::class, 'started' );
		$started->setValue( null, true );
		$packages = Packages::installed();
		$started->setValue( null, false );

		$this->assertSame( [ 'tomorrow/forms' ], array_column( $packages, 'name' ) );
		$this->assertSame( 'Plugin', $packages[0]->source );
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
