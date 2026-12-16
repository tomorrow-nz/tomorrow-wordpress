<?php

namespace Tomorrow\WordPress\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The studio's support inbox. Reports are sent as the site's own admin address, with replies going to whoever wrote it.
 */
final class Inbox {

	const ADDRESS = 'support@tomorrowstudio.co.nz';

	public static function send( Report $report, Screenshots $screenshots, array $details ): bool {
		$site = wp_specialchars_decode( (string) get_option( 'blogname' ) );

		$headers = [
			sprintf( 'From: %s <%s>', $site, get_option( 'admin_email' ) ),
			"Reply-To: {$report->replyTo()}",
			'Content-Type: text/plain; charset=UTF-8',
		];

		return (bool) wp_mail( self::ADDRESS, $report->subject(), $report->body( $details ), $headers, $screenshots->attachments() );
	}
}
