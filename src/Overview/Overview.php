<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\Admin\SettingsPage;
use Tomorrow\WordPress\Admin\Tab;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The dashboard box that sums the site up for whoever signs in: up to two charts on a dark ground, a column for each panel with something to list, then a row of links.
 */
final class Overview {

	const ID = 'tomorrow_site_overview';

	const TITLE = 'Site overview';

	const COLUMN = 'wide';

	private const PANELS = [ Health::class, Submissions::class, Content::class, Visitors::class ];

	private const CHARTED = [ 'submissions', 'visitors', 'content' ];

	private const CHARTS = 2;

	private const TYPE_ICONS = [ 'page' => 'dashicons-admin-page' ];

	private const TYPE_ICON = 'dashicons-admin-post';

	private const ICON_FONT = 'dashicons-';

	/**
	 * @return array<string, array> What each panel prints, by its view, without the panels that have nothing.
	 */
	public static function panels(): array {
		$panels = array_map( fn ( string $class ): Panel => new $class(), self::PANELS );
		$data   = array_map( fn ( Panel $panel ): array => $panel->data(), $panels );

		return array_filter( array_combine( array_map( fn ( Panel $panel ): string => $panel->view(), $panels ), $data ) );
	}

	/**
	 * The box as WordPress marks up its own, so it collapses and Screen Options hides it, but outside the columns boxes are dragged between.
	 */
	public static function render( array $panels, string $screen ): void {
		$graphs  = self::graphs( $panels );
		$columns = array_filter( $panels, fn ( array $data ): bool => $data['listed'] ?? true );
		$new     = NewMenu::items();
		$links   = self::links();
		$support = self::support();
		$classes = postbox_classes( self::ID, $screen ) . ( in_array( self::ID, get_hidden_meta_boxes( $screen ), true ) ? ' hide-if-js' : '' );

		require Plugin::path( 'views/overview.php' );
	}

	/**
	 * A post type's own menu icon where it is one of WordPress's, as the lists and the "New" menu show it.
	 */
	public static function icon( object $type ): string {
		$icon = (string) ( $type->menu_icon ?? '' );

		return str_starts_with( $icon, self::ICON_FONT ) ? $icon : self::TYPE_ICONS[ $type->name ] ?? self::TYPE_ICON;
	}

	/**
	 * Where to ask the studio for help, for someone who may open the plugin's settings.
	 */
	public static function support(): string {
		return current_user_can( SettingsPage::CAPABILITY ) ? Tab::Support->url() : '';
	}

	/**
	 * How long ago something happened, as the lists say it.
	 */
	public static function ago( int $time ): string {
		return human_time_diff( $time ) . ' ago';
	}

	/**
	 * A date as the charts name a day, such as "Fri 18 Dec".
	 */
	public static function day( string $date ): string {
		return (string) wp_date( 'D j M', (int) strtotime( $date ) );
	}

	public static function moment( int $time ): string {
		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}

	/**
	 * @return Graph[] The first two charts the site has numbers for: submissions and visitors, or the edits made each day in place of a missing one.
	 */
	private static function graphs( array $panels ): array {
		$graphs = array_filter( array_map( fn ( string $view ): ?Graph => $panels[ $view ]['graph'] ?? null, self::CHARTED ) );

		return array_slice( array_values( $graphs ), 0, self::CHARTS );
	}

	/**
	 * @return array<string, string> Addresses by their label, for the screens this person may open.
	 */
	private static function links(): array {
		$links = [
			'View the site' => home_url( '/' ),
			'Media library' => current_user_can( 'upload_files' ) ? admin_url( 'upload.php' ) : '',
			'Menus'         => current_user_can( 'edit_theme_options' ) ? admin_url( 'nav-menus.php' ) : '',
		];

		return array_filter( $links );
	}
}
