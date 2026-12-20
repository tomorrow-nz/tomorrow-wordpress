<?php

namespace Tomorrow\WordPress;

use Tomorrow\WordPress\Support\Inbox;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the studio's own people from a client's, for what only the studio acts on.
 */
final class Studio {

	const MEMBER_FILTER = 'tomorrow_wordpress_studio_member';

	/**
	 * Whether the person signed in has an address at the studio's domain. A site can decide otherwise through the filter.
	 */
	public static function isSignedIn(): bool {
		$user   = wp_get_current_user();
		$email  = strtolower( (string) ( $user->user_email ?? '' ) );
		$member = str_ends_with( $email, strrchr( Inbox::ADDRESS, '@' ) );

		return (bool) apply_filters( self::MEMBER_FILTER, $member, $user );
	}
}
