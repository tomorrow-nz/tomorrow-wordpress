<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Overview\Cache;
use Tomorrow\WordPress\Overview\Content;
use Tomorrow\WordPress\Overview\Overview;
use Tomorrow\WordPress\Overview\Submissions;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'site-overview',
	label: 'Show a site overview on the dashboard',
	description: 'Adds a box with recent form submissions, visitors, edits and anything needing attention.',
	help: 'Each part shows only where the site has it and the person may see it: submissions need Tomorrow Forms or Advanced Forms, and visitors need Site Kit connected to Google Analytics.',
	page: Page::General,
	group: 'Admin area',
)]
final class SiteOverview {

	private const DASHBOARD = 'index.php';

	private const SCREEN = 'dashboard';

	private const STYLE = 'tomorrow-overview';

	private const STYLESHEET = 'assets/overview.css';

	private const SCRIPT = 'assets/overview.js';

	private array $panels = [];

	/**
	 * Listed under a column of its own, which WordPress never prints, so Screen Options can still hide the box.
	 */
	#[Hook( 'wp_dashboard_setup' )]
	public function addBox(): void {
		$this->panels = Overview::panels();

		if ( ! $this->panels ) {
			return;
		}

		wp_add_dashboard_widget( Overview::ID, Overview::TITLE, '__return_null', null, null, Overview::COLUMN, 'high' );
	}

	/**
	 * Print the box above the dashboard's columns, where its script moves it in beside them, two columns wide.
	 */
	#[Hook( 'all_admin_notices' )]
	public function printRow(): void {
		if ( ! $this->panels ) {
			return;
		}

		Overview::render( $this->panels, self::SCREEN );
	}

	/**
	 * An order someone saved while the box sat in a column would print it there a second time.
	 */
	#[Hook( 'get_user_option_meta-box-order_' . self::SCREEN )]
	public function keepOutOfColumns( mixed $order ): mixed {
		if ( ! is_array( $order ) ) {
			return $order;
		}

		return array_map( fn ( mixed $boxes ): string => implode( ',', array_diff( explode( ',', (string) $boxes ), [ Overview::ID ] ) ), $order );
	}

	#[Hook( 'admin_enqueue_scripts' )]
	public function style( string $screen ): void {
		if ( self::DASHBOARD !== $screen ) {
			return;
		}

		wp_enqueue_style( self::STYLE, Plugin::url( self::STYLESHEET ), [], Plugin::stamp( self::STYLESHEET ) );
		wp_enqueue_script( self::STYLE, Plugin::url( self::SCRIPT ), [], Plugin::stamp( self::SCRIPT ), true );
	}

	/**
	 * Count again once an entry or a post is saved, binned or deleted.
	 */
	#[Hook( 'save_post' )]
	#[Hook( 'trashed_post' )]
	#[Hook( 'untrashed_post' )]
	#[Hook( 'deleted_post' )]
	public function recount(): void {
		array_map( Cache::forget( ... ), [ Submissions::CACHE, Content::CACHE ] );
	}
}
