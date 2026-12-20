<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\FormsLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many entries the site's forms have saved lately, and the newest few. Tomorrow Forms and Advanced Forms keep them the same way.
 */
final class Submissions implements Panel {

	const CACHE = 'entries';

	const TYPE = 'af_entry';

	private const STATUS = 'publish';

	private const FORM_META = 'entry_form';

	private const UNREAD_META = '_tomorrow_forms_unread';

	private const UNREAD_FILTER = 'entry_read=unread';

	private const ADVANCED_FORMS = 'AF';

	private const WEEK = 7;

	private const MONTH = 30;

	private const LATEST = 5;

	private const KEPT = 10 * MINUTE_IN_SECONDS;

	public function view(): string {
		return 'submissions';
	}

	public function data(): array {
		if ( ! self::hasSource() || ! self::canRead() ) {
			return [];
		}

		$counted = Cache::remember( self::CACHE, self::KEPT, self::count( ... ) );

		if ( ! $counted['total'] ) {
			return [];
		}

		$list = admin_url( 'edit.php?post_type=' . self::TYPE );

		$unread = $list . '&' . self::UNREAD_FILTER;

		return [
			'graph'      => self::graph( $counted, $list, $unread ),
			'unread'     => $counted['unread'],
			'latest'     => array_values( array_filter( array_map( self::describe( ... ), $counted['latest'] ) ) ),
			'url'        => $list,
			'unread_url' => $unread,
		];
	}

	private static function graph( array $counted, string $list, string $unread ): Graph {
		$facts = [
			[ 'label' => 'Last 7 days', 'value' => $counted['week'], 'url' => '' ],
			[ 'label' => 'Unread', 'value' => $counted['unread'], 'url' => $counted['unread'] ? $unread : '' ],
		];

		return new Graph(
			key: 'submissions',
			title: 'Form submissions',
			icon: 'feedback',
			total: $counted['month'],
			chart: new Chart( $counted['days'] ),
			nouns: [ 'submission', 'submissions' ],
			trend: new Trend( $counted['month'], $counted['month_before'] ),
			facts: array_values( array_filter( $facts, fn ( array $fact ): bool => null !== $fact['value'] ) ),
			link: 'All entries',
			url: $list,
		);
	}

	/**
	 * Only Tomorrow Forms marks entries unread, so beside Advanced Forms there is no unread count.
	 */
	private static function count(): array {
		$today = Period::today();
		$month = Period::start( $today, self::MONTH );

		return [
			...self::totals( Period::start( $today, self::WEEK ), $month, Period::start( $today, 2 * self::MONTH ) ),
			'unread' => FormsLibrary::isStarted() ? self::unread() : null,
			'days'   => Period::days( $today, self::MONTH, self::byDay( $month ) ),
			'latest' => self::latest(),
		];
	}

	private static function totals( string $week, string $month, string $month_before ): array {
		global $wpdb;

		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT COUNT(*) AS total,
				COALESCE(SUM(post_date >= %s), 0) AS week,
				COALESCE(SUM(post_date >= %s), 0) AS month,
				COALESCE(SUM(post_date >= %s AND post_date < %s), 0) AS month_before
			FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s",
			$week,
			$month,
			$month_before,
			$month,
			self::TYPE,
			self::STATUS
		), ARRAY_A );

		return array_map( intval( ... ), (array) $row ) + [ 'total' => 0, 'week' => 0, 'month' => 0, 'month_before' => 0 ];
	}

	/**
	 * @return array<string, int> Entries by date, for the days that had any.
	 */
	private static function byDay( string $since ): array {
		global $wpdb;

		$found = $wpdb->get_results( $wpdb->prepare(
			"SELECT DATE(post_date) AS day, COUNT(*) AS entries FROM {$wpdb->posts}
			WHERE post_type = %s AND post_status = %s AND post_date >= %s GROUP BY day",
			self::TYPE,
			self::STATUS,
			$since
		), ARRAY_A );

		return array_map( intval( ... ), array_column( (array) $found, 'entries', 'day' ) );
	}

	private static function latest(): array {
		global $wpdb;

		return array_map( intval( ... ), $wpdb->get_col( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s ORDER BY post_date DESC, ID DESC LIMIT %d",
			self::TYPE,
			self::STATUS,
			self::LATEST
		) ) );
	}

	private static function unread(): int {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(DISTINCT posts.ID) FROM {$wpdb->posts} posts
			INNER JOIN {$wpdb->postmeta} meta ON meta.post_id = posts.ID
			WHERE posts.post_type = %s AND posts.post_status = %s AND meta.meta_key = %s",
			self::TYPE,
			self::STATUS,
			self::UNREAD_META
		) );
	}

	private static function describe( int $entry_id ): ?array {
		$entry = get_post( $entry_id );

		if ( ! $entry || self::TYPE !== $entry->post_type ) {
			return null;
		}

		$answers = array_map( fn ( array $values ): mixed => $values[0] ?? '', (array) get_post_meta( $entry_id ) );

		return [
			'form'   => self::formTitle( (string) ( $answers[ self::FORM_META ] ?? '' ) ),
			'from'   => self::sender( $answers ),
			'url'    => (string) get_edit_post_link( $entry_id, 'raw' ),
			'time'   => (int) get_post_timestamp( $entry ),
			'unread' => ! empty( $answers[ self::UNREAD_META ] ),
		];
	}

	private static function formTitle( string $key ): string {
		$form = '' !== $key && function_exists( 'af_get_form' ) ? af_get_form( $key ) : null;

		return is_array( $form ) && ! empty( $form['title'] ) ? (string) $form['title'] : 'Form';
	}

	/**
	 * The first email address among an entry's answers, which is who most forms are from.
	 */
	private static function sender( array $answers ): string {
		$public = array_filter( $answers, fn ( mixed $value, string $name ): bool => ! str_starts_with( $name, '_' ) && is_string( $value ), ARRAY_FILTER_USE_BOTH );

		return (string) array_find( $public, fn ( string $value ): bool => (bool) is_email( $value ) );
	}

	private static function hasSource(): bool {
		return FormsLibrary::isStarted() || class_exists( self::ADVANCED_FORMS, false );
	}

	private static function canRead(): bool {
		$type = get_post_type_object( self::TYPE );

		return $type && $type->show_ui && current_user_can( $type->cap->edit_posts );
	}
}
