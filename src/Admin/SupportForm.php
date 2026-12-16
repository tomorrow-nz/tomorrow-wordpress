<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Support\Inbox;
use Tomorrow\WordPress\Support\Report;
use Tomorrow\WordPress\Support\Screenshots;
use Tomorrow\WordPress\Support\SiteDetails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the form on the Support tab: checks it, emails the studio, and hands the answers back if anything was wrong.
 */
final class SupportForm {

	const ACTION = 'tomorrow_support';

	const FILES = 'screenshots';

	private const DRAFT = 'tomorrow_support_draft_';

	private const SEND_FAILED = [ 'send' => 'The email could not be sent from this site. Email ' . Inbox::ADDRESS . ' directly.' ];

	#[Hook( 'admin_post_' . self::ACTION )]
	public function submit(): void {
		if ( ! current_user_can( SettingsPage::CAPABILITY ) ) {
			wp_die( 'You cannot send support requests from this site.', '', [ 'response' => 403 ] );
		}

		check_admin_referer( self::ACTION );

		$fields      = (array) wp_unslash( $_POST['support'] ?? [] );
		$report      = new Report( $fields );
		$screenshots = new Screenshots( (array) ( $_FILES[ self::FILES ] ?? [] ) );
		$errors      = [ ...$report->errors(), ...$screenshots->errors() ];

		if ( ! $errors && ! Inbox::send( $report, $screenshots, self::details( $fields ) ) ) {
			$errors = self::SEND_FAILED;
		}

		if ( $errors ) {
			self::keepDraft( $report, $errors );
		} else {
			ActivityLog::write( "Sent a support request: {$report->answers()['subject']}", wp_get_current_user()->user_login );
		}

		wp_safe_redirect( add_query_arg( 'sent', $errors ? '0' : '1', Tab::Support->url() ) );
		exit;
	}

	/**
	 * The answers and errors from a submission that did not send, read once by the Support tab to refill the form.
	 */
	public static function draft(): array {
		$key   = self::DRAFT . get_current_user_id();
		$draft = get_transient( $key );

		delete_transient( $key );

		return is_array( $draft ) ? $draft : [ 'answers' => [], 'errors' => [] ];
	}

	private static function keepDraft( Report $report, array $errors ): void {
		set_transient( self::DRAFT . get_current_user_id(), [ 'answers' => $report->answers(), 'errors' => $errors ], HOUR_IN_SECONDS );
	}

	private static function details( array $fields ): array {
		if ( empty( $fields['details'] ) ) {
			return [];
		}

		return SiteDetails::collect( ! empty( $fields['log'] ) );
	}
}
