<?php

namespace Tomorrow\Forms\Retention;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content that names an attachment by its ID alone, as a gallery or playlist shortcode and a block's settings do.
 */
final class Listings {

	const KEYS = [ 'ids', 'include', '"id"', '"mediaid"' ];

	private const WRITTEN = '/\b(?:ids|include)\s*=\s*["\']?\s*(?:\d+[\s,]+)*%1$d\b|"ids"\s*:\s*\[\s*(?:"?\d+"?\s*,\s*)*"?%1$d\b|"(?:id|mediaId)"\s*:\s*"?%1$d\b/i';

	private const SHORTCODE = '/\[[^\s\[\]]+\s([^\]]+)\]/';

	private const SHORTCODE_KEYS = [ 'ids', 'include' ];

	private const BLOCK_KEYS = [ 'ids', 'id', 'mediaId' ];

	/**
	 * Whether the content lists the attachment, as written or as WordPress reads its shortcodes and blocks.
	 */
	public static function has( string $content, int $attachment_id ): bool {
		return 1 === preg_match( sprintf( self::WRITTEN, $attachment_id ), $content )
			|| self::isInShortcode( $content, $attachment_id )
			|| self::isSetIn( (array) parse_blocks( $content ), $attachment_id );
	}

	private static function isInShortcode( string $content, int $attachment_id ): bool {
		preg_match_all( self::SHORTCODE, $content, $shortcodes );

		return array_any( $shortcodes[1], fn( string $text ): bool => self::isAmong( (array) shortcode_parse_atts( $text ), $attachment_id ) );
	}

	private static function isAmong( array $attributes, int $attachment_id ): bool {
		$listed = array_filter( array_intersect_key( $attributes, array_flip( self::SHORTCODE_KEYS ) ), is_string( ... ) );

		return in_array( $attachment_id, wp_parse_id_list( implode( ',', $listed ) ), true );
	}

	/**
	 * Whether a block's settings, or those of a block inside it, hold the attachment under a key that names a file.
	 */
	private static function isSetIn( array $settings, int $attachment_id ): bool {
		foreach ( $settings as $key => $value ) {
			$named = in_array( $key, self::BLOCK_KEYS, true ) ? array_filter( (array) $value, is_numeric( ... ) ) : [];

			if ( in_array( $attachment_id, array_map( 'intval', $named ), true ) ) {
				return true;
			}

			if ( is_array( $value ) && self::isSetIn( $value, $attachment_id ) ) {
				return true;
			}
		}

		return false;
	}
}
