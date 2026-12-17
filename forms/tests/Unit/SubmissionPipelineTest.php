<?php

namespace Tomorrow\Tests\Unit;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Mockery;
use ReflectionProperty;
use Tomorrow\Forms\AfterResponse;
use Tomorrow\Forms\Form;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\Integrations\Recaptcha;
use Tomorrow\Forms\Submission;
use Tomorrow\Forms\SubmissionPipeline;
use Tomorrow\Tests\TestCase;

class SubmissionPipelineTest extends TestCase {

	const FIELDS = [
		[
			'key'      => 'field_name',
			'name'     => 'name',
			'label'    => 'Name',
			'type'     => 'text',
			'required' => 1,
		],
	];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		Functions\when( 'acf_format_value' )->returnArg();
		Functions\when( 'acf_flush_value_cache' )->justReturn();
		Functions\when( 'acf_reset_validation_errors' )->justReturn();
		Functions\when( 'acf_get_validation_errors' )->justReturn( false );
		Functions\when( 'acf_validate_value' )->justReturn( true );
	}

	protected function tearDown(): void {
		AfterResponse::dispatch();

		parent::tearDown();
	}

	public function test_a_valid_post_runs_the_hooks_in_order_and_defers_the_rest(): void {
		$order = [];
		$form  = self::form();

		foreach ( [ SubmissionPipeline::VERIFY_HOOK, 'af/form/validate', 'af/form/before_submission', 'af/form/submission', AfterResponse::HOOK ] as $hook ) {
			Actions\expectDone( $hook )->once()->whenHappen( function () use ( &$order, $hook ): void {
				$order[] = $hook;
			} );
		}

		Actions\expectDone( 'af/form/submission/key=form_contact' )
			->once()
			->with( $form->toArray(), \Mockery::on( fn ( array $fields ): bool => 'Nick' === $fields[0]['value'] ), [ 'a' => 1 ] );

		$submission = SubmissionPipeline::run( $form, [ 'a' => 1 ], self::FIELDS, [ 'field_name' => 'Nick' ] );

		$this->assertFalse( $submission->failed() );
		$this->assertSame( $submission, Forms::submission() );
		$this->assertSame( [ SubmissionPipeline::VERIFY_HOOK, 'af/form/validate', 'af/form/before_submission', 'af/form/submission' ], $order );

		AfterResponse::dispatch();

		$this->assertSame( AfterResponse::HOOK, end( $order ) );
	}

	public function test_an_invalid_post_stops_before_the_submission_hooks(): void {
		Actions\expectDone( 'af/form/before_submission' )->never();
		Actions\expectDone( 'af/form/submission' )->never();
		Actions\expectDone( AfterResponse::HOOK )->never();

		$submission = SubmissionPipeline::run( self::form(), [], self::FIELDS, [ 'field_name' => '' ] );

		$this->assertSame( [ 'field_name' => 'Name is required' ], $submission->fieldErrors );
	}

	public function test_an_unverified_post_stops_before_validation_and_upload_storage(): void {
		$form = new Form( key: 'form_contact', postId: 7, extra: [ 'recaptcha' => true ] );

		Actions\expectDone( SubmissionPipeline::VERIFY_HOOK )
			->once()
			->with( $form->toArray(), \Mockery::type( 'array' ), [] )
			->whenHappen( [ Recaptcha::class, 'check' ] );

		Actions\expectDone( 'af/form/validate' )->never();
		Actions\expectDone( 'af/form/before_submission' )->never();
		Actions\expectDone( 'af/form/submission' )->never();
		Actions\expectDone( AfterResponse::HOOK )->never();

		Functions\expect( 'acf_validate_value' )->never();
		Functions\expect( 'media_handle_sideload' )->never();
		Functions\expect( 'wp_remote_post' )->never();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->returnArg();

		$submission = SubmissionPipeline::run( $form, [], self::FIELDS, [ 'field_name' => '' ] );

		$this->assertSame( [ 'Please complete the captcha.' ], $submission->errors );
		$this->assertSame( [], $submission->fieldErrors );
	}

	public function test_stored_uploads_are_posted_as_their_ids_before_the_theme_reads_the_answers(): void {
		$path   = (string) tempnam( sys_get_temp_dir(), 'upload' );
		$group  = [ 'key' => 'field_docs', 'name' => 'docs', 'label' => 'Docs', 'type' => 'group', 'sub_fields' => [ [ 'key' => 'field_cv', 'name' => 'cv', 'label' => 'CV', 'type' => 'file' ] ] ];
		$fields = [ ...self::FIELDS, [ 'key' => 'field_quote', 'name' => 'quote', 'label' => 'Quote', 'type' => 'file' ], $group ];
		$files  = [
			'name'     => [ 'field_quote' => 'quote.pdf', 'field_docs' => [ 'field_cv' => 'cv.pdf' ] ],
			'tmp_name' => [ 'field_quote' => $path, 'field_docs' => [ 'field_cv' => $path ] ],
			'error'    => [ 'field_quote' => UPLOAD_ERR_OK, 'field_docs' => [ 'field_cv' => UPLOAD_ERR_OK ] ],
		];
		$posted = [];

		Functions\when( 'is_uploaded_file' )->justReturn( true );
		Functions\when( 'wp_check_filetype_and_ext' )->justReturn( [ 'ext' => 'pdf', 'type' => 'application/pdf' ] );
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\expect( 'media_handle_sideload' )->twice()->andReturn( 51, 52 );

		Actions\expectDone( 'af/form/before_submission' )->once()->whenHappen( function () use ( &$posted ): void {
			$posted = $_POST['acf'];
		} );

		$_POST = [ 'acf' => [ 'field_name' => 'Nick' ] ];

		SubmissionPipeline::run( self::form(), [], $fields, [ 'field_name' => 'Nick' ], $files );

		$_POST = [];
		unlink( $path );

		$this->assertSame( [ 'field_name' => 'Nick', 'field_quote' => 51, 'field_docs' => [ 'field_cv' => 52 ] ], $posted );
	}

	public function test_a_required_file_shown_by_another_uploaded_with_it_is_stored(): void {
		$path   = (string) tempnam( sys_get_temp_dir(), 'upload' );
		$shown  = [ [ [ 'field' => 'field_cv', 'operator' => '!=empty' ] ] ];
		$group  = [
			'key'        => 'field_docs',
			'name'       => 'docs',
			'label'      => 'Docs',
			'type'       => 'group',
			'sub_fields' => [
				[ 'key' => 'field_cv', 'name' => 'cv', 'label' => 'CV', 'type' => 'file' ],
				[ 'key' => 'field_cover', 'name' => 'cover', 'label' => 'Cover', 'type' => 'file', 'required' => 1, 'conditional_logic' => $shown ],
			],
		];
		$files  = [
			'name'     => [ 'field_docs' => [ 'field_cv' => 'cv.pdf', 'field_cover' => 'cover.pdf' ] ],
			'tmp_name' => [ 'field_docs' => [ 'field_cv' => $path, 'field_cover' => $path ] ],
			'error'    => [ 'field_docs' => [ 'field_cv' => UPLOAD_ERR_OK, 'field_cover' => UPLOAD_ERR_OK ] ],
		];
		$posted = [];

		Functions\when( 'is_uploaded_file' )->justReturn( true );
		Functions\when( 'wp_check_filetype_and_ext' )->justReturn( [ 'ext' => 'pdf', 'type' => 'application/pdf' ] );
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\expect( 'media_handle_sideload' )->twice()->andReturn( 51, 52 );

		Actions\expectDone( 'af/form/before_submission' )->once()->whenHappen( function () use ( &$posted ): void {
			$posted = $_POST['acf'];
		} );

		$_POST = [ 'acf' => [ 'field_name' => 'Nick' ] ];

		$submission = SubmissionPipeline::run( self::form(), [], [ ...self::FIELDS, $group ], [ 'field_name' => 'Nick' ], $files );

		$_POST = [];
		unlink( $path );

		$this->assertSame( [], $submission->fieldErrors );
		$this->assertSame( [ 51, 52 ], $submission->uploads );
		$this->assertSame( [ 'field_name' => 'Nick', 'field_docs' => [ 'field_cv' => 51, 'field_cover' => 52 ] ], $posted );
	}

	public function test_an_error_added_before_submission_stops_it(): void {
		Actions\expectDone( 'af/form/before_submission' )->once()->whenHappen( function (): void {
			Forms::submission()->addError( 'Too many enquiries today' );
		} );
		Actions\expectDone( 'af/form/submission' )->never();
		Actions\expectDone( AfterResponse::HOOK )->never();

		Functions\expect( 'wp_delete_attachment' )->never();

		$submission = SubmissionPipeline::run( self::form(), [], self::FIELDS, [ 'field_name' => 'Nick' ] );

		$this->assertSame( [ 'Too many enquiries today' ], $submission->errors );
	}

	public function test_an_error_added_during_submission_fails_it_and_queues_nothing(): void {
		Actions\expectDone( 'af/form/submission' )->once()->whenHappen( function (): void {
			Forms::submission()->addError( 'Your submission could not be saved.' );
		} );

		$submission = SubmissionPipeline::run( self::form(), [], self::FIELDS, [ 'field_name' => 'Nick' ] );

		$this->assertTrue( $submission->failed() );
		$this->assertNull( new ReflectionProperty( AfterResponse::class, 'queued' )->getValue() );
	}

	public function test_a_late_failure_keeps_an_upload_something_saved_already_points_to(): void {
		Functions\expect( 'wp_delete_attachment' )->never();

		$this->assertTrue( $this->failingLateWithAnUpload( [ 'a:1:{i:0;i:51;}' ] )->failed() );
	}

	public function test_a_late_failure_takes_back_an_upload_nothing_points_to(): void {
		Functions\expect( 'wp_delete_attachment' )->once()->with( 51, true );

		$this->assertTrue( $this->failingLateWithAnUpload( [] )->failed() );
	}

	private function failingLateWithAnUpload( array $post_meta ): Submission {
		$path   = (string) tempnam( sys_get_temp_dir(), 'upload' );
		$fields = [ ...self::FIELDS, [ 'key' => 'field_quote', 'name' => 'quote', 'label' => 'Quote', 'type' => 'file' ] ];
		$files  = [ 'name' => [ 'field_quote' => 'quote.pdf' ], 'tmp_name' => [ 'field_quote' => $path ], 'error' => [ 'field_quote' => UPLOAD_ERR_OK ] ];

		Functions\when( 'is_uploaded_file' )->justReturn( true );
		Functions\when( 'wp_check_filetype_and_ext' )->justReturn( [ 'ext' => 'pdf', 'type' => 'application/pdf' ] );
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'media_handle_sideload' )->justReturn( 51 );
		Functions\when( 'get_post_meta' )->justReturn( '' );

		$wpdb             = Mockery::mock();
		$wpdb->postmeta   = 'wp_postmeta';
		$wpdb->usermeta   = 'wp_usermeta';
		$wpdb->termmeta   = 'wp_termmeta';
		$wpdb->options    = 'wp_options';
		$wpdb->posts      = 'wp_posts';
		$wpdb->last_error = '';
		$wpdb->shouldReceive( 'esc_like' )->andReturnArg( 0 );
		$wpdb->shouldReceive( 'prepare' )->andReturnArg( 0 );
		$wpdb->shouldReceive( 'get_col' )->andReturnUsing( fn ( string $sql ): array => str_contains( $sql, 'FROM wp_postmeta' ) ? $post_meta : [] );

		$GLOBALS['wpdb'] = $wpdb;

		Actions\expectDone( 'af/form/submission' )->once()->whenHappen( function (): void {
			Forms::submission()->addError( 'The booking system turned this down.' );
		} );

		$_POST      = [ 'acf' => [ 'field_name' => 'Nick' ] ];
		$submission = SubmissionPipeline::run( self::form(), [], $fields, [ 'field_name' => 'Nick' ], $files );
		$_POST      = [];

		unlink( $path );
		unset( $GLOBALS['wpdb'] );

		return $submission;
	}

	public function test_unlisted_posted_keys_never_reach_the_hooks(): void {
		Actions\expectDone( 'af/form/submission' )
			->once()
			->with( \Mockery::any(), \Mockery::on( fn ( array $fields ): bool => [ 'field_name' ] === array_column( $fields, 'key' ) ), [] );

		SubmissionPipeline::run( self::form(), [], self::FIELDS, [ 'field_name' => 'Nick', 'field_user_role' => 'administrator' ] );
	}

	private static function form(): Form {
		return new Form( key: 'form_contact', postId: 7 );
	}
}
