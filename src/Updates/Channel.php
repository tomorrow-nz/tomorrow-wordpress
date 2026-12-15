<?php

namespace Tomorrow\WordPress\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which releases a site receives: a release goes to Early first, then is promoted to Stable.
 */
enum Channel: string {

	case Stable = 'stable';

	case Early = 'early';

	const OPTION = 'tomorrow_wordpress_channel';

	public static function current(): self {
		return self::tryFrom( (string) get_option( self::OPTION, '' ) ) ?? self::Stable;
	}

	/**
	 * A release download rather than GitHub's API, which limits how often all the sites on one server can ask.
	 */
	public function url(): string {
		return Release::DOWNLOADS . "/channels/{$this->value}.json";
	}

	public function description(): string {
		return match ( $this ) {
			self::Stable => 'Releases that have already run on our own sites.',
			self::Early  => 'New releases as soon as they are ready. For test sites.',
		};
	}
}
