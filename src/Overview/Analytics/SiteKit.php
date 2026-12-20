<?php

namespace Tomorrow\WordPress\Overview\Analytics;

use DateTimeImmutable;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Analytics, read through Site Kit where that plugin is connected to a property. Site Kit holds the Google sign-in and decides who may see the numbers.
 */
final class SiteKit implements Provider {

	private const PLUGIN = 'GOOGLESITEKIT_VERSION';

	private const SETTINGS = 'googlesitekit_analytics-4_settings';

	private const CAPABILITY = 'googlesitekit_view_dashboard';

	private const DASHBOARD = 'admin.php?page=googlesitekit-dashboard';

	private const REPORT = '/google-site-kit/v1/modules/analytics-4/data/report';

	private const VISITORS = 'totalUsers';

	private const VIEWS = 'screenPageViews';

	private const PATH = 'pagePath';

	private const DATE = 'date';

	private const GOOGLE_DAY = 'Ymd';

	private const RANGE = '/^date_range_(\d+)$/';

	private const TOP = 5;

	private const DAY = 'Y-m-d';

	public function name(): string {
		return 'Google Analytics';
	}

	public function url(): string {
		return admin_url( self::DASHBOARD );
	}

	public function isConnected(): bool {
		return defined( self::PLUGIN ) && ! empty( ( (array) get_option( self::SETTINGS, [] ) )['propertyID'] );
	}

	public function canView(): bool {
		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Today is left out, as Google is still counting it.
	 */
	public function traffic( int $days ): ?Traffic {
		$end    = current_datetime()->modify( '-1 day' );
		$start  = $end->modify( '-' . ( $days - 1 ) . ' days' );
		$period = [
			'startDate' => $start->format( self::DAY ),
			'endDate'   => $end->format( self::DAY ),
		];

		$totals = self::ask( [ 'metrics' => [ self::VISITORS, self::VIEWS ], ...$period, ...self::before( $start, $days ) ] );
		$pages  = null === $totals ? null : self::ask( [ 'metrics' => [ self::VIEWS ], ...self::mostViewed(), ...$period ] );
		$daily  = null === $pages ? null : self::ask( [ 'metrics' => [ self::VISITORS, self::VIEWS ], 'dimensions' => [ self::DATE ], ...$period ] );

		if ( null === $daily ) {
			return null;
		}

		[ $now, $before ] = self::byRange( $totals ) + [ [], [] ];

		return new Traffic(
			(int) ( $now[0] ?? 0 ),
			(int) ( $before[0] ?? 0 ),
			(int) ( $now[1] ?? 0 ),
			(int) ( $before[1] ?? 0 ),
			array_map( self::page( ... ), (array) ( $pages['rows'] ?? [] ) ),
			self::byDay( $daily, $start, $days ),
		);
	}

	/**
	 * @return array<string, array{visitors: int, views: int}> Every day of the period, with nothing on the days Google left out.
	 */
	private static function byDay( array $report, DateTimeImmutable $start, int $days ): array {
		$found = [];

		foreach ( (array) ( $report['rows'] ?? [] ) as $row ) {
			$found[ (string) ( $row['dimensionValues'][0]['value'] ?? '' ) ] = array_column( (array) ( $row['metricValues'] ?? [] ), 'value' );
		}

		$counts = [];

		for ( $ahead = 0; $ahead < $days; $ahead++ ) {
			$day = $start->modify( "+{$ahead} days" );

			$counts[ $day->format( self::DAY ) ] = [
				'visitors' => (int) ( $found[ $day->format( self::GOOGLE_DAY ) ][0] ?? 0 ),
				'views'    => (int) ( $found[ $day->format( self::GOOGLE_DAY ) ][1] ?? 0 ),
			];
		}

		return $counts;
	}

	private static function mostViewed(): array {
		return [
			'dimensions' => [ self::PATH ],
			'orderby'    => [ [ 'metric' => [ 'metricName' => self::VIEWS ], 'desc' => true ] ],
			'limit'      => self::TOP,
		];
	}

	private static function before( DateTimeImmutable $start, int $days ): array {
		return [
			'compareStartDate' => $start->modify( "-{$days} days" )->format( self::DAY ),
			'compareEndDate'   => $start->modify( '-1 day' )->format( self::DAY ),
		];
	}

	/**
	 * The request Site Kit's own dashboard makes, so its permissions and its cache both apply.
	 */
	private static function ask( array $report ): ?array {
		$request = new WP_REST_Request( 'GET', self::REPORT );
		$request->set_query_params( $report );

		$response = rest_do_request( $request );

		if ( $response->is_error() ) {
			return null;
		}

		$answer = json_decode( (string) wp_json_encode( $response->get_data() ), true );

		return is_array( $answer ) ? $answer : null;
	}

	/**
	 * @return array<int, string[]> Each period's metric values, the current period first. Google names the period in a row's last dimension.
	 */
	private static function byRange( array $report ): array {
		$ranges = [];

		foreach ( (array) ( $report['rows'] ?? [] ) as $row ) {
			$dimensions = (array) ( $row['dimensionValues'] ?? [] );
			$named      = preg_match( self::RANGE, (string) ( end( $dimensions )['value'] ?? '' ), $range );

			$ranges[ $named ? (int) $range[1] : 0 ] = array_column( (array) ( $row['metricValues'] ?? [] ), 'value' );
		}

		ksort( $ranges );

		return $ranges;
	}

	private static function page( array $row ): array {
		return [
			'path'  => (string) ( $row['dimensionValues'][0]['value'] ?? '' ),
			'views' => (int) ( $row['metricValues'][0]['value'] ?? 0 ),
		];
	}
}
