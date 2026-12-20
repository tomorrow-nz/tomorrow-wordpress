<?php

namespace Tomorrow\WordPress\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tomorrow\WordPress\Monitor\Fatal;
use Tomorrow\WordPress\Tests\MonitorTestCase;

class MonitorFatalTest extends MonitorTestCase {

	private const UNCAUGHT = "Uncaught RuntimeException: Order 1042 failed for sam@example.nz in " . ABSPATH . "wp-content/plugins/shop/src/Orders.php:88\nStack trace:\n#0 " . ABSPATH . "index.php(17): charge('4111111111111111')\n#1 {main}\n  thrown";

	#[DataProvider( 'types' )]
	public function test_only_errors_that_end_the_request_are_fatal( int $type, bool $fatal ): void {
		$this->assertSame( $fatal, null !== Fatal::from( [ 'type' => $type ] + self::ERROR ) );
	}

	public static function types(): array {
		return [
			[ E_ERROR, true ],
			[ E_PARSE, true ],
			[ E_CORE_ERROR, true ],
			[ E_COMPILE_ERROR, true ],
			[ E_USER_ERROR, true ],
			[ E_RECOVERABLE_ERROR, true ],
			[ E_WARNING, false ],
			[ E_NOTICE, false ],
			[ E_DEPRECATED, false ],
			[ E_USER_WARNING, false ],
			[ E_COMPILE_WARNING, false ],
		];
	}

	public function test_a_request_without_an_error_has_no_fatal(): void {
		$this->assertNull( Fatal::from( null ) );
	}

	public function test_the_file_is_given_from_the_wordpress_root(): void {
		$fatal = Fatal::from( self::ERROR );

		$this->assertSame( 'wp-content/themes/shop-theme/functions.php:42', $fatal->place() );
		$this->assertSame( 'E_ERROR', $fatal->type() );
	}

	public function test_an_uncaught_exception_loses_its_stack_trace_and_anything_personal(): void {
		$summary = Fatal::from( [ 'message' => self::UNCAUGHT ] + self::ERROR )->summary();

		$this->assertSame( 'Uncaught RuntimeException: Order 1042 failed for [email] in wp-content/plugins/shop/src/Orders.php:88', $summary );
	}

	public function test_a_long_message_is_cut_short(): void {
		$summary = Fatal::from( [ 'message' => str_repeat( 'word ', 400 ) ] + self::ERROR )->summary();

		$this->assertSame( Fatal::LENGTH + 1, mb_strlen( $summary ) );
		$this->assertStringEndsWith( '…', $summary );
	}

	public function test_the_same_error_with_other_numbers_ids_and_values_has_the_same_fingerprint(): void {
		$first  = Fatal::from( [ 'message' => 'Order 1042 (ref 0x7f3a) could not load "blue-shirt" after 30 seconds' ] + self::ERROR );
		$second = Fatal::from( [ 'message' => 'Order 977 (ref 0x11bc) could not load "red-hat" after 31 seconds' ] + self::ERROR );

		$this->assertSame( $first->fingerprint(), $second->fingerprint() );
	}

	#[DataProvider( 'differences' )]
	public function test_another_type_file_line_or_message_is_another_error( array $changed ): void {
		$this->assertNotSame( Fatal::from( self::ERROR )->fingerprint(), Fatal::from( $changed + self::ERROR )->fingerprint() );
	}

	public static function differences(): array {
		return [
			[ [ 'type' => E_PARSE ] ],
			[ [ 'file' => ABSPATH . 'wp-content/themes/shop-theme/header.php' ] ],
			[ [ 'line' => 43 ] ],
			[ [ 'message' => 'Call to undefined function render_footer()' ] ],
		];
	}

	#[RunInSeparateProcess]
	#[DataProvider( 'owners' )]
	public function test_it_names_the_plugin_or_theme_the_file_belongs_to( string $file, string $owner ): void {
		$this->define_folders();

		$this->assertSame( $owner, Fatal::from( [ 'file' => ABSPATH . $file ] + self::ERROR )->owner() );
	}

	public static function owners(): array {
		return [
			[ 'wp-content/plugins/shop/src/Orders.php', 'shop (plugin)' ],
			[ 'wp-content/plugins/hello.php', 'hello (plugin)' ],
			[ 'wp-content/mu-plugins/loader.php', 'loader (must-use plugin)' ],
			[ 'wp-content/themes/shop-theme/functions.php', 'shop-theme (theme)' ],
			[ 'wp-includes/class-wp-query.php', 'WordPress' ],
			[ 'wp-admin/includes/post.php', 'WordPress' ],
			[ 'wp-config.php', 'Unknown' ],
		];
	}
}
