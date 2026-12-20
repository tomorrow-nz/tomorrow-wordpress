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
	description: 'Opens the dashboard on charts of submissions and visitors, site health and recent edits.',
	help: 'Each part shows only where the site has it and the person may see it: submissions need Tomorrow Forms or Advanced Forms, and visitors need Site Kit connected to Google Analytics. The other dashboard boxes start hidden, and each person can bring them back under Screen Options.',
	page: Page::General,
	group: 'Admin area',
	default: true,
)]
final class SiteOverview {

	const CHOSE_BOXES = 'tomorrow_overview_chose_boxes';

	const CHOSE_WELCOME = 'tomorrow_overview_chose_welcome';

	private const DASHBOARD = 'index.php';

	private const SCREEN = 'dashboard';

	private const STYLE = 'tomorrow-overview';

	private const STYLESHEET = 'assets/overview.css';

	private const SCRIPT = 'assets/overview.js';

	private const WELCOME = 'show_welcome_panel';

	private const WELCOME_HIDDEN = [ 0 ];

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
	 * Print the box above the dashboard's columns, where its script moves it in ahead of them, as wide as all of them.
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

	/**
	 * Every other box starts hidden, whatever someone chose before the overview. Their first change under Screen Options is theirs to keep.
	 */
	#[Hook( 'get_user_option_metaboxhidden_' . self::SCREEN )]
	public function hideOtherBoxes( mixed $hidden ): mixed {
		if ( ! $this->panels || self::hasChosen( self::CHOSE_BOXES ) ) {
			return $hidden;
		}

		return self::otherBoxes();
	}

	#[Hook( 'get_user_metadata' )]
	public function hideWelcome( mixed $value, int $user_id, string $key ): mixed {
		if ( self::WELCOME !== $key || ! $this->panels || self::hasChosen( self::CHOSE_WELCOME ) ) {
			return $value;
		}

		return self::WELCOME_HIDDEN;
	}

	/**
	 * Runs ahead of WordPress saving which boxes are shown, which ends the request.
	 */
	#[Hook( 'wp_ajax_closed-postboxes', 0 )]
	public function keepBoxChoice(): void {
		check_ajax_referer( 'closedpostboxes', 'closedpostboxesnonce' );

		if ( self::SCREEN === ( $_POST['page'] ?? '' ) ) {
			update_user_meta( get_current_user_id(), self::CHOSE_BOXES, 1 );
		}
	}

	#[Hook( 'wp_ajax_update-welcome-panel', 0 )]
	public function keepWelcomeChoice(): void {
		check_ajax_referer( 'welcome-panel-nonce', 'welcomepanelnonce' );

		update_user_meta( get_current_user_id(), self::CHOSE_WELCOME, 1 );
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

	private static function hasChosen( string $choice ): bool {
		return (bool) get_user_meta( get_current_user_id(), $choice, true );
	}

	/**
	 * @return string[] Every box registered for the dashboard but the overview. WordPress leaves false where one was removed.
	 */
	private static function otherBoxes(): array {
		global $wp_meta_boxes;

		$boxes = [];

		foreach ( (array) ( $wp_meta_boxes[ self::SCREEN ] ?? [] ) as $priorities ) {
			foreach ( (array) $priorities as $registered ) {
				$boxes = [ ...$boxes, ...array_keys( array_filter( (array) $registered, is_array( ... ) ) ) ];
			}
		}

		return array_values( array_diff( $boxes, [ Overview::ID ] ) );
	}
}
