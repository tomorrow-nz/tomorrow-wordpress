<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pages and posts edited most recently, and those not yet published.
 */
final class Content implements Panel {

	const CACHE = 'content';

	private const CAPABILITY = 'edit_pages';

	private const WAITING = [
		'draft'   => 'Drafts',
		'pending' => 'Awaiting review',
		'future'  => 'Scheduled',
	];

	private const UNPUBLISHED = [
		'draft'   => 'Draft',
		'pending' => 'Awaiting review',
		'future'  => 'Scheduled',
		'private' => 'Private',
	];

	private const LISTED = [ 'publish', 'private', 'draft', 'pending', 'future' ];

	private const SKIPPED = [ 'attachment' ];

	private const RECENT = 5;

	private const KEPT = 10 * MINUTE_IN_SECONDS;

	private const LAST_EDITOR = '_edit_last';

	public function view(): string {
		return 'content';
	}

	public function data(): array {
		$types = self::types();

		if ( ! $types || ! current_user_can( self::CAPABILITY ) ) {
			return [];
		}

		$counted = Cache::remember( self::CACHE, self::KEPT, fn (): array => self::count( array_keys( $types ) ) );
		$recent  = array_values( array_filter( array_map( fn ( int $id ): ?array => self::describe( $id, $types ), $counted['recent'] ) ) );
		$waiting = self::waiting( $counted['waiting'], $types );

		return $recent || $waiting ? [ 'recent' => $recent, 'waiting' => $waiting ] : [];
	}

	/**
	 * @return array<string, string> The label of each post type the site shows visitors, by its name.
	 */
	private static function types(): array {
		$types = array_filter( get_post_types( [ 'public' => true ], 'objects' ), fn ( object $type ): bool => $type->show_ui && ! in_array( $type->name, self::SKIPPED, true ) );

		return array_map( fn ( object $type ): string => (string) $type->labels->name, $types );
	}

	private static function count( array $types ): array {
		return [
			'recent'  => self::recent( $types ),
			'waiting' => self::unpublished( $types ),
		];
	}

	private static function recent( array $types ): array {
		return array_map( intval( ... ), get_posts( [
			'post_type'      => $types,
			'post_status'    => self::LISTED,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => self::RECENT,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		] ) );
	}

	/**
	 * @return array<string, array<string, int>> Counts by post type, under each status that is not yet public.
	 */
	private static function unpublished( array $types ): array {
		global $wpdb;

		$marks = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare(
			"SELECT post_status, post_type, COUNT(*) AS posts FROM {$wpdb->posts}
			WHERE post_type IN ({$marks}) AND post_status IN (%s, %s, %s) GROUP BY post_status, post_type",
			...$types,
			...array_keys( self::WAITING )
		), ARRAY_A );

		$counts = [];

		foreach ( (array) $rows as $row ) {
			$counts[ $row['post_status'] ][ $row['post_type'] ] = (int) $row['posts'];
		}

		return $counts;
	}

	private static function describe( int $post_id, array $types ): ?array {
		$post = get_post( $post_id );

		if ( ! $post || ! isset( $types[ $post->post_type ] ) ) {
			return null;
		}

		$editor = get_userdata( (int) get_post_meta( $post_id, self::LAST_EDITOR, true ) );

		return [
			'title'  => '' === $post->post_title ? '(no title)' : $post->post_title,
			'url'    => current_user_can( 'edit_post', $post_id ) ? (string) get_edit_post_link( $post_id, 'raw' ) : '',
			'type'   => (string) get_post_type_object( $post->post_type )->labels->singular_name,
			'status' => self::UNPUBLISHED[ $post->post_status ] ?? '',
			'time'   => (int) get_post_timestamp( $post, 'modified' ),
			'editor' => $editor ? (string) $editor->display_name : '',
		];
	}

	private static function waiting( array $counts, array $types ): array {
		$waiting = [];

		foreach ( self::WAITING as $status => $label ) {
			foreach ( array_intersect_key( $counts[ $status ] ?? [], $types ) as $type => $count ) {
				$waiting[ $label ][] = [
					'label' => $types[ $type ],
					'count' => $count,
					'url'   => admin_url( "edit.php?post_status={$status}&post_type={$type}" ),
				];
			}
		}

		return $waiting;
	}
}
