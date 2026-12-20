<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\WordPress\Overview\Direction;
use Tomorrow\WordPress\Overview\Visitors;
use Tomorrow\WordPress\Tests\OverviewTestCase;
use WP_REST_Request;
use WP_REST_Response;

#[RunTestsInSeparateProcesses]
class OverviewVisitorsTest extends OverviewTestCase {

	private const TOTALS = [
		'rows' => [
			[
				'dimensionValues' => [ [ 'value' => 'date_range_1' ] ],
				'metricValues'    => [ [ 'value' => '900' ], [ 'value' => '2100' ] ],
			],
			[
				'dimensionValues' => [ [ 'value' => 'date_range_0' ] ],
				'metricValues'    => [ [ 'value' => '1200' ], [ 'value' => '3400' ] ],
			],
		],
	];

	private const PAGES = [
		'rows' => [
			[
				'dimensionValues' => [ [ 'value' => '/' ] ],
				'metricValues'    => [ [ 'value' => '1500' ] ],
			],
			[
				'dimensionValues' => [ [ 'value' => '/contact/' ] ],
				'metricValues'    => [ [ 'value' => '310' ] ],
			],
		],
	];

	private const DAYS = [
		'rows' => [
			[
				'dimensionValues' => [ [ 'value' => '20260308' ] ],
				'metricValues'    => [ [ 'value' => '40' ], [ 'value' => '95' ] ],
			],
		],
	];

	private array $asked = [];

	private int $status = 200;

	protected function setUp(): void {
		parent::setUp();

		require_once dirname( __DIR__ ) . '/stubs/rest.php';

		$this->asked        = [];
		$this->status       = 200;
		$this->capabilities = [ 'googlesitekit_view_dashboard' ];

		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'rest_do_request' )->alias( function ( WP_REST_Request $request ): WP_REST_Response {
			$this->asked[] = $request;

			$report = match ( $request->get_query_params()['dimensions'] ?? [] ) {
				[ 'pagePath' ] => self::PAGES,
				[ 'date' ]     => self::DAYS,
				default        => (object) self::TOTALS,
			};

			return new WP_REST_Response( $report, $this->status );
		} );
	}

	public function test_a_site_without_site_kit_has_no_visitors_panel(): void {
		$this->options['googlesitekit_analytics-4_settings'] = [ 'propertyID' => '123' ];

		$this->assertSame( [], new Visitors()->data() );
		$this->assertSame( [], $this->asked );
	}

	public function test_site_kit_without_an_analytics_property_has_no_visitors_panel(): void {
		define( 'GOOGLESITEKIT_VERSION', '1.194.0' );

		$this->assertSame( [], new Visitors()->data() );
		$this->assertSame( [], $this->asked );
	}

	public function test_someone_site_kit_would_not_show_its_dashboard_does_not_see_visitors(): void {
		$this->connect();
		$this->capabilities = [ 'manage_options' ];

		$this->assertSame( [], new Visitors()->data() );
		$this->assertSame( [], $this->asked );
	}

	public function test_visitors_and_views_are_set_beside_the_period_before(): void {
		$this->connect();

		$data = new Visitors()->data();

		$graph = $data['graph'];

		$this->assertSame( [ 1200, 1200, 900 ], [ $graph->total, $graph->trend->now, $graph->trend->before ] );
		$this->assertSame( Direction::Up, $graph->trend->direction() );
		$this->assertSame( [ [ 'label' => 'Page views', 'value' => 3400, 'url' => '' ] ], $graph->facts );
		$this->assertSame( [ '28 days', 'Google Analytics', true ], [ $graph->period(), $graph->link, $data['listed'] ] );
		$this->assertSame( [ [ 'path' => '/', 'views' => 1500 ], [ 'path' => '/contact/', 'views' => 310 ] ], $data['pages'] );
		$this->assertSame( [ 28, 'Google Analytics' ], [ $data['days'], $data['source'] ] );
	}

	public function test_it_asks_site_kit_for_the_last_28_whole_days_and_the_28_before(): void {
		$this->connect();

		new Visitors()->data();

		[ $totals, $pages, $daily ] = array_map( fn ( WP_REST_Request $request ): array => $request->get_query_params(), $this->asked );

		$this->assertSame( [ 'GET', '/google-site-kit/v1/modules/analytics-4/data/report' ], [ $this->asked[0]->method, $this->asked[0]->route ] );
		$this->assertSame( [ '2026-02-10', '2026-03-09', '2026-01-13', '2026-02-09' ], [ $totals['startDate'], $totals['endDate'], $totals['compareStartDate'], $totals['compareEndDate'] ] );
		$this->assertSame( [ 'totalUsers', 'screenPageViews' ], $totals['metrics'] );
		$this->assertSame( [ [ 'pagePath' ], 5 ], [ $pages['dimensions'], $pages['limit'] ] );
		$this->assertArrayNotHasKey( 'compareStartDate', $pages );
		$this->assertSame( [ [ 'date' ], '2026-02-10', '2026-03-09' ], [ $daily['dimensions'], $daily['startDate'], $daily['endDate'] ] );
	}

	public function test_every_day_of_the_period_is_charted_even_those_google_left_out(): void {
		$this->connect();

		$data = new Visitors()->data();
		$days = $data['graph']->chart->values;

		$this->assertCount( 28, $days );
		$this->assertSame( [ '2026-02-10', '2026-03-09' ], [ array_key_first( $days ), array_key_last( $days ) ] );
		$this->assertSame( [ 0, 40, 0 ], [ $days['2026-03-07'], $days['2026-03-08'], $days['2026-03-09'] ] );
	}

	public function test_the_numbers_are_kept_for_an_hour(): void {
		$this->connect();

		new Visitors()->data();
		new Visitors()->data();

		$this->assertSame( [ 'tomorrow_overview_visitors' => 3600 ], $this->kept );
		$this->assertCount( 3, $this->asked );
	}

	public function test_a_report_site_kit_refuses_leaves_the_panel_out_without_asking_again(): void {
		$this->connect();
		$this->status = 403;

		$this->assertSame( [], new Visitors()->data() );
		$this->assertSame( [], new Visitors()->data() );
		$this->assertCount( 1, $this->asked );
	}

	private function connect(): void {
		define( 'GOOGLESITEKIT_VERSION', '1.194.0' );

		$this->options['googlesitekit_analytics-4_settings'] = [ 'propertyID' => '123' ];
	}
}
