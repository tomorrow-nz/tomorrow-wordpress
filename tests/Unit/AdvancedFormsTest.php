<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\AdvancedForms;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class AdvancedFormsTest extends TestCase {

	private const FIELD = [ 'name' => 'message', 'key' => 'field_message', 'type' => 'textarea' ];

	private const WRAPPER = [ 'class' => 'af-field', 'data-name' => 'message' ];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_text_field' )->returnArg();

		require_once dirname( __DIR__, 2 ) . '/lib/bootstrap/AdvancedForms.php';
	}

	protected function tearDown(): void {
		$_GET = [];

		parent::tearDown();
	}

	public function test_a_field_takes_its_value_from_the_url(): void {
		$_GET = [ 'message' => 'A table for two' ];

		$this->assertSame( 'A table for two', $this->prefill( 'Default' ) );
	}

	public function test_a_value_printed_as_text_carries_no_template_delimiters(): void {
		$field = new AdvancedForms()->strip_template_delimiters( [ ...self::FIELD, 'value' => 'Hello ${7*7} and {{ 7*7 }}' ] );

		$this->assertSame( 'Hello $7*7 and  7*7 ', $field['value'] );
	}

	public function test_a_field_printed_as_text_is_not_compiled_as_a_template(): void {
		$this->assertSame( [ ...self::WRAPPER, 'v-pre' => true ], new AdvancedForms()->skip_template_compiling( self::WRAPPER, self::FIELD ) );
	}

	public function test_a_value_printed_as_an_attribute_is_left_alone(): void {
		$forms = new AdvancedForms();
		$field = [ 'name' => 'template', 'key' => 'field_template', 'type' => 'select', 'value' => '{name}' ];

		$this->assertSame( $field, $forms->strip_template_delimiters( $field ) );
		$this->assertSame( self::WRAPPER, $forms->skip_template_compiling( self::WRAPPER, $field ) );
	}

	public function test_a_field_a_theme_removed_stays_removed(): void {
		$this->assertFalse( new AdvancedForms()->strip_template_delimiters( false ) );
	}

	public function test_values_are_cleaned_after_every_source_has_set_them(): void {
		$forms = new AdvancedForms();

		$this->assertSame( 20, has_filter( 'af/field/before_render', [ $forms, 'strip_template_delimiters' ] ) );
		$this->assertSame( 10, has_filter( 'af/form/field_attributes', [ $forms, 'skip_template_compiling' ] ) );
		$this->assertFalse( has_filter( 'af/field/prefill_value' ) );
	}

	public function test_the_url_fills_fields_only_when_it_has_a_query(): void {
		$_GET = [ 'message' => 'Hello' ];

		$forms = new AdvancedForms();

		$this->assertSame( 10, has_filter( 'af/field/prefill_value', [ $forms, 'prefill_form_fields_from_url' ] ) );
	}

	private function prefill( string $value ): string {
		return new AdvancedForms()->prefill_form_fields_from_url( $value, self::FIELD, [], [] );
	}
}
