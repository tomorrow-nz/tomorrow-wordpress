<?php

namespace Tomorrow;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

class Scripts {
	public function __construct() {
		// Conditional scripts loading.
		if ( defined( 'WP_ENV' ) && in_array( WP_ENV, [ 'dev', 'development' ], true ) ) {
			add_action( 'wp_enqueue_scripts', [ $this, 'development_dependencies' ] );
			add_action( 'login_enqueue_scripts', [ $this, 'development_dependencies' ] );
		} else {
			add_action( 'wp_enqueue_scripts', [ $this, 'production_dependencies' ] );
			add_action( 'login_enqueue_scripts', [ $this, 'production_dependencies' ] );
		}

		// Load main JS dependencies used in the WP theme.
		add_action( 'wp_enqueue_scripts', [ $this, 'initialise_external_dependencies' ] );

		// Remove WP enqueued theme styles.
		add_action( 'wp_enqueue_scripts', [ $this, 'remove_global_styles' ] );

		// Remove Gutenberg Block Library CSS.
		add_action( 'wp_enqueue_scripts', [ $this, 'remove_wp_block_library_css' ] );

		// Remove unnecessary styles for front end forms.
		add_action( 'af/form/before_title', [ $this, 'form_remove_enqueues' ] );

		// Remove SEO framework HTML comments around scripts.
		add_filter( 'the_seo_framework_indicator', '__return_false' );
	}

	public function development_dependencies() {
		// Enqueue the development scripts.
		add_action( 'wp_head', [ $this, 'scaffold_dev_server_script' ] );
		
		// Ensure the enqueue of the development styles on the login page too.
		add_action( 'login_head', [ $this, 'scaffold_dev_server_script' ] );			
	}

	public function scaffold_dev_server_script() {
		// Check the response of the dev server.
		$response = wp_remote_get( 'http://localhost:8080/src/js/main.js' );

		// If the response is an error, load the production scripts.
		if ( is_wp_error( $response ) ) {
			$this->production_dependencies();
			return;
		} else {
			echo '<script type="module" crossorigin src="http://localhost:8080/src/js/main.js"></script>';
		}
	}

	public function production_dependencies() {
		$manifest_path = get_template_directory() . '/dist/manifest.json';

		if ( ! file_exists( $manifest_path ) ) {
			error_log( 'Manifest file does not exist' );
			return;
		}

		$manifest = json_decode( file_get_contents( $manifest_path ), true );

		// Ensure the manifest file was parsed correctly.
		if ( is_array( $manifest ) ) {
			// Loop through the manifest array and enqueue the stylesheets.
			$new_version = empty ( $manifest['src/js/main.css']['file'] );

			// Newer vite versions use a CSS array within the main JS file.
			( $new_version )
				? $css = $manifest['src/js/main.js']['css'][0]
				: $css = $manifest['src/js/main.css']['file'];

		    wp_enqueue_style( 'main', get_template_directory_uri() . '/dist/' . $css );
		    wp_enqueue_script_module( 'main', get_template_directory_uri() . '/dist/' . $manifest['src/js/main.js']['file'], [], '', [ 'in_footer' => true ] );
		}
	}

	public function initialise_external_dependencies() {
		// Bail if ACF is not installed.
		if ( ! class_exists( 'acf' ) ) return;

        // Get the sections from the ACF flexible layout fields.
		$sections = get_field( 'sections' );

		if ( is_array( $sections ) ) {
			foreach ( $sections as $section ) {
				// If the section is a map, enqueue the Mapbox scripts.
				if ( in_array( $section['acf_fc_layout'], [ 'contact', 'contact_information' ], true ) ) {
					wp_enqueue_script( 'mapbox-js', 'https://api.mapbox.com/mapbox-gl-js/v3.5.2/mapbox-gl.js', null, '3.5.2', false );
					wp_enqueue_style( 'mapbox-styles', 'https://api.mapbox.com/mapbox-gl-js/v3.5.2/mapbox-gl.css', null, '3.5.2', false );
				}
			}
		}
	}

	public function remove_global_styles() {
		wp_dequeue_style( 'global-styles' );
	}

	public function remove_wp_block_library_css() {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
	}

	public function form_remove_enqueues() {
		// Stylized select (including user and post fields).
		wp_dequeue_script( 'select2' );
		wp_dequeue_style( 'select2' );

		// Time picker.
		wp_dequeue_script( 'acf-timepicker' );
		wp_dequeue_style( 'acf-timepicker' );

		// Color picker.
		wp_dequeue_script( 'wp-color-picker' );
		wp_dequeue_style( 'wp-color-picker' );
	}

	/**
	 * Initialise the class.
	 */
	public static function init() {
		new self();
	}
}
