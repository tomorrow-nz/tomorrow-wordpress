<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\Admin\SettingsPage;
use Tomorrow\WordPress\Admin\Tab;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The dashboard box that sums the site up for whoever signs in: each panel that has something to show this person, then a row of links.
 */
final class Overview {

	const ID = 'tomorrow_site_overview';

	const TITLE = 'Site overview';

	const COLUMN = 'wide';

	private const PANELS = [ Attention::class, Submissions::class, Visitors::class, Content::class ];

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
		$links   = self::links();
		$support = current_user_can( SettingsPage::CAPABILITY ) ? Tab::Support->url() : '';
		$classes = postbox_classes( self::ID, $screen ) . ( in_array( self::ID, get_hidden_meta_boxes( $screen ), true ) ? ' hide-if-js' : '' );

		require Plugin::path( 'views/overview.php' );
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
	 * @return array<string, string> Addresses by their label, for the screens this person may open.
	 */
	private static function links(): array {
		$links = [
			'View the site' => home_url( '/' ),
			'Add a page'    => current_user_can( 'edit_pages' ) ? admin_url( 'post-new.php?post_type=page' ) : '',
			'Media library' => current_user_can( 'upload_files' ) ? admin_url( 'upload.php' ) : '',
			'Menus'         => current_user_can( 'edit_theme_options' ) ? admin_url( 'nav-menus.php' ) : '',
		];

		return array_filter( $links );
	}
}
