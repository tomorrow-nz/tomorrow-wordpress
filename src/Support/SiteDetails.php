<?php

namespace Tomorrow\WordPress\Support;

use Tomorrow\WordPress\ErrorLog;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Status;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the studio would otherwise have to ask for: versions, theme, plugins and, when allowed, the end of the error log.
 */
final class SiteDetails {

	public static function collect( bool $withLog ): array {
		$environment = Status::collect()['environment'];
		$user        = wp_get_current_user();

		return array_filter( [
			'Sent by'      => sprintf( '%s (%s)', $user->user_login, implode( ', ', (array) $user->roles ) ),
			'Environment'  => $environment['type'],
			'WordPress'    => $environment['wordpress'],
			'PHP'          => $environment['php'],
			'Tomorrow'     => Plugin::version(),
			'Theme'        => $environment['theme'],
			'Plugins'      => implode( ', ', $environment['plugins'] ),
			'Error log'    => $withLog && ErrorLog::tail() ? "\n" . ErrorLog::tail() : '',
		] );
	}
}
