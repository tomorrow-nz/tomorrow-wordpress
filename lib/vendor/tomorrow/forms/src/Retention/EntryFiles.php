<?php

namespace Tomorrow\Forms\Retention;

use RuntimeException;
use Tomorrow\Forms\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The files a submission uploaded, recorded on its entry so they can be deleted with it when nothing else uses them.
 */
final class EntryFiles {

	const META = '_tomorrow_forms_uploads';

	const ATTACHMENT = 'attachment';

	const UNATTACHED = 0;

	const FILE_META = '_wp_attached_file';

	private const META_VALUE = 'meta_value';

	private const OPTION_VALUE = 'option_value';

	private const ANSWER_TYPES = [ 'file', 'image', 'gallery' ];

	private const REFERENCE_PREFIX = '_';

	private const UPLOAD_WINDOW = 3600;

	private const LISTINGS = [ 'ids=', 'include=', '"ids":', '"id":', '"mediaId":' ];

	private const LISTED = '/\b(?:ids|include)\s*=\s*["\']?(?:\d+\s*,\s*)*%1$d\b|"ids":\[(?:"?\d+"?\s*,\s*)*"?%1$d\b|"(?:id|mediaId)":"?%1$d\b/';

	/**
	 * Record the attachments this request's submission stored on the entry it created.
	 */
	public static function record( mixed $entry_id ): void {
		$submission = Forms::submission();

		if ( ! $submission?->uploads || $submission->entryId !== (int) $entry_id ) {
			return;
		}

		update_post_meta( (int) $entry_id, self::META, array_values( array_map( 'intval', $submission->uploads ) ) );
	}

	/**
	 * The attachments safe to delete with each entry, keyed by entry ID.
	 */
	public static function deletable( array $entry_ids ): array {
		$owners = [];

		foreach ( $entry_ids as $entry_id ) {
			foreach ( self::recorded( (int) $entry_id ) as $attachment_id ) {
				$owners[ $attachment_id ] = (int) $entry_id;
			}
		}

		$owners = array_filter( $owners, self::isOwnedBy( ... ), ARRAY_FILTER_USE_BOTH );

		if ( ! $owners ) {
			return [];
		}

		$shared    = self::referenced( array_keys( $owners ), [ ...array_map( 'intval', $entry_ids ), ...array_keys( $owners ) ] );
		$deletable = [];

		foreach ( array_diff_key( $owners, array_flip( $shared ) ) as $attachment_id => $entry_id ) {
			$deletable[ $entry_id ][] = $attachment_id;
		}

		return $deletable;
	}

	/**
	 * The attachments nothing saved points to, which is none of them when a lookup fails.
	 */
	public static function unused( array $attachment_ids ): array {
		$attachment_ids = array_values( array_filter( array_map( 'intval', $attachment_ids ) ) );

		if ( ! $attachment_ids ) {
			return [];
		}

		return array_values( array_diff( $attachment_ids, self::referenced( $attachment_ids, $attachment_ids ) ) );
	}

	private static function recorded( int $entry_id ): array {
		$recorded = get_post_meta( $entry_id, self::META, true );

		return is_array( $recorded ) ? array_filter( array_map( 'intval', $recorded ) ) : self::answered( $entry_id );
	}

	/**
	 * The files in the answers of an entry saved without a record of its uploads, as another forms plugin left them.
	 * Only one stored within the hour of the entry counts: an older file was picked from the library, not uploaded.
	 */
	private static function answered( int $entry_id ): array {
		$files = [];

		foreach ( (array) get_post_meta( $entry_id ) as $key => $values ) {
			if ( ! self::isUploadAnswer( (string) $key, $values[0] ?? null ) ) {
				continue;
			}

			$answer = (array) get_post_meta( $entry_id, substr( (string) $key, strlen( self::REFERENCE_PREFIX ) ), true );

			array_push( $files, ...array_map( 'intval', array_filter( $answer, is_numeric( ... ) ) ) );
		}

		$entry = $files ? get_post( $entry_id ) : null;

		return array_values( array_unique( array_filter( $files, fn( int $attachment_id ): bool => self::arrivedWith( $entry, $attachment_id ) ) ) );
	}

	/**
	 * ACF stores the key of an answer's field beside it, under the answer's own name with an underscore in front.
	 */
	private static function isUploadAnswer( string $key, mixed $reference ): bool {
		if ( ! str_starts_with( $key, self::REFERENCE_PREFIX ) || ! is_string( $reference ) || ! str_starts_with( $reference, 'field_' ) ) {
			return false;
		}

		$field = acf_get_field( $reference );

		return is_array( $field ) && in_array( $field['type'] ?? '', self::ANSWER_TYPES, true );
	}

	private static function arrivedWith( ?object $entry, int $attachment_id ): bool {
		$attachment = $attachment_id > 0 ? get_post( $attachment_id ) : null;

		if ( ! $entry || ! $attachment ) {
			return false;
		}

		return abs( self::storedAt( $entry ) - self::storedAt( $attachment ) ) <= self::UPLOAD_WINDOW;
	}

	private static function storedAt( object $post ): int {
		return (int) strtotime( "{$post->post_date_gmt} UTC" );
	}

	/**
	 * Uploads are stored unattached, so one attached to another post has been taken into use there.
	 */
	private static function isOwnedBy( int $entry_id, int $attachment_id ): bool {
		$attachment = get_post( $attachment_id );

		if ( ! $attachment || self::ATTACHMENT !== $attachment->post_type ) {
			return false;
		}

		return in_array( (int) $attachment->post_parent, [ self::UNATTACHED, $entry_id ], true );
	}

	/**
	 * Attachments any post, user or term meta or any option holds as its value or in a serialized list (as a string or a number), such as a featured image or a field on an options page.
	 */
	private static function referenced( array $attachment_ids, array $ignored_posts ): array {
		try {
			$values = [
				...self::storedValues( 'postmeta', self::META_VALUE, $attachment_ids, 'post_id', $ignored_posts ),
				...self::storedValues( 'usermeta', self::META_VALUE, $attachment_ids ),
				...self::storedValues( 'termmeta', self::META_VALUE, $attachment_ids ),
				...self::storedValues( 'options', self::OPTION_VALUE, $attachment_ids ),
			];
			$placed = array_filter( $attachment_ids, fn( int $attachment_id ): bool => self::isInContent( $attachment_id ) || self::isListed( $attachment_id ) || self::isLinked( $attachment_id, $ignored_posts ) );
		} catch ( RuntimeException ) {
			// A lookup that failed proves nothing, so every file is kept.
			return $attachment_ids;
		}

		return array_values( array_filter( $attachment_ids, fn( int $attachment_id ): bool => in_array( $attachment_id, $placed, true ) || self::isIn( $attachment_id, $values ) ) );
	}

	/**
	 * Whether any post's content shows the file, by its image class or its path, as a block or the editor inserts it.
	 */
	private static function isInContent( int $attachment_id ): bool {
		global $wpdb;

		$patterns = array_filter( [ "wp-image-{$attachment_id}", self::path( $attachment_id ) ] );
		$likes    = implode( ' OR ', array_fill( 0, count( $patterns ), 'post_content LIKE %s' ) );

		return (bool) self::found( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN (%s, %s) AND ( {$likes} ) LIMIT 1",
			self::ATTACHMENT,
			'revision',
			...array_map( fn( string $pattern ): string => '%' . $wpdb->esc_like( $pattern ) . '%', array_values( $patterns ) )
		) );
	}

	/**
	 * Whether any post's content names the file by its ID alone, as a gallery or playlist shortcode and a block's settings do.
	 */
	private static function isListed( int $attachment_id ): bool {
		global $wpdb;

		$likes    = implode( ' OR ', array_fill( 0, count( self::LISTINGS ), 'post_content LIKE %s' ) );
		$contents = self::found( $wpdb->prepare(
			"SELECT post_content FROM {$wpdb->posts} WHERE post_type NOT IN (%s, %s) AND post_content LIKE %s AND ( {$likes} )",
			self::ATTACHMENT,
			'revision',
			'%' . $wpdb->esc_like( (string) $attachment_id ) . '%',
			...array_map( fn( string $listing ): string => '%' . $wpdb->esc_like( $listing ) . '%', self::LISTINGS )
		) );

		return array_any( $contents, fn( mixed $content ): bool => 1 === preg_match( sprintf( self::LISTED, $attachment_id ), (string) $content ) );
	}

	/**
	 * Whether any meta or option holds the file's path, as a link or an editor field stores its address.
	 */
	private static function isLinked( int $attachment_id, array $ignored_posts ): bool {
		$path = self::path( $attachment_id );

		if ( '' === $path ) {
			return false;
		}

		return self::holds( 'postmeta', self::META_VALUE, $path, 'post_id', $ignored_posts )
			|| self::holds( 'usermeta', self::META_VALUE, $path )
			|| self::holds( 'termmeta', self::META_VALUE, $path )
			|| self::holds( 'options', self::OPTION_VALUE, $path );
	}

	/**
	 * The file's place in the uploads folder without its extension, which its resized copies share.
	 */
	private static function path( int $attachment_id ): string {
		return (string) preg_replace( '/\.[^.\/]+$/', '', (string) get_post_meta( $attachment_id, self::FILE_META, true ) );
	}

	private static function holds( string $table, string $column, string $path, string $owner_column = '', array $ignored = [] ): bool {
		global $wpdb;

		$skip = self::skipping( $owner_column, $ignored );

		return (bool) self::found( $wpdb->prepare(
			"SELECT 1 FROM {$wpdb->$table} WHERE {$skip}{$column} LIKE %s LIMIT 1",
			...[ ...$ignored, '%' . $wpdb->esc_like( $path ) . '%' ]
		) );
	}

	private static function skipping( string $owner_column, array $ignored ): string {
		return $ignored ? "{$owner_column} NOT IN (" . implode( ', ', array_fill( 0, count( $ignored ), '%d' ) ) . ') AND ' : '';
	}

	private static function storedValues( string $table, string $column, array $attachment_ids, string $owner_column = '', array $ignored = [] ): array {
		global $wpdb;

		$exact  = implode( ', ', array_fill( 0, count( $attachment_ids ), '%s' ) );
		$listed = implode( ' OR ', array_fill( 0, 2 * count( $attachment_ids ), "{$column} LIKE %s" ) );
		$skip   = self::skipping( $owner_column, $ignored );
		$quoted = array_map( fn( int $attachment_id ): string => '%' . $wpdb->esc_like( "\"{$attachment_id}\"" ) . '%', $attachment_ids );
		$whole  = array_map( fn( int $attachment_id ): string => '%' . $wpdb->esc_like( "i:{$attachment_id};" ) . '%', $attachment_ids );

		return self::found( $wpdb->prepare(
			"SELECT DISTINCT {$column} FROM {$wpdb->$table} WHERE {$skip}( {$column} IN ({$exact}) OR {$listed} )",
			...$ignored,
			...array_map( 'strval', $attachment_ids ),
			...$quoted,
			...$whole
		) );
	}

	/**
	 * The first column of a lookup, which throws when it failed: the database forgets an error on its next query.
	 */
	private static function found( string $query ): array {
		global $wpdb;

		$found = (array) $wpdb->get_col( $query );

		if ( '' !== (string) ( $wpdb->last_error ?? '' ) ) {
			throw new RuntimeException( $wpdb->last_error );
		}

		return $found;
	}

	private static function isIn( int $attachment_id, array $values ): bool {
		return array_any(
			$values,
			fn( mixed $value ): bool => (string) $attachment_id === (string) $value
				|| str_contains( (string) $value, "\"{$attachment_id}\"" )
				|| str_contains( (string) $value, "i:{$attachment_id};" )
		);
	}
}
