<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "Send a test email" button on Settings > Email, which sends the way the site sends everything else.
 */
final class TestEmail {

	const ACTION = 'tomorrow_test_email';

	const RESULT = 'tested';

	#[Hook( 'admin_post_' . self::ACTION )]
	public function send(): void {
		if ( ! current_user_can( SettingsPage::CAPABILITY ) ) {
			wp_die( 'You cannot send test emails from this site.', '', [ 'response' => 403 ] );
		}

		check_admin_referer( self::ACTION );

		$sent = self::to( wp_get_current_user() );

		wp_safe_redirect( add_query_arg( self::RESULT, $sent ? '1' : '0', Page::Email->url() ) );
		exit;
	}

	public static function to( object $user ): bool {
		$site = wp_specialchars_decode( (string) get_option( 'blogname' ) );
		$sent = (bool) wp_mail( $user->user_email, "Test email from {$site}", 'This is a test from ' . home_url() . '. If you are reading it, the site can send email.' );

		ActivityLog::write( $sent ? "Sent a test email to {$user->user_email}" : "A test email to {$user->user_email} could not be sent", $user->user_login );

		return $sent;
	}
}
