<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Environment;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'hold-local-email',
	label: 'Hold email on local copies',
	description: 'A copy of the site on a developer\'s machine keeps its email instead of sending it, so a test never reaches a real person. Read it under Settings › Tomorrow® › Debugging. Staging and the live site send as usual.',
	page: Page::General,
	group: 'Test sites',
)]
final class HoldLocalEmail {

	const OPTION = 'tomorrow_wordpress_held_email';

	const KEPT = 20;

	#[Hook( 'pre_wp_mail', Hook::LAST )]
	public function hold( ?bool $sent, array $mail ): ?bool {
		if ( Environment::Local !== Environment::current() ) {
			return $sent;
		}

		$email = [
			'time'    => time(),
			'to'      => implode( ', ', (array) ( $mail['to'] ?? [] ) ),
			'subject' => (string) ( $mail['subject'] ?? '' ),
			'message' => (string) ( $mail['message'] ?? '' ),
		];

		update_option( self::OPTION, array_slice( [ $email, ...self::held() ], 0, self::KEPT ), false );

		return true;
	}

	/**
	 * @return array<array{time: int, to: string, subject: string, message: string}>
	 */
	public static function held(): array {
		return (array) get_option( self::OPTION, [] );
	}
}
