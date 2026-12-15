<?php

namespace Tomorrow;

if ( ! defined( 'ABSPATH' ) ) exit;

class Search {
	public function __construct() {
		if ( ! class_exists( 'acf' ) ) return;

		add_filter( 'posts_join', [ $this, 'acf_search_join' ] );
		add_filter( 'posts_where', [ $this, 'acf_search_where' ] );
		add_filter( 'posts_distinct', [ $this, 'acf_search_distinct' ] );
	}

	public function acf_search_join( $join ) {
		global $wpdb;

		if ( is_search() ) $join .= ' LEFT JOIN ' . $wpdb->postmeta . ' ON ' . $wpdb->posts . '.ID = ' . $wpdb->postmeta . '.post_id ';

		return $join;
	}

	public function acf_search_where( $where ) {
		global $pagenow, $wpdb;

		if ( is_search() ) {
			$where = preg_replace(
				"/\(\s*" . $wpdb->posts . ".post_title\s+LIKE\s*(\'[^\']+\')\s*\)/",
				"(" . $wpdb->posts . ".post_title LIKE $1) OR (" . $wpdb->postmeta . ".meta_value LIKE $1)", $where );
		}

		return $where;
	}

	public function acf_search_distinct( $where ) {
		global $wpdb;

		if ( is_search() ) return "DISTINCT";

		return $where;
	}

	public static function init() {
		new self();
	}
}
