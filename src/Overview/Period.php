<?php

namespace Tomorrow\WordPress\Overview;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A run of whole days that ends with today, in the site's own time.
 */
final class Period {

	private const DAY = 'Y-m-d';

	private const MOMENT = 'Y-m-d H:i:s';

	public static function today(): DateTimeImmutable {
		return current_datetime()->setTime( 0, 0 );
	}

	/**
	 * The first moment of the run, as the posts table keeps a date.
	 */
	public static function start( DateTimeImmutable $today, int $days ): string {
		return $today->modify( '-' . ( $days - 1 ) . ' days' )->format( self::MOMENT );
	}

	/**
	 * @param array<string, int> $counts Counts by date, for the days that had any.
	 *
	 * @return array<string, int> Every day of the run, oldest first, with the days that had none.
	 */
	public static function days( DateTimeImmutable $today, int $days, array $counts ): array {
		$filled = [];

		for ( $back = $days - 1; $back >= 0; $back-- ) {
			$day            = $today->modify( "-{$back} days" )->format( self::DAY );
			$filled[ $day ] = (int) ( $counts[ $day ] ?? 0 );
		}

		return $filled;
	}
}
