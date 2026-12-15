<?php

namespace Tomorrow;

use Dotenv\Dotenv;
use Timber\Site;
use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) exit;

Timber::init();

Timber::$dirname = [ 'templates', 'views' ];

class TimberSite extends Site {
	public function __construct() {
		if ( file_exists( ABSPATH . '../.env' ) ) {
			$dotenv = Dotenv::createImmutable( ABSPATH . '..' );
			$dotenv->load();
		}

		add_action( 'after_setup_theme',			[ $this, 'theme_supports' ] );
		add_action( 'acf/init',						[ $this, 'acf_google_api_key' ] );
		add_filter( 'timber/context',				[ $this, 'add_to_context' ] );
		add_filter( 'timber/twig',					[ $this, 'add_to_twig' ] );
		add_filter( 'timber/twig/environment/options',	[ $this, 'update_twig_environment_options' ] );
		add_filter( 'upload_mimes',					[ $this, 'allow_unfiltered_uploads' ] );

		parent::__construct();
	}

	/**
	 * Add global context to Timber.
	 */
	public function add_to_context( $context ) {
		$context['main_menu']		= Timber::get_menu( 'Main Menu' );
		$context['secondary_menu']	= Timber::get_menu( 'Secondary Menu' );
		$context['footer_menu']		= Timber::get_menu( 'Footer Menu' );
		$context['site']			= $this;

		if ( class_exists( 'acf' ) ) $context['options'] = get_fields( 'options' );

		return $context;
	}

	public function theme_supports() {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_post_type_support( 'page', 'excerpt' );
		add_theme_support( 'menus' );
		add_theme_support( 'custom-logo' );
	}

	/**
	 * Register Google API key for ACF Maps via environment variable.
	 */
	public function acf_google_api_key() {
		if ( function_exists( 'acf_update_setting' ) && isset( $_ENV['GOOGLE_API_KEY'] ) ) {
			acf_update_setting( 'google_api_key', $_ENV['GOOGLE_API_KEY'] );
		}
	}

	public function allow_unfiltered_uploads( $mimes ) {
		$mimes['svg'] = 'image/svg+xml';

		return $mimes;
	}

	public function add_to_twig( $twig ) {
		$twig->addFilter( new \Twig\TwigFilter( 'random', function ( $array ) {
			return $array[ array_rand( $array ) ];
		} ) );

		$twig->addFilter( new \Twig\TwigFilter( 'separate_slash', function ( $text ) {
			return preg_replace( '/\//', ' / ', $text );
		} ) );

		$twig->addFilter( new \Twig\TwigFilter( 'theme', function ( $path ) {
			return get_template_directory_uri() . $path;
		} ) );

		return $twig;
	}

	/**
	 * @link https://twig.symfony.com/doc/2.x/api.html#environment-options
	 */
	public function update_twig_environment_options( $options ) {
		return $options;
	}
}
