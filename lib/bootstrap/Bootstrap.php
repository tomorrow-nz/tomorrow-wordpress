<?php

namespace Tomorrow;

if ( ! defined( 'ABSPATH' ) ) exit;

class Bootstrap extends TimberSite {
	public function __construct() {
		parent::__construct();

		AdvancedForms::init();
		Search::init();
		Scripts::init();
	}

	/**
	 * Allow the context to be extended by child classes.
	 */
	public function add_to_context( $context ) {
		$context = parent::add_to_context( $context );

		return $context;
	}
}
