<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Support\Report;
use Tomorrow\WordPress\Support\Screenshots;
use Tomorrow\WordPress\Support\Urgency;
use Tomorrow\WordPress\Tests\TestCase;

class SupportReportTest extends TestCase {

	private const FIELDS = [
		'subject'  => 'Contact form will not send',
		'happened' => 'The button spins forever.',
		'steps'    => "1. Open Contact\n2. Press Send",
		'expected' => 'A thank you page.',
		'page'     => 'https://example.nz/contact/',
		'urgency'  => 'urgent',
		'name'     => 'Aroha',
		'email'    => 'aroha@example.nz',
		'browser'  => 'Firefox 140, 1440x900',
	];

	private const SHOT = __DIR__ . '/../fixtures/support/shot.png';

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'sanitize_text_field' )->alias( fn ( string $text ): string => trim( strip_tags( $text ) ) );
		Functions\when( 'sanitize_textarea_field' )->alias( fn ( string $text ): string => trim( strip_tags( $text ) ) );
		Functions\when( 'sanitize_email' )->returnArg();
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'is_email' )->alias( fn ( string $email ): bool => str_contains( $email, '@' ) );
		Functions\when( 'home_url' )->justReturn( 'https://example.nz' );
		Functions\when( 'wp_check_filetype_and_ext' )->alias( fn ( string $file, string $name ): array => [
			'type' => str_ends_with( $name, '.png' ) ? 'image/png' : false,
		] );
	}

	public function test_a_complete_report_has_no_errors_and_a_labelled_subject(): void {
		$report = new Report( self::FIELDS );

		$this->assertSame( [], $report->errors() );
		$this->assertSame( '[example.nz] Urgent: Contact form will not send', $report->subject() );
		$this->assertSame( 'Aroha <aroha@example.nz>', $report->replyTo() );
	}

	public function test_the_body_lists_every_answer_under_its_question(): void {
		$body = new Report( self::FIELDS )->body( [ 'WordPress' => '7.2' ] );

		foreach ( [ 'What happened', 'The button spins forever.', 'Steps to reproduce', '2. Press Send', 'What should have happened', 'https://example.nz/contact/', 'Firefox 140, 1440x900', 'WordPress: 7.2', 'Aroha <aroha@example.nz>' ] as $text ) {
			$this->assertStringContainsString( $text, $body );
		}
	}

	public function test_empty_answers_are_left_out_of_the_body(): void {
		$body = new Report( [ ...self::FIELDS, 'steps' => '', 'expected' => ' ' ] )->body( [] );

		$this->assertStringNotContainsString( 'Steps to reproduce', $body );
		$this->assertStringNotContainsString( 'What should have happened', $body );
		$this->assertStringNotContainsString( 'Site details', $body );
	}

	public function test_subject_description_and_a_real_email_are_required(): void {
		$report = new Report( [ 'email' => 'nope' ] );

		$this->assertSame( [ 'subject', 'happened', 'email' ], array_keys( $report->errors() ) );
	}

	public function test_an_unknown_urgency_is_treated_as_normal(): void {
		$report = new Report( [ ...self::FIELDS, 'urgency' => 'on fire' ] );

		$this->assertSame( Urgency::Normal, $report->urgency );
		$this->assertSame( '[example.nz] Contact form will not send', $report->subject() );
	}

	public function test_screenshots_keep_their_names_for_the_email(): void {
		$shots = new Screenshots( [ 'name' => [ 'Broken form.png' ], 'tmp_name' => [ self::SHOT ], 'error' => [ UPLOAD_ERR_OK ], 'size' => [ 8 ] ] );

		$this->assertSame( [], $shots->errors() );
		$this->assertSame( [ 'Broken form.png' => self::SHOT ], $shots->attachments() );
	}

	public function test_an_empty_file_input_is_not_an_error(): void {
		$shots = new Screenshots( [ 'name' => [ '' ], 'tmp_name' => [ '' ], 'error' => [ UPLOAD_ERR_NO_FILE ], 'size' => [ 0 ] ] );

		$this->assertSame( [], $shots->errors() );
		$this->assertSame( [], $shots->attachments() );
	}

	public function test_files_that_are_not_images_too_big_or_too_many_are_refused(): void {
		$one  = fn ( string $name, int $size ): array => [ 'name' => [ $name ], 'tmp_name' => [ self::SHOT ], 'error' => [ UPLOAD_ERR_OK ], 'size' => [ $size ] ];
		$many = array_fill( 0, Screenshots::LIMIT + 1, 'a.png' );

		$this->assertNotSame( [], new Screenshots( $one( 'shell.php', 8 ) )->errors() );
		$this->assertNotSame( [], new Screenshots( $one( 'huge.png', Screenshots::MAX_BYTES + 1 ) )->errors() );
		$this->assertNotSame( [], new Screenshots( [ 'name' => $many, 'tmp_name' => array_fill( 0, count( $many ), self::SHOT ), 'error' => array_fill( 0, count( $many ), UPLOAD_ERR_OK ), 'size' => array_fill( 0, count( $many ), 8 ) ] )->errors() );
	}
}
