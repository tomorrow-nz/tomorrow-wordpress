<?php

namespace Tomorrow\WordPress\Features;

use enshrined\svgSanitize\Sanitizer;
use Tomorrow\WordPress\Autoloader;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'clean-svg-uploads',
	label: 'Clean SVG files as they are uploaded',
	description: 'Strips scripts out of SVG files, and refuses one it cannot read.',
	help: 'An SVG can carry scripts that run for anyone who opens it.',
	page: Page::Media,
	group: 'Uploads',
	default: true,
)]
final class CleanSvgUploads {

	private const EXTENSION = 'svg';

	private const MIME = 'image/svg+xml';

	private const REFUSED = 'This SVG could not be checked for unsafe code, so it was not uploaded. Export it again and retry.';

	#[Hook( 'wp_handle_upload_prefilter' )]
	#[Hook( 'wp_handle_sideload_prefilter' )]
	public function clean( array $file ): array {
		if ( ! self::isSvg( $file ) ) {
			return $file;
		}

		$clean = self::strip( (string) file_get_contents( $file['tmp_name'] ) );

		if ( null === $clean ) {
			$file['error'] = self::REFUSED;

			return $file;
		}

		file_put_contents( $file['tmp_name'], $clean );

		return $file;
	}

	private static function isSvg( array $file ): bool {
		$extension = strtolower( pathinfo( $file['name'] ?? '', PATHINFO_EXTENSION ) );

		return self::EXTENSION === $extension || self::MIME === ( $file['type'] ?? '' );
	}

	private static function strip( string $svg ): ?string {
		// Loaded on its own: the rest of lib/vendor stays out when the theme has its own Timber.
		if ( ! class_exists( Sanitizer::class ) ) {
			Autoloader::register( 'enshrined\\svgSanitize\\', Plugin::path( 'lib/vendor/enshrined/svg-sanitize/src' ) );
		}

		$sanitizer = new Sanitizer();
		$sanitizer->removeRemoteReferences( true );

		$clean = $sanitizer->sanitize( $svg );

		return $clean && str_contains( $clean, '<svg' ) ? $clean : null;
	}
}
