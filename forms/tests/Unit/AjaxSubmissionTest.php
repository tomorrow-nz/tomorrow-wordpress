<?php

namespace Tomorrow\Tests\Unit;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Tomorrow\Forms\AfterResponse;
use Tomorrow\Forms\AjaxSubmission;
use Tomorrow\Forms\FieldResolver;
use Tomorrow\Forms\FormRepository;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\SignedArgs;
use Tomorrow\Tests\TestCase;

class AjaxSubmissionTest extends TestCase {

	const FIELDS = [
		[ 'key' => 'field_name', 'name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => 1 ],
	];

	private array $sent = [];

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/stubs/rest.php';
	}

	protected function setUp(): void {
		parent::setUp();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'wp_parse_args' )->alias( fn( array $args, array $defaults ) => array_merge( $defaults, $args ) );
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'wp_kses_post' )->returnArg();
		Functions\when( 'wp_salt' )->justReturn( 'salt' );
		Functions\when( 'wp_cache_get' )->justReturn( false );
		Functions\when( 'get_posts' )->justReturn( [] );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'acf_get_field_groups' )->justReturn( [
			[ 'key' => 'group_a', 'location' => [ [ [ 'param' => 'af_form', 'operator' => '==', 'value' => 'form_signup' ] ] ] ],
		] );
		Functions\when( 'acf_get_fields' )->justReturn( self::FIELDS );
		Functions\when( 'acf_format_value' )->returnArg();
		Functions\when( 'acf_flush_value_cache' )->justReturn();
		Functions\when( 'acf_reset_validation_errors' )->justReturn();
		Functions\when( 'acf_get_validation_errors' )->justReturn( false );
		Functions\when( 'acf_validate_value' )->justReturn( true );
		Functions\when( 'wp_send_json_success' )->alias( function ( mixed $data ): void {
			$this->sent = [ 'success' => true, 'data' => $data, 'status' => 200 ];
		} );
		Functions\when( 'wp_send_json_error' )->alias( function ( mixed $data, int $status ): void {
			$this->sent = [ 'success' => false, 'data' => $data, 'status' => $status ];
		} );

		FormRepository::register( [ 'key' => 'form_signup', 'display' => [ 'success_message' => 'You are on the list.' ] ] );

		$_FILES = [];
		$_POST  = [
			'action'  => 'af_submission',
			'af_form' => 'form_signup',
			'_args'   => SignedArgs::encode( 'form_signup', [ 'honeypot' => true, FieldResolver::SIGNED_KEYS => [ 'field_name' ] ] ),
			'acf'     => [ 'field_name' => 'Ada' ],
		];
	}

	protected function tearDown(): void {
		AfterResponse::dispatch();

		$_POST = [];

		parent::tearDown();
	}

	public function test_it_answers_the_address_advanced_forms_took_ajax_submissions_at(): void {
		AjaxSubmission::init();

		$this->assertNotFalse( has_action( 'wp_ajax_af_submission', [ AjaxSubmission::class, 'submit' ] ) );
		$this->assertNotFalse( has_action( 'wp_ajax_nopriv_af_submission', [ AjaxSubmission::class, 'submit' ] ) );
	}

	public function test_an_accepted_submission_is_answered_as_advanced_forms_did(): void {
		AjaxSubmission::submit();

		$this->assertTrue( $this->sent['success'] );
		$this->assertSame( 'success_message', $this->sent['data']['type'] );
		$this->assertStringContainsString( 'You are on the list.', $this->sent['data']['success_message'] );
	}

	public function test_a_refused_submission_lists_its_errors_as_acf_did(): void {
		$_POST['acf']['field_name'] = '';

		AjaxSubmission::submit();

		$this->assertFalse( $this->sent['success'] );
		$this->assertSame( 400, $this->sent['status'] );
		$this->assertSame( [ [ 'input' => 'acf[field_name]', 'message' => 'Name is required' ] ], $this->sent['data']['errors'] );
	}

	public function test_an_error_inside_a_group_names_the_nested_input(): void {
		$group = [ 'key' => 'field_docs', 'name' => 'docs', 'label' => 'Docs', 'type' => 'group', 'sub_fields' => [ [ 'key' => 'field_cv', 'name' => 'cv', 'label' => 'CV', 'type' => 'text' ] ] ];

		Functions\when( 'acf_get_fields' )->justReturn( [ ...self::FIELDS, $group ] );
		Actions\expectDone( 'af/form/validate' )->once()->whenHappen( function (): void {
			Forms::submission()->addFieldError( 'field_cv', 'Please choose a file.' );
		} );

		$_POST['_args'] = SignedArgs::encode( 'form_signup', [ 'honeypot' => true, FieldResolver::SIGNED_KEYS => [ 'field_name', 'field_docs' ] ] );

		AjaxSubmission::submit();

		$this->assertSame( [ [ 'input' => 'acf[field_docs][field_cv]', 'message' => 'Please choose a file.' ] ], $this->sent['data']['errors'] );
	}

	public function test_an_error_inside_a_repeater_row_names_the_input_as_the_form_printed_it(): void {
		$title = [ 'key' => 'field_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => 1 ];
		$notes = [ 'key' => 'field_notes', 'name' => 'notes', 'label' => 'Notes', 'type' => 'repeater', 'sub_fields' => [ $title ] ];
		$items = [ 'key' => 'field_items', 'name' => 'items', 'label' => 'Items', 'type' => 'repeater', 'sub_fields' => [ $title, $notes ] ];

		Functions\when( 'acf_get_fields' )->justReturn( [ ...self::FIELDS, $items ] );

		$_POST['_args']              = SignedArgs::encode( 'form_signup', [ 'honeypot' => true, FieldResolver::SIGNED_KEYS => [ 'field_name', 'field_items' ] ] );
		$_POST['acf']['field_items'] = [
			'row-3' => [ '_row' => '1', 'field_title' => '', 'field_notes' => [ 'row-0' => [ 'field_title' => 'Kept' ], 'row-2' => [ 'field_title' => '' ] ] ],
			'row-0' => [ '_row' => '1', 'field_title' => 'Moved below' ],
		];

		AjaxSubmission::submit();

		$this->assertSame(
			[
				[ 'input' => 'acf[field_items][row-3][field_title]', 'message' => 'Title is required' ],
				[ 'input' => 'acf[field_items][row-3][field_notes][row-2][field_title]', 'message' => 'Title is required' ],
			],
			$this->sent['data']['errors']
		);
	}

	public function test_a_form_level_error_has_no_input(): void {
		$_POST['_args'] = 'tampered';

		AjaxSubmission::submit();

		$this->assertSame( 400, $this->sent['status'] );
		$this->assertSame( [ [ 'message' => 'Your submission failed. Please reload the page and try again.' ] ], $this->sent['data']['errors'] );
	}

	public function test_a_post_that_names_no_form_is_refused(): void {
		unset( $_POST['af_form'] );

		AjaxSubmission::submit();

		$this->assertFalse( $this->sent['success'] );
		$this->assertSame( [ [ 'message' => 'This form no longer exists.' ] ], $this->sent['data']['errors'] );
	}
}
