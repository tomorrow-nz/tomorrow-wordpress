<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A count beside the same count for the period before it.
 */
final readonly class Trend {

	public function __construct(
		public int $now,
		public int $before,
	) {}

	public function direction(): Direction {
		return match ( $this->now <=> $this->before ) {
			1       => Direction::Up,
			-1      => Direction::Down,
			default => Direction::Level,
		};
	}

	/**
	 * The change as a share of the earlier count, or null when there was nothing to compare with.
	 */
	public function percent(): ?int {
		return $this->before > 0 ? (int) round( abs( $this->now - $this->before ) / $this->before * 100 ) : null;
	}

	public function label(): string {
		$direction = $this->direction();
		$percent   = $this->percent();

		return match ( true ) {
			Direction::Level === $direction => 'No change',
			null === $percent               => 'Up from none',
			default                         => "{$direction->arrow()} {$percent}%",
		};
	}

	/**
	 * The same comparison in words, for a screen reader and the tooltip.
	 */
	public function sentence( string $period ): string {
		return match ( $this->direction() ) {
			Direction::Up    => "Up from {$this->before} in the {$period} before",
			Direction::Down  => "Down from {$this->before} in the {$period} before",
			Direction::Level => "The same as the {$period} before",
		};
	}
}
