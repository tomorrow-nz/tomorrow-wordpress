<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'limit-revisions',
	label: 'Keep only the last 20 revisions of each post',
	description: 'Older revisions are removed the next time a post is saved, which keeps the database small.',
	page: Page::Writing,
	group: 'Revisions',
)]
final class LimitRevisions {

	private const KEPT = 20;

	#[Hook( 'wp_revisions_to_keep' )]
	public function limit( int $kept ): int {
		return $kept < 0 ? self::KEPT : min( $kept, self::KEPT );
	}
}
