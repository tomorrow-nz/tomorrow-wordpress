<?php

namespace Tomorrow\WordPress\Overview\Analytics;

use Tomorrow\WordPress\Overview\Trend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visitors and page views over a period, with the pages viewed most.
 */
final readonly class Traffic {

	/**
	 * @param array<array{path: string, views: int}>          $pages
	 * @param array<string, array{visitors: int, views: int}> $days  By date, oldest first.
	 */
	public function __construct(
		public int $visitors = 0,
		public int $visitorsBefore = 0,
		public int $views = 0,
		public int $viewsBefore = 0,
		public array $pages = [],
		public array $days = [],
	) {}

	public static function fromArray( array $kept ): self {
		return new self(
			(int) ( $kept['visitors'] ?? 0 ),
			(int) ( $kept['visitorsBefore'] ?? 0 ),
			(int) ( $kept['views'] ?? 0 ),
			(int) ( $kept['viewsBefore'] ?? 0 ),
			(array) ( $kept['pages'] ?? [] ),
			(array) ( $kept['days'] ?? [] ),
		);
	}

	public function toArray(): array {
		return get_object_vars( $this );
	}

	/**
	 * @return array<string, int> One of the daily counts, by date.
	 */
	public function daily( string $count ): array {
		return array_map( fn ( array $day ): int => (int) ( $day[ $count ] ?? 0 ), $this->days );
	}

	public function visitorTrend(): Trend {
		return new Trend( $this->visitors, $this->visitorsBefore );
	}

	public function viewTrend(): Trend {
		return new Trend( $this->views, $this->viewsBefore );
	}
}
