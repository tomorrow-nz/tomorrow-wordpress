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
	help: 'Takes over from Advanced Forms, which it deactivates. Forms, entries and theme code stay as they are. Needs ACF Pro 6.8 or later: Advanced Forms stays until the site has it. Entries older than 90 days are deleted each day with their uploads, those Advanced Forms saved included, unless Forms › Settings › Privacy sets another limit. The first clean-up waits a day after the forms are switched on.',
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

	#[Hook( 'admin_notices' )]
	public function warn(): void {
		$obstacle = self::obstacle();

		if ( '' === $obstacle || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( "Use Tomorrow Forms is switched on, but the forms are not running: {$obstacle}" ) );
	}

	/**
	 * Advanced Forms only goes once someone switches this on and the forms can run, so an update never swaps a site's forms.
	 */
	public static function adopt(): bool {
		return Features::isEnabled( Features::find( self::KEY ) ) && '' === self::obstacle();
	}

	private static function obstacle(): string {
		if ( ! FormsLibrary::canRun() ) {
			return 'they need ACF Pro 6.8 or later.';
		}

		$clash = FormsLibrary::clash();

		return '' === $clash ? '' : "the theme has its own {$clash} class. Give it another name, or switch the forms off.";
	}
}
