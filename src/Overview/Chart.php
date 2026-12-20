<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A count for each day of a period, worked out as the bars or the smooth line the overview draws, under a round number at the top of its scale.
 */
final readonly class Chart {

	const WIDTH = 600;

	const HEIGHT = 120;

	private const HEADROOM = 12;

	private const SMALLEST_SCALE = 2;

	private const READS_AS_A_LINE = 3;

	private const ROUND = [ 10, 12, 14, 16, 18, 20, 24, 28, 30, 36, 40, 50, 60, 70, 80, 90, 100 ];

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
	 * The top of the scale: the first round, even number at or above the busiest day, so the line halfway up is a whole number too.
	 */
	public function ceiling(): int {
		$peak = $this->peak();

		if ( $peak < self::ROUND[0] ) {
			return max( self::SMALLEST_SCALE, $peak + $peak % 2 );
		}

		$scale = 10 ** ( (int) floor( log10( $peak ) ) - 1 );

		return (int) array_find( array_map( fn ( int $round ): int => $round * $scale, self::ROUND ), fn ( int $round ): bool => $round >= $peak );
	}

	/**
	 * Mostly empty days, or never more than a couple on one, which a line would draw as spikes. Those are drawn as a bar for each day.
	 */
	public function isSparse(): bool {
		return 2 * count( array_filter( $this->values ) ) < count( $this->values ) || $this->peak() < self::READS_AS_A_LINE;
	}

	/**
	 * @return array<array{date: string, value: int, x: float, y: float}> Each day's place, as percentages from the left and the top: a point on the line, or the top of its bar.
	 */
	public function marks(): array {
		$across = $this->isSparse() ? $this->barCentres() : array_column( $this->points(), 0 );

		return array_map(
			fn ( array $point, float $x, string $date ): array => [
				'date'  => $date,
				'value' => $this->values[ $date ],
				'x'     => round( $x / self::WIDTH * 100, 2 ),
				'y'     => round( $point[1] / self::HEIGHT * 100, 2 ),
			],
			$this->points(),
			$across,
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
		$top    = $this->ceiling();
		$room   = self::HEIGHT - self::HEADROOM;

		return array_map(
			fn ( int $value, int $index ): array => [ $index / $last * self::WIDTH, self::HEIGHT - $value / $top * $room ],
			$values,
			array_keys( $values )
		);
	}

	/**
	 * @return float[]
	 */
	private function barCentres(): array {
		$days = count( $this->values );

		return array_map( fn ( int $index ): float => ( $index + 0.5 ) / $days * self::WIDTH, range( 0, $days - 1 ) );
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
