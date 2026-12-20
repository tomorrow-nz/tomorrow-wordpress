<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One of the charts at the top of the overview: a count over a period, how it compares with the period before, and each day of it.
 */
final readonly class Graph {

	/**
	 * @param array{string, string}                                  $nouns What is counted, as one and as many.
	 * @param array<array{label: string, value: int, url: string}> $facts Smaller counts set beside the total.
	 */
	public function __construct(
		public string $key,
		public string $title,
		public string $icon,
		public int $total,
		public Chart $chart,
		public array $nouns,
		public ?Trend $trend = null,
		public array $facts = [],
		public string $link = '',
		public string $url = '',
	) {}

	public function period(): string {
		return count( $this->chart->values ) . ' days';
	}
}
