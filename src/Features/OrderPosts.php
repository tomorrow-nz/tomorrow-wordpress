<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Field;
use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\PostOrder;
use Tomorrow\WordPress\TakesOver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'order-posts',
	label: 'Drag posts into order',
	description: 'Rows of the post types ticked below can be dragged into order.',
	help: 'Drag a row by the dots beside its title, or focus the dots and press the up and down arrow keys. The site shows those posts in that order unless a page asks for another. Takes over from Simple Custom Post Order, which it deactivates unless that also orders categories or tags.',
	page: Page::Writing,
	group: 'Post lists',
	replaces: [ 'simple-custom-post-order/simple-custom-post-order.php' ],
	fields: [ new Field( self::TYPES, 'Post types', FieldType::PostTypes ) ],
)]
final class OrderPosts implements TakesOver {

	const KEY = 'order-posts';

	const TYPES = 'types';

	const ACTION = 'tomorrow_order_posts';

	private const POSITION = 'menu_order';

	private const ORDER = [ self::POSITION => 'ASC', 'date' => 'DESC' ];

	private const OLD_PLUGIN_OPTION = 'scporder_options';

	private const LIST_SCREEN = 'edit.php';

	private const DATE_PLACE = '/\(p\.post_date ([<>]) \'[^\']*\' OR \(p\.post_date = \'[^\']*\' AND p\.ID [<>] \d+\)\)|p\.post_date ([<>]) \'[^\']*\'/';

	#[Hook( 'pre_get_posts' )]
	public function sort( object $query ): void {
		$admin = is_admin() && ! wp_doing_ajax();
		$type  = $query->query['post_type'] ?? ( $admin ? '' : 'post' );

		if ( ! is_string( $type ) || ! self::isOrdered( $type ) || self::isSearch( $query, $admin ) ) {
			return;
		}

		// get_posts() always asks for date order, so on the site that counts as not asking.
		$orderby = $query->get( 'orderby' );
		$unasked = ! $admin && 'date' === $orderby && isset( $query->query['suppress_filters'] );

		if ( ! $orderby || $unasked ) {
			$query->set( 'orderby', [ ...self::ORDER, 'date' => self::dateOrder( $query ) ] );
		}
	}

	#[Hook( 'get_previous_post_where' )]
	#[Hook( 'get_next_post_where' )]
	public function walkOrder( string $where, bool $same_term, mixed $excluded, string $taxonomy, object $post ): string {
		if ( ! self::isOrdered( $post->post_type ) ) {
			return $where;
		}

		$position = (int) $post->menu_order;

		return (string) preg_replace_callback(
			self::DATE_PLACE,
			fn ( array $match ): string => sprintf( '(p.menu_order %s %d OR (p.menu_order = %d AND %s))', $match[1] ?: $match[2], $position, $position, $match[0] ),
			$where
		);
	}

	#[Hook( 'get_previous_post_sort' )]
	#[Hook( 'get_next_post_sort' )]
	public function walkSort( string $sort, object $post, string $order ): string {
		return self::isOrdered( $post->post_type ) ? "ORDER BY p.menu_order {$order}, p.post_date {$order}, p.ID {$order} LIMIT 1" : $sort;
	}

	#[Hook( 'admin_enqueue_scripts' )]
	public function makeDraggable( string $screen ): void {
		$sorted = isset( $_GET['orderby'] ) || ! empty( $_GET['s'] ) || ! self::listsByPosition();

		if ( self::LIST_SCREEN !== $screen || $sorted || ! self::isOrdered( get_current_screen()->post_type ) ) {
			return;
		}

		$config = [
			'url'    => admin_url( 'admin-ajax.php' ),
			'action' => self::ACTION,
			'nonce'  => wp_create_nonce( self::ACTION ),
		];

		wp_enqueue_script( self::ACTION, Plugin::url( 'assets/order-posts.js' ), [ 'jquery-ui-sortable', 'wp-a11y' ], Plugin::stamp( 'assets/order-posts.js' ), true );
		wp_add_inline_script( self::ACTION, 'window.tomorrowOrderPosts = ' . wp_json_encode( $config ) . ';', 'before' );
		wp_enqueue_style( self::ACTION, Plugin::url( 'assets/order-posts.css' ), [], Plugin::stamp( 'assets/order-posts.css' ) );
	}

	#[Hook( 'wp_ajax_' . self::ACTION )]
	public function save(): void {
		check_ajax_referer( self::ACTION );

		$ids   = array_map( intval( ... ), (array) ( $_POST['posts'] ?? [] ) );
		$type  = $ids ? (string) get_post_type( $ids[0] ) : '';
		$moved = array_filter( $ids, fn ( int $id ): bool => $type === get_post_type( $id ) && current_user_can( 'edit_post', $id ) );

		if ( self::isOrdered( $type ) ) {
			PostOrder::arrange( $type, array_values( $moved ) );
		}

		wp_send_json_success();
	}

	/**
	 * Simple Custom Post Order also orders categories and tags, which this does not, so a site using it for those keeps it.
	 */
	public static function adopt(): bool {
		$old     = (array) get_option( self::OLD_PLUGIN_OPTION, [] );
		$feature = Features::find( self::KEY );

		if ( ! empty( $old['tags'] ) ) {
			return false;
		}

		if ( '' === $feature->setting( self::TYPES ) ) {
			update_option( $feature->fieldOption( self::TYPES ), array_values( array_filter( (array) ( $old['objects'] ?? [] ) ) ) );
		}

		return true;
	}

	/**
	 * Posts nobody has dragged share a position, so the date decides, in the direction the list asked for.
	 */
	private static function dateOrder( object $query ): string {
		return 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
	}

	private static function isOrdered( string $type ): bool {
		return in_array( $type, (array) Features::find( self::KEY )->setting( self::TYPES ), true );
	}

	/**
	 * A theme, or WordPress for a list of drafts, can sort the list another way without the address saying so.
	 */
	private static function listsByPosition(): bool {
		global $wp_query;

		$orderby = $wp_query->get( 'orderby' );

		return self::POSITION === ( is_array( $orderby ) ? array_key_first( $orderby ) : strtok( (string) $orderby, ' ' ) );
	}

	/**
	 * The admin list's filter form always sends an empty search, which WordPress counts as searching.
	 */
	private static function isSearch( object $query, bool $admin ): bool {
		return $admin ? '' !== (string) $query->get( 's' ) : $query->is_search();
	}
}
