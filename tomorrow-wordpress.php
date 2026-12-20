<?php
/**
 * Plugin Name: Tomorrow® WordPress
 * Description: Site-wide settings for websites built by Tomorrow Studio.
 * Version: 0.7.0
 * Author: Tomorrow Studio
 * Author URI: https://tomorrowstudio.co.nz
 * Requires at least: 6.8
 * Tested up to: 7.2
 * Requires PHP: 8.4
 * Update URI: https://github.com/tomorrow-nz/tomorrow-wordpress
 * License: GPL-2.0-or-later
 * Text Domain: tomorrow-wordpress
 */

use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/src/Autoloader.php';

Autoloader::register( 'Tomorrow\\WordPress\\', __DIR__ . '/src' );

Plugin::init();
