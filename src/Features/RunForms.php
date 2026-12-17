<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\FormsLibrary;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\TakesOver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: self::KEY,
	label: 'Use Tomorrow Forms',
	description: 'Runs the site\'s forms from this plugin.',
	help: 'Takes over from Advanced Forms, which it deactivates. Forms, entries and theme code stay as they are. Needs ACF Pro 6.8 or later: Advanced Forms stays until the site has it.',
	page: Page::General,
	group: 'Forms',
	replaces: [ 'advanced-forms-pro/advanced-forms.php', 'advanced-forms/advanced-forms.php', 'tomorrow-forms/tomorrow-forms.php' ],
)]
final class RunForms implements TakesOver {

	const KEY = 'forms';

	/**
	 * Catches a theme that switches the forms on in code, which is only known once it has loaded.
	 */
	#[Hook( 'init', Hook::FIRST )]
	public function start(): void {
		FormsLibrary::start();
	}

	/**
	 * Advanced Forms only goes once someone switches this on and the forms can run, so an update never swaps a site's forms.
	 */
	public static function adopt(): bool {
		return Features::isEnabled( Features::find( self::KEY ) ) && FormsLibrary::canRun();
	}
}
