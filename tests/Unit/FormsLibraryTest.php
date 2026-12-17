<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionClass;
use stdClass;
use Tomorrow\Forms\Autoloader as ThemeAutoloader;
use Tomorrow\Forms\Emails;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\Retention\Retention;
use Tomorrow\Forms\Signup;
use Tomorrow\Forms\Submission;
use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\RunForms;
use Tomorrow\WordPress\FormsLibrary;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Plugin;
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
		$this->assertSame( Plugin::path( 'forms/' ), Forms::path() );
		$this->assertTrue( class_exists( Submission::class ) );
	}

	public function test_a_theme_gets_its_own_classes_under_the_forms_namespace_until_the_forms_start(): void {
		Features::save( Features::find( self::KEY ), true );
		new FormsLibrary()->defineSaved();
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ) );

		$this->assertSame( 'theme', Emails::FROM );
	}

	public function test_the_functions_a_theme_was_given_find_the_forms_classes_it_has_none_of(): void {
		Features::save( Features::find( self::KEY ), true );
		new FormsLibrary()->defineSaved();
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ) );

		$this->assertTrue( function_exists( self::THEME_FUNCTION ) );
		$this->assertTrue( class_exists( Submission::class ) );
	}

	public function test_forms_that_start_put_their_own_classes_first(): void {
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );

		$this->started();

		$this->assertSame( Plugin::path( 'forms/src/Emails.php' ), new ReflectionClass( Emails::class )->getFileName() );
	}

	public function test_the_forms_stand_down_when_the_theme_has_loaded_a_class_under_their_name(): void {
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );
		class_exists( Emails::class );

		$this->started();

		$this->assertFalse( FormsLibrary::isStarted() );
		$this->assertSame( Emails::class, FormsLibrary::clash() );
	}

	public function test_the_old_forms_plugin_is_no_clash_as_the_switch_deactivates_it(): void {
		$this->oldPlugin();

		$this->assertSame( '', FormsLibrary::clash() );
	}

	public function test_a_themes_own_autoloader_class_does_not_pass_its_folder_off_as_the_old_plugin(): void {
		define( 'WP_PLUGIN_DIR', dirname( __DIR__ ) . '/fixtures/plugins' );
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );
		class_exists( ThemeAutoloader::class );
		class_exists( Emails::class );

		$this->assertSame( Emails::class, FormsLibrary::clash() );
	}

	public function test_a_themes_own_autoloader_class_does_not_keep_the_forms_from_starting(): void {
		define( 'WP_PLUGIN_DIR', dirname( __DIR__ ) . '/fixtures/plugins' );
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );
		class_exists( ThemeAutoloader::class );

		$this->started();

		$this->assertTrue( FormsLibrary::isStarted() );
	}

	public function test_a_class_built_in_passing_on_one_of_the_themes_own_is_no_clash(): void {
		spl_autoload_register( Autoloader::loader( 'Tomorrow\\', dirname( __DIR__ ) . '/fixtures/theme/inc' ), true, true );
		new class() extends Signup {};

		$this->assertSame( '', FormsLibrary::clash() );
	}

	public function test_another_class_given_a_name_of_the_forms_clashes(): void {
		class_alias( stdClass::class, Emails::class );

		$this->assertSame( Emails::class, FormsLibrary::clash() );
	}

	public function test_nothing_clashes_while_the_theme_has_loaded_no_class_of_the_forms(): void {
		$this->started();

		$this->assertTrue( FormsLibrary::isStarted() );
		$this->assertSame( '', FormsLibrary::clash() );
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
		$this->oldPlugin();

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

	private function oldPlugin(): void {
		define( 'WP_PLUGIN_DIR', dirname( __DIR__ ) . '/fixtures/plugins' );

		require WP_PLUGIN_DIR . '/tomorrow-forms/src/Autoloader.php';
		require WP_PLUGIN_DIR . '/tomorrow-forms/src/Restrictions.php';
	}

	private function acfPro( string $version ): void {
		class_alias( stdClass::class, 'ACF' );
		define( 'ACF_PRO', true );
		define( 'ACF_VERSION', $version );
	}

	private function started(): FormsLibrary {
		$library = new FormsLibrary();

		Features::save( Features::find( self::KEY ), true );
		$library->defineSaved();
		new RunForms()->start();

		return $library;
	}
}
