<?php

namespace Tomorrow;

if ( ! defined( 'ABSPATH' ) ) exit;

class Search {
	private const META = 'search_meta';

	public function __construct() {
		if ( ! class_exists( 'acf' ) ) return;

		add_filter( 'posts_join', [ $this, 'acf_search_join' ], 10, 2 );
		add_filter( 'posts_where', [ $this, 'acf_search_where' ], 10, 2 );
		add_filter( 'posts_distinct', [ $this, 'acf_search_distinct' ], 10, 2 );
	}

	public function acf_search_join( $join, $query ) {
		global $wpdb;

		if ( self::searches( $query ) ) $join .= ' LEFT JOIN ' . $wpdb->postmeta . ' AS ' . self::META . ' ON ' . $wpdb->posts . '.ID = ' . self::META . '.post_id ';

		return $join;
	}

	public function acf_search_where( $where, $query ) {
		global $pagenow, $wpdb;

		if ( self::searches( $query ) ) {
			$where = preg_replace(
				"/\(\s*" . $wpdb->posts . ".post_title\s+LIKE\s*(\'[^\']+\')\s*\)/",
				"(" . $wpdb->posts . ".post_title LIKE $1) OR (" . self::META . ".meta_value LIKE $1)", $where );
		}

		return $where;
	}

	public function acf_search_distinct( $where, $query ) {
		global $wpdb;

		if ( self::searches( $query ) ) return "DISTINCT";

		return $where;
	}

	public static function init() {
		new self();
	}

	/**
	 * A search page also runs queries for its menus, forms and cards, which are not searches.
	 */
	private static function searches( $query ) {
		return is_search() && $query->is_search();
	}
}
