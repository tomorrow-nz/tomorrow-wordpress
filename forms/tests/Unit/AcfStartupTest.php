<?php

namespace Tomorrow\Tests\Unit;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use stdClass;
use Tomorrow\Forms\Acf\Startup;
use Tomorrow\Forms\Forms;
use Tomorrow\Tests\TestCase;

class AcfStartupTest extends TestCase {

	private array $ran = [];

	public function test_a_callback_waits_for_its_moment_while_acf_has_yet_to_start(): void {
		$callback = fn () => $this->ran[] = 'fields';

		Startup::on( 'acf/init', $callback, 1 );
		Startup::catchUp();

		$this->assertSame( 1, has_action( 'acf/init', $callback ) );
		$this->assertSame( [], $this->ran );
	}

	public function test_callbacks_that_missed_their_moment_run_in_acfs_order_once_the_forms_have_booted(): void {
		do_action( 'acf/include_field_types' );
		do_action( 'acf/init' );

		Startup::on( 'acf/init', fn () => $this->ran[] = 'settings' );
		Startup::on( 'acf/init', fn () => $this->ran[] = 'forms', 1 );
		Startup::on( 'acf/include_field_types', fn () => $this->ran[] = 'types' );

		$this->assertSame( [], $this->ran );
		$this->assertFalse( has_action( 'acf/init' ) );

		Startup::catchUp();
		Startup::catchUp();

		$this->assertSame( [ 'types', 'forms', 'settings' ], $this->ran );
	}

	#[RunInSeparateProcess]
	public function test_forms_booted_after_acf_started_still_register_their_forms_and_field_types(): void {
		class_alias( stdClass::class, 'ACF' );

		Functions\stubs( [ 'add_shortcode', 'acf_add_local_field_group', 'register_activation_hook', 'register_deactivation_hook' ] );
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();

		$types = [];
		Functions\when( 'acf_register_field_type' )->alias( function ( string $type ) use ( &$types ): void {
			$types[] = $type;
		} );

		do_action( 'acf/include_field_types' );
		do_action( 'acf/init' );

		Actions\expectDone( 'af/register_forms' )->once();

		Forms::init();

		$this->assertCount( 5, $types );
	}
}
