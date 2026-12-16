<?php

namespace Tomorrow\WordPress\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The files chosen on the Support tab, checked as images or PDFs and attached straight from PHP's upload folder.
 */
final class Screenshots {

	const LIMIT = 5;

	const MAX_BYTES = 10 * 1024 * KB_IN_BYTES;

	const TYPES = [ 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf' ];

	private array $files = [];

	public function __construct( array $upload ) {
		foreach ( (array) ( $upload['name'] ?? [] ) as $index => $name ) {
			if ( UPLOAD_ERR_NO_FILE === ( $upload['error'][ $index ] ?? UPLOAD_ERR_NO_FILE ) ) {
				continue;
			}

			$this->files[] = [
				'name'  => sanitize_file_name( (string) $name ),
				'path'  => (string) ( $upload['tmp_name'][ $index ] ?? '' ),
				'error' => (int) $upload['error'][ $index ],
				'size'  => (int) ( $upload['size'][ $index ] ?? 0 ),
			];
		}
	}

	public function errors(): array {
		if ( count( $this->files ) > self::LIMIT ) {
			return [ 'screenshots' => sprintf( 'Attach up to %d files.', self::LIMIT ) ];
		}

		$problems = array_filter( array_map( self::problem( ... ), $this->files ) );

		return $problems ? [ 'screenshots' => implode( ' ', $problems ) ] : [];
	}

	public function attachments(): array {
		return array_column( $this->files, 'path', 'name' );
	}

	private static function problem( array $file ): string {
		if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > self::MAX_BYTES ) {
			return "{$file['name']} is too big or did not upload.";
		}

		$type = wp_check_filetype_and_ext( $file['path'], $file['name'] )['type'] ?? false;

		return in_array( $type, self::TYPES, true ) ? '' : "{$file['name']} is not an image or PDF.";
	}
}
