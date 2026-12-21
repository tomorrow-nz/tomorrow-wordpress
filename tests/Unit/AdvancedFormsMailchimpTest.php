<?php

namespace Tomorrow\WordPress\Tests\Unit;

use AF_Pro_Admin_Integrations;
use Brain\Monkey\Functions;
use Other_Forms_Lookup;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use stdClass;
use Tomorrow\WordPress\AdvancedFormsMailchimp;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class AdvancedFormsMailchimpTest extends TestCase {

	private const LIST_FILTER = 'acf/load_field/name=form_mailchimp_list';

	private const LOOKUP = 'populate_mailchimp_list_choices';

	private const ADVANCED_FORMS_PRIORITY = 1;

	protected function setUp(): void {
		parent::setUp();

		require_once dirname( __DIR__ ) . '/fixtures/plugins/advanced-forms-pro/admin-integrations.php';

		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
	}

	public function test_a_page_showing_a_form_does_not_ask_mailchimp_for_audiences(): void {
		$lookup = $this->advancedForms();

		new AdvancedFormsMailchimp()->skipLookup();

		$this->assertFalse( has_filter( self::LIST_FILTER, $lookup ) );
	}

	public function test_a_form_sent_over_ajax_does_not_ask_either(): void {
		Functions\when( 'is_admin' )->justReturn( true );
		Functions\when( 'wp_doing_ajax' )->justReturn( true );

		$lookup = $this->advancedForms();

		new AdvancedFormsMailchimp()->skipLookup();

		$this->assertFalse( has_filter( self::LIST_FILTER, $lookup ) );
	}

	public function test_wp_admin_still_lists_the_audiences(): void {
		Functions\when( 'is_admin' )->justReturn( true );

		$lookup = $this->advancedForms();

		new AdvancedFormsMailchimp()->skipLookup();

		$this->assertSame( 10, has_filter( self::LIST_FILTER, $lookup ) );
	}

	public function test_another_plugins_lookup_is_left_alone(): void {
		require_once dirname( __DIR__ ) . '/fixtures/plugins/other-forms/lookup.php';

		$lookup = [ new Other_Forms_Lookup(), self::LOOKUP ];

		add_filter( self::LIST_FILTER, $lookup );
		Functions\when( 'AF' )->justReturn( $this->plugin( $lookup[0] ) );

		new AdvancedFormsMailchimp()->skipLookup();

		$this->assertSame( 10, has_filter( self::LIST_FILTER, $lookup ) );
	}

	public function test_a_site_without_advanced_forms_is_left_alone(): void {
		$lookup = [ new AF_Pro_Admin_Integrations(), self::LOOKUP ];

		add_filter( self::LIST_FILTER, $lookup );

		new AdvancedFormsMailchimp()->skipLookup();

		$this->assertSame( 10, has_filter( self::LIST_FILTER, $lookup ) );
	}

	public function test_it_waits_for_advanced_forms_to_load(): void {
		$patch = new AdvancedFormsMailchimp();

		Hook::register( $patch );

		$this->assertGreaterThan( self::ADVANCED_FORMS_PRIORITY, has_filter( 'acf/init', [ $patch, 'skipLookup' ] ) );
	}

	private function advancedForms(): array {
		$lookup = [ new AF_Pro_Admin_Integrations(), self::LOOKUP ];

		add_filter( self::LIST_FILTER, $lookup );
		Functions\when( 'AF' )->justReturn( $this->plugin( $lookup[0] ) );

		return $lookup;
	}

	private function plugin( object $integrations ): stdClass {
		return (object) [ 'classes' => [ 'pro_admin_integrations' => $integrations ] ];
	}
}
