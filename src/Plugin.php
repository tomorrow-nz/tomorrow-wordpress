<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	const FILE = 'tomorrow-wordpress.php';

	public static function init(): void {
		Features::init();
	}

	public static function path( string $file = '' ): string {
		return dirname( __DIR__ ) . '/' . $file;
	}
}
