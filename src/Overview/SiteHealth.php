<?php

namespace Tomorrow\WordPress\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What WordPress's own Site Health screen last found, scored the way that screen scores it.
 */
final readonly class SiteHealth {

	private const RESULT = 'health-check-site-status-result';

	private const GOOD_FROM = 80;

	private const CRITICAL_WEIGHT = 1.5;

	private const RECOMMENDED_WEIGHT = 0.5;

	public function __construct(
		public int $good = 0,
		public int $recommended = 0,
		public int $critical = 0,
	) {}

	/**
	 * Null until someone has opened Site Health, which is when WordPress runs its checks.
	 */
	public static function latest(): ?self {
		$counts = json_decode( (string) get_transient( self::RESULT ), true );

		if ( ! is_array( $counts ) ) {
			return null;
		}

		return new self( (int) ( $counts['good'] ?? 0 ), (int) ( $counts['recommended'] ?? 0 ), (int) ( $counts['critical'] ?? 0 ) );
	}

	public function score(): int {
		$tests  = $this->good + $this->recommended + $this->critical * self::CRITICAL_WEIGHT;
		$failed = $this->recommended * self::RECOMMENDED_WEIGHT + $this->critical * self::CRITICAL_WEIGHT;

		return $tests > 0 ? 100 - (int) ceil( $failed / $tests * 100 ) : 0;
	}

	public function isGood(): bool {
		return 0 === $this->critical && $this->score() >= self::GOOD_FROM;
	}

	public function label(): string {
		return $this->isGood() ? 'Good' : 'Should be improved';
	}

	/**
	 * @return array<string, int> Each count by the name Site Health gives it, the most pressing first.
	 */
	public function counts(): array {
		return [
			'Critical'    => $this->critical,
			'Recommended' => $this->recommended,
			'Passed'      => $this->good,
		];
	}
}
