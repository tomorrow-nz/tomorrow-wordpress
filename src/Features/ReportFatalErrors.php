<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Monitor\Reporter;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: Reporter::FEATURE,
	label: 'Report fatal errors to Tomorrow',
	description: 'Tells Tomorrow Studio when the live site crashes, so it can be fixed sooner.',
	help: 'Sends the error, its file and line, the plugin or theme it is in, the page that was asked for without the values in its address, and the PHP and WordPress versions to the studio\'s monitoring channel. Nothing personal is sent: no visitor\'s address, name, email, cookies or form answers. Each error is reported at most once an hour. Local and staging copies never report, and nothing is sent until the studio gives the site its key.',
	page: Page::Security,
	group: 'Monitoring',
	default: true,
)]
final class ReportFatalErrors {

	private const SECTION = 'tomorrow-monitor';

	/**
	 * The errors themselves are caught by the Reporter, which starts with the plugin: a feature starts too late to see a theme fail.
	 */
	#[Hook( 'admin_init' )]
	public function showState(): void {
		add_settings_section( self::SECTION, 'Error reports', $this->render( ... ), Page::Security->group() );
	}

	private function render(): void {
		$state = Reporter::state();

		require Plugin::path( 'views/monitor.php' );
	}
}
