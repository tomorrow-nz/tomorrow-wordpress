<?php

namespace Tomorrow\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\Forms\AfterResponse;
use Tomorrow\Forms\Form;
use Tomorrow\Forms\HookRedirect;
use Tomorrow\Forms\Submission;
use Tomorrow\Tests\TestCase;

class HookRedirectTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_sanitize_redirect' )->returnArg();
	}

	public function test_a_redirect_from_a_handler_is_held_for_the_reply(): void {
		HookRedirect::watch( self::submission() );

		$this->assertFalse( HookRedirect::capture( '/thanks/' ) );
		$this->assertSame( '/thanks/', HookRedirect::release() );
	}

	public function test_a_handler_that_exits_is_answered_before_a_theme_cleans_up_on_shutdown(): void {
		HookRedirect::watch( self::submission() );

		$this->assertSame( AfterResponse::ON_SHUTDOWN, has_action( 'shutdown', [ HookRedirect::class, 'finish' ] ) );

		HookRedirect::release();
	}

	private static function submission(): Submission {
		return new Submission( new Form( key: 'form_contact' ), [], [] );
	}
}
