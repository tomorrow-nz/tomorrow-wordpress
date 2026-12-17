<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use stdClass;
use Tomorrow\Forms\Forms;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\RunForms;
use Tomorrow\WordPress\FormsLibrary;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
class FormsLibraryTest extends TestCase {

	private const KEY = 'forms';

	private const THEME_FUNCTION = 'advanced_form';

	private const CALLED_ON_START = [ 'add_shortcode' ];

	protected function setUp(): void {
		parent::setUp();

		class_alias( stdClass::class, 'ACF' );

		Functions\stubs( self::CALLED_ON_START );
	}

	public function test_the_forms_stay_off_until_someone_switches_them_on(): void {
		new FormsLibrary()->startSaved();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_forms_that_are_switched_on_start_before_the_theme_loads(): void {
		$library = new FormsLibrary();
		Hook::register( $library );

		Features::save( Features::find( self::KEY ), true );
		$library->startSaved();

		$this->assertNotFalse( has_filter( 'plugins_loaded', [ $library, 'startSaved' ] ) );
		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
		$this->assertNotFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
		$this->assertStringEndsWith( 'lib/vendor/tomorrow/forms/', Forms::path() );
	}

	public function test_the_forms_wait_while_advanced_forms_is_still_running(): void {
		class_alias( stdClass::class, 'AF' );

		Features::save( Features::find( self::KEY ), true );
		new FormsLibrary()->startSaved();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_the_forms_wait_while_their_own_plugin_is_still_running(): void {
		class_alias( stdClass::class, 'Tomorrow\Forms\Autoloader' );

		Features::save( Features::find( self::KEY ), true );
		new FormsLibrary()->startSaved();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_a_theme_that_switches_the_forms_on_gets_them_once_it_has_loaded(): void {
		new FormsLibrary()->startSaved();
		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );

		Features::enable( self::KEY );
		new RunForms()->start();

		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
	}
}
