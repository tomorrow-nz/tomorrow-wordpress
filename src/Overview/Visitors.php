<?php

namespace Tomorrow\WordPress\Overview;

use Tomorrow\WordPress\Overview\Analytics\Provider;
use Tomorrow\WordPress\Overview\Analytics\SiteKit;
use Tomorrow\WordPress\Overview\Analytics\Traffic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visitors by day, page views and the most viewed pages, from the first analytics source the site has connected.
 */
final class Visitors implements Panel {

	const CACHE = 'visitors';

	private const PROVIDERS = [ SiteKit::class ];

	private const DAYS = 28;

	private const KEPT = HOUR_IN_SECONDS;

	public function view(): string {
		return 'visitors';
	}

	public function data(): array {
		$provider = self::provider();

		if ( ! $provider ) {
			return [];
		}

		$kept = Cache::remember( self::CACHE, self::KEPT, fn (): array => $provider->traffic( self::DAYS )?->toArray() ?? [] );

		if ( ! $kept ) {
			return [];
		}

		$traffic = Traffic::fromArray( $kept );

		return [
			'graph'  => self::graph( $traffic, $provider ),
			'pages'  => $traffic->pages,
			'listed' => (bool) $traffic->pages,
			'days'   => self::DAYS,
			'source' => $provider->name(),
			'url'    => $provider->url(),
		];
	}

	private static function graph( Traffic $traffic, Provider $provider ): Graph {
		return new Graph(
			key: 'visitors',
			title: 'Visitors',
			icon: 'chart-area',
			total: $traffic->visitors,
			chart: new Chart( $traffic->daily( 'visitors' ) ),
			nouns: [ 'visitor', 'visitors' ],
			trend: $traffic->visitorTrend(),
			facts: [ [ 'label' => 'Page views', 'value' => $traffic->views, 'url' => '' ] ],
			link: $provider->name(),
			url: $provider->url(),
		);
	}

	private static function provider(): ?Provider {
		$providers = array_map( fn ( string $class ): Provider => new $class(), self::PROVIDERS );

		return array_find( $providers, fn ( Provider $provider ): bool => $provider->isConnected() && $provider->canView() );
	}
}
