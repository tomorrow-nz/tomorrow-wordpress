<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Closure;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionFunction;
use stdClass;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\Retention\Retention;
use Tomorrow\Forms\Submission;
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

	private const OTHER_ACF = [
		'test_forms_start_once_a_theme_that_carries_acf_has_loaded_it' => null,
		'test_the_forms_stay_off_on_an_acf_pro_too_old_for_them'       => '6.7.2',
	];

	protected function setUp(): void {
		parent::setUp();

		$acf = array_key_exists( $this->name(), self::OTHER_ACF ) ? self::OTHER_ACF[ $this->name() ] : '6.8.13';

		if ( null !== $acf ) {
			$this->acfPro( $acf );
		}

		Functions\stubs( self::CALLED_ON_START );
	}

	public function test_the_forms_stay_off_until_someone_switches_them_on(): void {
		new FormsLibrary()->defineSaved();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_a_theme_finds_the_functions_of_forms_that_are_switched_on_before_it_loads(): void {
		$library = new FormsLibrary();
		Hook::register( $library );

		Features::save( Features::find( self::KEY ), true );
		$library->defineSaved();

		$this->assertNotFalse( has_filter( 'plugins_loaded', [ $library, 'defineSaved' ] ) );
		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
		$this->assertFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
	}

	public function test_forms_that_are_switched_on_start_once_the_theme_has_had_its_say(): void {
		$library = $this->started();

		$this->assertNotFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
		$this->assertStringEndsWith( 'lib/vendor/tomorrow/forms/', Forms::path() );
		$this->assertTrue( class_exists( Submission::class ) );
	}

	public function test_a_theme_that_switches_the_forms_off_in_code_gets_its_own_classes_first(): void {
		$library = new FormsLibrary();

		Features::save( Features::find( self::KEY ), true );
		$library->defineSaved();
		$this->assertSame( 'Tomorrow\\Forms\\', $this->prefix( spl_autoload_functions()[0] ) );

		Features::disable( self::KEY );
		$library->standDown();

		$loaders = spl_autoload_functions();

		$this->assertNotSame( 'Tomorrow\\Forms\\', $this->prefix( $loaders[0] ) );
		$this->assertSame( 'Tomorrow\\Forms\\', $this->prefix( end( $loaders ) ) );
		$this->assertFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
	}

	public function test_the_functions_a_theme_was_given_still_find_their_classes_once_it_switches_the_forms_off(): void {
		$library = new FormsLibrary();

		Features::save( Features::find( self::KEY ), true );
		$library->defineSaved();
		Features::disable( self::KEY );
		$library->standDown();

		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
		$this->assertTrue( class_exists( Submission::class ) );
	}

	public function test_the_forms_stay_off_on_an_acf_pro_too_old_for_them(): void {
		$this->started();

		$this->assertFalse( FormsLibrary::isStarted() );
		$this->assertFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
	}

	public function test_the_forms_wait_while_advanced_forms_is_still_running(): void {
		class_alias( stdClass::class, 'AF' );

		$this->started();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_the_forms_wait_while_their_own_plugin_is_still_running(): void {
		class_alias( stdClass::class, 'Tomorrow\Forms\Autoloader' );

		$this->started();

		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_a_theme_that_switches_the_forms_on_gets_them_once_it_has_loaded(): void {
		new FormsLibrary()->defineSaved();
		$this->assertFalse( function_exists( self::THEME_FUNCTION ) );

		Features::enable( self::KEY );
		new RunForms()->start();

		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
	}

	public function test_forms_start_once_a_theme_that_carries_acf_has_loaded_it(): void {
		Features::enable( self::KEY );

		FormsLibrary::start();
		$this->assertFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );

		$this->acfPro( '6.8.0' );
		FormsLibrary::start();

		$this->assertNotFalse( has_action( 'acf/init', [ Forms::class, 'registerForms' ] ) );
		$this->assertTrue( FormsLibrary::isStarted() );
	}

	public function test_deactivating_the_plugin_stops_the_daily_clean_up_of_old_entries(): void {
		$this->started();

		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( Retention::CRON_HOOK );

		FormsLibrary::stop();
	}

	public function test_deactivating_the_plugin_leaves_a_clean_up_it_does_not_run_alone(): void {
		Functions\expect( 'wp_clear_scheduled_hook' )->never();

		FormsLibrary::stop();
	}

	public function test_switching_the_forms_off_stops_the_daily_clean_up_of_old_entries(): void {
		$library = $this->started();

		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( Retention::CRON_HOOK );

		$library->switchedOff( Features::find( self::KEY )->option(), '1', '0' );
	}

	public function test_other_settings_and_switching_the_forms_on_leave_the_clean_up_alone(): void {
		$library = $this->started();

		Functions\expect( 'wp_clear_scheduled_hook' )->never();

		$library->switchedOff( 'blogname', 'Old', '' );
		$library->switchedOff( Features::find( self::KEY )->option(), '0', '1' );
	}

	private function acfPro( string $version ): void {
		class_alias( stdClass::class, 'ACF' );
		define( 'ACF_PRO', true );
		define( 'ACF_VERSION', $version );
	}

	private function prefix( mixed $loader ): string {
		return $loader instanceof Closure ? (string) ( new ReflectionFunction( $loader )->getStaticVariables()['prefix'] ?? '' ) : '';
	}

	private function started(): FormsLibrary {
		$library = new FormsLibrary();

		Features::save( Features::find( self::KEY ), true );
		$library->defineSaved();
		new RunForms()->start();

		return $library;
	}
}
