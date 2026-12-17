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

	/**
	 * The channel's latest release as a site reads it. A site updated by hand can be ahead of what its channel has.
	 */
	public function latest( string $release, string $installed ): string {
		return version_compare( $installed, $release, '>' ) ? "{$release}. This site runs a newer version than {$this->name} has released." : $release;
	}

	public function description(): string {
		return match ( $this ) {
			self::Stable => 'Releases that have already run on our own sites.',
			self::Early  => 'New releases as soon as they are ready. For test sites.',
		};
	}
}
