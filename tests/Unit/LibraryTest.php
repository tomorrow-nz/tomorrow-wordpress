<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionClass;
use Timber\Timber;
use Tomorrow\Forms\Autoloader as FormsAutoloader;
use Tomorrow\Retailer;
use Tomorrow\Search;
use Tomorrow\WordPress\Library;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
class LibraryTest extends TestCase {

	public function test_a_theme_that_asks_for_its_own_timber_is_left_alone(): void {
		foreach ( [ 'timber/timber', 'tomorrow/wordpress-bootstrap' ] as $package ) {
			$this->load( $this->theme( [ $package => '*' ] ) );

			$this->assertFalse( Library::isLoaded() );
			$this->assertFalse( class_exists( Timber::class ) );
			$this->assertSame( [ 'activate_plugins' ], $this->deactivating( Plugin::BASENAME ) );
		}
	}

	public function test_a_vendor_folder_left_behind_by_a_deploy_is_ignored(): void {
		$this->load( $this->theme( [ 'stripe/stripe-php' => '*' ] ) );

		$this->assertTrue( Library::isLoaded() );
	}

	public function test_a_theme_without_timber_gets_the_plugins_and_its_own_classes_win(): void {
		$this->load( dirname( __DIR__ ) . '/fixtures/theme' );

		$this->assertTrue( Library::isLoaded() );
		$this->assertTrue( class_exists( Timber::class ) );
		$this->assertSame( 'theme', Search::FROM );
		$this->assertStringEndsWith( 'lib/bootstrap/Retailer.php', new ReflectionClass( Retailer::class )->getFileName() );
	}

	public function test_the_forms_own_plugin_keeps_loading_its_classes_ahead_of_the_copy_carried_here(): void {
		require Plugin::path( 'lib/vendor/tomorrow/forms/src/Autoloader.php' );

		FormsAutoloader::register();

		$this->load( dirname( __DIR__ ) . '/fixtures/theme' );

		$this->assertSame( [ FormsAutoloader::class, 'load' ], spl_autoload_functions()[0] );
	}

	public function test_without_the_forms_own_plugin_nothing_is_put_ahead_of_the_packages(): void {
		$this->load( dirname( __DIR__ ) . '/fixtures/theme' );

		$this->assertNotContains( [ FormsAutoloader::class, 'load' ], spl_autoload_functions() );
	}

	public function test_the_plugin_cannot_be_deactivated_once_the_theme_uses_it(): void {
		$this->load( dirname( __DIR__ ) . '/fixtures/theme' );
		$this->assertSame( [ 'activate_plugins' ], $this->deactivating( Plugin::BASENAME ) );

		class_exists( Timber::class );

		$this->assertSame( [ 'do_not_allow' ], $this->deactivating( Plugin::BASENAME ) );
		$this->assertSame( [ 'activate_plugins' ], $this->deactivating( 'other/other.php' ) );
	}

	private function theme( array $require ): string {
		$theme = sys_get_temp_dir() . '/' . uniqid( 'theme' );

		mkdir( "{$theme}/vendor/timber/timber", recursive: true );
		file_put_contents( "{$theme}/composer.json", json_encode( [ 'require' => $require ] ) );

		return $theme;
	}

	private function load( string $theme ): void {
		Functions\when( 'get_template_directory' )->justReturn( $theme );

		new Library()->load();
	}

	private function deactivating( string $plugin ): array {
		return new Library()->keepActive( [ 'activate_plugins' ], 'deactivate_plugin', 1, [ $plugin ] );
	}
}
