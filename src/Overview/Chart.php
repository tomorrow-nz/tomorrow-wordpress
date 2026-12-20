<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A count for each day of a period, worked out as the points and the smooth line the overview draws through them.
 */
final readonly class Chart {

	const WIDTH = 600;

	const HEIGHT = 120;

	private const HEADROOM = 12;

	private const BUSY_DAYS = 4;

	private const THIRD = 1 / 3;

	/**
	 * @param array<string, int> $values Counts by date, oldest first.
	 */
	public function __construct(
		public array $values,
	) {}

	public function peak(): int {
		return max( [ 0, ...array_values( $this->values ) ] );
	}

	public function total(): int {
		return array_sum( $this->values );
	}

	/**
	 * Too few days with anything on them for a line to say more than the days themselves.
	 */
	public function isSparse(): bool {
		return count( array_filter( $this->values ) ) < self::BUSY_DAYS;
	}

	/**
	 * @return array<array{date: string, value: int, x: float, y: float}> Each day's place, as percentages from the left and the top.
	 */
	public function marks(): array {
		return array_map(
			fn ( array $point, string $date ): array => [
				'date'  => $date,
				'value' => $this->values[ $date ],
				'x'     => round( $point[0] / self::WIDTH * 100, 2 ),
				'y'     => round( $point[1] / self::HEIGHT * 100, 2 ),
			],
			$this->points(),
			array_keys( $this->values )
		);
	}

	/**
	 * The line as an SVG path: a curve between each pair of days that never dips or peaks beyond them.
	 */
	public function line(): string {
		$points = $this->points();

		if ( count( $points ) < 2 ) {
			return '';
		}

		$slopes = self::slopes( $points );
		$step   = ( $points[1][0] - $points[0][0] ) * self::THIRD;
		$path   = sprintf( 'M%s,%s', ...self::rounded( $points[0] ) );

		foreach ( array_slice( $points, 1, null, true ) as $index => $point ) {
			$before = $points[ $index - 1 ];

			$path .= sprintf(
				'C%s,%s %s,%s %s,%s',
				...self::rounded( [ $before[0] + $step, $before[1] + $slopes[ $index - 1 ] * $step ] ),
				...self::rounded( [ $point[0] - $step, $point[1] - $slopes[ $index ] * $step ] ),
				...self::rounded( $point )
			);
		}

		return $path;
	}

	/**
	 * The line closed along the bottom, for the fill beneath it.
	 */
	public function area(): string {
		$line = $this->line();

		return '' === $line ? '' : sprintf( '%sL%d,%d L0,%d Z', $line, self::WIDTH, self::HEIGHT, self::HEIGHT );
	}

	/**
	 * @return array<array{float, float}>
	 */
	private function points(): array {
		$values = array_values( $this->values );
		$last   = max( 1, count( $values ) - 1 );
		$peak   = max( 1, $this->peak() );
		$room   = self::HEIGHT - self::HEADROOM;

		return array_map(
			fn ( int $value, int $index ): array => [ $index / $last * self::WIDTH, self::HEIGHT - $value / $peak * $room ],
			$values,
			array_keys( $values )
		);
	}

	/**
	 * The slope of the curve at each point: flat at a peak or a dip, else the harmonic mean of the slopes either side.
	 */
	private static function slopes( array $points ): array {
		$width = $points[1][0] - $points[0][0];
		$rises = [];

		foreach ( array_slice( $points, 1, null, true ) as $index => $point ) {
			$rises[] = ( $point[1] - $points[ $index - 1 ][1] ) / $width;
		}

		$slopes = [ $rises[0] ];

		foreach ( array_slice( $rises, 1 ) as $index => $rise ) {
			$before   = $rises[ $index ];
			$slopes[] = $before * $rise <= 0 ? 0.0 : 2 * $before * $rise / ( $before + $rise );
		}

		return [ ...$slopes, end( $rises ) ];
	}

	private static function rounded( array $point ): array {
		return [ round( $point[0], 1 ), round( $point[1], 1 ) ];
	}
}
