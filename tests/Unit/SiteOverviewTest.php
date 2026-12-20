<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\SiteOverview;
use Tomorrow\WordPress\Features\TidyDashboard;
use Tomorrow\WordPress\Overview\Attention;
use Tomorrow\WordPress\Overview\Chart;
use Tomorrow\WordPress\Overview\Content;
use Tomorrow\WordPress\Overview\Direction;
use Tomorrow\WordPress\Overview\Overview;
use Tomorrow\WordPress\Overview\Trend;
use Tomorrow\WordPress\Tests\OverviewTestCase;

class SiteOverviewTest extends OverviewTestCase {

	private const TYPES = [
		'page'       => [ 'Pages', 'Page' ],
		'case_study' => [ 'Case studies', 'Case study' ],
		'attachment' => [ 'Media', 'Media' ],
		'hidden'     => [ 'Hidden', 'Hidden' ],
	];

	private const POSTS = [
		12 => [ 'About <b>us</b>', 'page', 'publish' ],
		15 => [ '', 'case_study', 'draft' ],
	];

	private const LOCKED = 15;

	private array $boxes = [];

	private array $removed = [];

	private array $styled = [];

	private array $asked = [];

	private int $updates = 0;

	private bool $closed = false;

	private string $email = 'client@example.nz';

	private array $hidden = [];

	protected function setUp(): void {
		parent::setUp();

		$this->boxes   = [];
		$this->removed = [];
		$this->styled  = [];
		$this->asked   = [];
		$this->updates = 0;
		$this->closed  = false;
		$this->email   = 'client@example.nz';
		$this->hidden  = [];

		$this->options['blog_public'] = '1';

		$GLOBALS['wpdb'] = $this->database();

		Functions\when( 'current_user_can' )->alias( fn ( string $capability, mixed ...$about ): bool => in_array( $capability, $this->capabilities, true ) && [ self::LOCKED ] !== $about );
		Functions\when( 'wp_get_current_user' )->alias( fn (): object => (object) [ 'user_login' => 'someone', 'user_email' => $this->email ] );
		Functions\when( 'wp_get_update_data' )->alias( fn (): array => [ 'counts' => [ 'total' => $this->updates ] ] );
		Functions\when( 'wp_get_environment_type' )->justReturn( 'production' );
		Functions\when( 'post_type_exists' )->justReturn( false );
		Functions\when( 'get_post_types' )->alias( fn (): array => array_map( $this->type( ... ), array_combine( array_keys( self::TYPES ), array_keys( self::TYPES ) ) ) );
		Functions\when( 'get_post_type_object' )->alias( $this->type( ... ) );
		Functions\when( 'get_posts' )->alias( function ( array $query ): array {
			$this->asked[] = $query;

			return array_keys( self::POSTS );
		} );
		Functions\when( 'get_post' )->alias( fn ( int $id ): ?object => isset( self::POSTS[ $id ] ) ? (object) array_combine( [ 'post_title', 'post_type', 'post_status' ], self::POSTS[ $id ] ) : null );
		Functions\when( 'get_post_meta' )->justReturn( '7' );
		Functions\when( 'get_userdata' )->justReturn( (object) [ 'display_name' => 'Mere' ] );
		Functions\when( 'get_edit_post_link' )->alias( fn ( int $id ): string => "https://example.nz/wp-admin/post.php?post={$id}&action=edit" );
		Functions\when( 'get_post_timestamp' )->justReturn( 1773100000 );
		Functions\when( 'wp_add_dashboard_widget' )->alias( function ( string $id, string $title, callable $render, mixed $control, mixed $args, string $column, string $priority ): void {
			$this->boxes[ $id ] = compact( 'title', 'column' );
		} );
		Functions\when( 'remove_meta_box' )->alias( function ( string $id ): void {
			$this->removed[] = $id;
		} );
		Functions\when( 'remove_action' )->justReturn( true );
		$load = function ( string $handle, string $url, array $needs, string $stamp ): void {
			$this->styled[] = [ basename( $url ), $stamp ];
		};

		Functions\when( 'wp_enqueue_style' )->alias( $load );
		Functions\when( 'wp_enqueue_script' )->alias( $load );
		Functions\when( 'postbox_classes' )->alias( fn (): string => $this->closed ? 'closed' : '' );
		Functions\when( 'get_hidden_meta_boxes' )->alias( fn (): array => $this->hidden );
	}

	public function test_it_is_off_until_someone_switches_it_on(): void {
		$this->assertFalse( Features::isEnabled( Features::find( 'site-overview' ) ) );
	}

	public function test_an_editor_gets_the_box_in_a_row_of_its_own_above_the_columns(): void {
		$this->capabilities = [ 'edit_pages' ];

		$html = $this->printed();

		$this->assertSame( [ 'tomorrow_site_overview' ], array_keys( $this->boxes ) );
		$this->assertSame( [ 'Site overview', 'wide' ], [ $this->boxes[ Overview::ID ]['title'], $this->boxes[ Overview::ID ]['column'] ] );
		$this->assertStringStartsWith( '<div class="tomorrow-overview-row">', $html );
		$this->assertStringContainsString( '<div id="tomorrow_site_overview" class="postbox ">', $html );
		$this->assertStringContainsString( 'class="handlediv" aria-expanded="true"', $html );
	}

	public function test_the_box_stays_collapsed_or_hidden_as_the_person_left_it(): void {
		$this->capabilities = [ 'edit_pages' ];
		$this->closed       = true;
		$this->hidden       = [ Overview::ID ];

		$html = $this->printed();

		$this->assertStringContainsString( 'class="postbox closed hide-if-js"', $html );
		$this->assertStringContainsString( 'aria-expanded="false"', $html );
	}

	public function test_an_order_saved_while_the_box_sat_in_a_column_does_not_print_it_twice(): void {
		$saved = [ 'normal' => 'dashboard_right_now,tomorrow_site_overview,dashboard_activity', 'side' => '' ];

		$this->assertSame( [ 'normal' => 'dashboard_right_now,dashboard_activity', 'side' => '' ], new SiteOverview()->keepOutOfColumns( $saved ) );
		$this->assertFalse( new SiteOverview()->keepOutOfColumns( false ) );
	}

	public function test_someone_with_nothing_to_see_gets_no_empty_box(): void {
		$this->capabilities = [ 'read', 'upload_files' ];

		$this->assertSame( '', $this->printed() );
		$this->assertSame( [], $this->boxes );
	}

	public function test_tidying_the_dashboard_leaves_the_overview_in_place(): void {
		$this->capabilities = [ 'edit_pages' ];

		new SiteOverview()->addBox();
		new TidyDashboard()->removeBoxes();

		$this->assertNotContains( Overview::ID, $this->removed );
		$this->assertContains( 'dashboard_quick_press', $this->removed );
	}

	public function test_its_styles_and_script_load_on_the_dashboard_alone(): void {
		new SiteOverview()->style( 'index.php' );
		new SiteOverview()->style( 'edit.php' );

		$assets = dirname( __DIR__, 2 ) . '/assets';

		$this->assertSame( [ [ 'overview.css', (string) filemtime( "{$assets}/overview.css" ) ], [ 'overview.js', (string) filemtime( "{$assets}/overview.js" ) ] ], $this->styled );
	}

	public function test_saving_or_deleting_a_post_counts_again(): void {
		$this->transients = [
			'tomorrow_overview_submissions' => [ 'total' => 1 ],
			'tomorrow_overview_content'     => [ 'recent' => [] ],
			'tomorrow_overview_visitors'    => [ 'visitors' => 1 ],
		];

		new SiteOverview()->recount();

		$this->assertSame( [ 'tomorrow_overview_visitors' ], array_keys( $this->transients ) );
	}

	public function test_recent_edits_cover_the_post_types_visitors_see(): void {
		$this->capabilities = [ 'edit_pages', 'edit_post' ];

		$recent = new Content()->data()['recent'];

		$this->assertSame( [ 'page', 'case_study' ], $this->asked[0]['post_type'] );
		$this->assertSame( [ 'modified', 5, true ], [ $this->asked[0]['orderby'], $this->asked[0]['posts_per_page'], $this->asked[0]['no_found_rows'] ] );
		$this->assertSame( [ 'About <b>us</b>', 'Page', '', 'Mere' ], [ $recent[0]['title'], $recent[0]['type'], $recent[0]['status'], $recent[0]['editor'] ] );
		$this->assertSame( 'https://example.nz/wp-admin/post.php?post=12&action=edit', $recent[0]['url'] );
	}

	public function test_a_post_someone_may_not_edit_is_listed_without_a_link(): void {
		$this->capabilities = [ 'edit_pages', 'edit_post' ];

		$recent = new Content()->data()['recent'];

		$this->assertSame( [ '(no title)', 'Draft', '' ], [ $recent[1]['title'], $recent[1]['status'], $recent[1]['url'] ] );
		$this->assertNotSame( '', $recent[0]['url'] );
	}

	public function test_unpublished_posts_are_counted_by_status_and_link_to_their_list(): void {
		$this->capabilities = [ 'edit_pages' ];

		$waiting = new Content()->data()['waiting'];

		$this->assertSame( [ 'Drafts', 'Scheduled' ], array_keys( $waiting ) );
		$this->assertSame( [ [ 'label' => 'Pages', 'count' => 2, 'url' => 'https://example.nz/wp-admin/edit.php?post_status=draft&post_type=page' ] ], $waiting['Drafts'] );
		$this->assertSame( [ 'page', 'case_study', 'draft', 'pending', 'future' ], $GLOBALS['wpdb']->asked );
	}

	public function test_content_is_counted_once_in_ten_minutes_and_not_for_an_author(): void {
		$this->capabilities = [ 'edit_pages' ];

		new Content()->data();
		new Content()->data();

		$this->capabilities = [ 'edit_posts' ];

		$this->assertSame( [], new Content()->data() );
		$this->assertCount( 1, $this->asked );
		$this->assertSame( [ 'tomorrow_overview_content' => 600 ], $this->kept );
	}

	public function test_waiting_updates_are_raised_with_the_studio(): void {
		$this->email   = 'Someone@TomorrowStudio.co.nz';
		$this->updates = 1;
		$this->assertSame( '1 update is waiting to be installed.', new Attention()->data()['items'][0]['text'] );

		$this->updates = 4;
		$this->assertSame( [ '4 updates are waiting to be installed.', 'https://example.nz/wp-admin/update-core.php' ], [ new Attention()->data()['items'][0]['text'], new Attention()->data()['items'][0]['url'] ] );
	}

	public function test_a_client_is_not_asked_to_install_updates(): void {
		$this->updates = 4;

		$this->assertSame( [], new Attention()->data() );

		$this->email = 'someone@nottomorrowstudio.co.nz.example';

		$this->assertSame( [], new Attention()->data() );
	}

	public function test_a_site_can_say_who_else_is_the_studio(): void {
		$this->updates = 4;

		Filters\expectApplied( 'tomorrow_wordpress_studio_member' )->once()->with( false, \Mockery::type( 'object' ) )->andReturn( true );

		$this->assertCount( 1, new Attention()->data()['items'] );
	}

	public function test_a_live_site_hidden_from_search_engines_is_raised_with_an_administrator(): void {
		$this->options['blog_public'] = '0';

		$this->assertSame( [], new Attention()->data() );

		$this->capabilities = [ 'manage_options' ];

		$this->assertSame( 'Search engines are being asked not to list this site.', new Attention()->data()['items'][0]['text'] );
	}

	public function test_a_test_site_hidden_from_search_engines_is_nothing_to_act_on(): void {
		$this->options['blog_public'] = '0';
		$this->capabilities           = [ 'manage_options' ];

		Functions\when( 'home_url' )->justReturn( 'https://example.tmrw.nz' );

		$this->assertSame( [], new Attention()->data() );
	}

	public function test_a_count_is_compared_with_the_period_before(): void {
		$this->assertSame( [ Direction::Up, '↑ 50%', 'Up from 4 in the 7 days before' ], $this->read( new Trend( 6, 4 ) ) );
		$this->assertSame( [ Direction::Down, '↓ 25%', 'Down from 8 in the 7 days before' ], $this->read( new Trend( 6, 8 ) ) );
		$this->assertSame( [ Direction::Level, 'No change', 'The same as the 7 days before' ], $this->read( new Trend( 3, 3 ) ) );
		$this->assertSame( [ Direction::Up, 'Up from none', 'Up from 0 in the 7 days before' ], $this->read( new Trend( 2, 0 ) ) );
		$this->assertSame( 'No change', new Trend( 0, 0 )->label() );
	}

	public function test_everything_printed_is_escaped(): void {
		$this->capabilities = [ 'edit_pages' ];
		$this->updates      = 2;
		$this->email        = 'someone@tomorrowstudio.co.nz';

		$html = $this->rendered();

		$this->assertStringContainsString( 'About &lt;b&gt;us&lt;/b&gt;', $html );
		$this->assertStringNotContainsString( '<b>us</b>', $html );
		$this->assertStringContainsString( 'tomorrow-overview__panel--attention', $html );
		$this->assertStringContainsString( 'tomorrow-overview__panel--content', $html );
		$this->assertStringNotContainsString( 'tomorrow-overview__panel--submissions', $html );
		$this->assertStringNotContainsString( 'tomorrow-overview__panel--visitors', $html );
	}

	public function test_the_shortcuts_are_the_screens_the_person_may_open(): void {
		$this->capabilities = [ 'edit_pages' ];

		$editor = $this->rendered();

		$this->capabilities = [ 'edit_pages', 'upload_files', 'edit_theme_options', 'manage_options' ];

		$administrator = $this->rendered();

		$this->assertStringContainsString( 'Add a page', $editor );
		$this->assertStringNotContainsString( 'Menus', $editor );
		$this->assertStringContainsString( 'nav-menus.php', $administrator );
	}

	public function test_the_studios_mark_links_an_administrator_to_the_support_tab(): void {
		$this->capabilities = [ 'edit_pages' ];

		$editor = $this->rendered();

		$this->capabilities = [ 'edit_pages', 'manage_options' ];

		$administrator = $this->rendered();

		$this->assertStringContainsString( 'role="img" aria-label="Tomorrow"', $editor );
		$this->assertStringNotContainsString( 'tab=support', $editor );
		$this->assertStringContainsString( 'options-general.php?page=tomorrow-wordpress&tab=support" title="Get help from Tomorrow"', $administrator );
	}

	public function test_a_busy_month_is_drawn_as_a_line_that_stays_between_its_days(): void {
		$chart = new Chart( [ '2026-03-01' => 0, '2026-03-02' => 2, '2026-03-03' => 0, '2026-03-04' => 1, '2026-03-05' => 1, '2026-03-06' => 4 ] );

		preg_match_all( '/[\d.]+,([\d.]+)/', $chart->line(), $drawn );

		$this->assertFalse( $chart->isSparse() );
		$this->assertSame( [ 4, 8 ], [ $chart->peak(), $chart->total() ] );
		$this->assertStringStartsWith( 'M0,120C', $chart->line() );
		$this->assertStringEndsWith( '600,12', $chart->line() );
		$this->assertStringEndsWith( 'L600,120 L0,120 Z', $chart->area() );
		$this->assertSame( [ 12.0, 120.0 ], [ (float) min( $drawn[1] ), (float) max( $drawn[1] ) ] );
		$this->assertSame( [ 'date' => '2026-03-06', 'value' => 4, 'x' => 100.0, 'y' => 10.0 ], $chart->marks()[5] );
	}

	public function test_a_quiet_month_is_marked_by_its_days_instead_of_a_line(): void {
		$quiet = new Chart( [ '2026-03-01' => 0, '2026-03-02' => 1, '2026-03-03' => 0, '2026-03-04' => 1, '2026-03-05' => 0 ] );

		$html = $this->drawn( $quiet );

		$this->assertTrue( $quiet->isSparse() );
		$this->assertSame( 2, substr_count( $html, 'tomorrow-chart__dot' ) );
		$this->assertStringNotContainsString( '<svg', $html );
		$this->assertStringContainsString( '2 submissions over 5 days, with 1 on the busiest day. Days with none are left out.', $html );
		$this->assertSame( 2, substr_count( $html, '<th scope="row">' ) );
	}

	public function test_a_chart_can_be_read_by_keyboard_and_screen_reader(): void {
		$html = $this->drawn( new Chart( [ '2026-03-01' => 3, '2026-03-02' => 2, '2026-03-03' => 0, '2026-03-04' => 1, '2026-03-05' => 5 ] ) );

		$this->assertStringContainsString( 'tabindex="0" role="group" aria-label="11 submissions over 5 days, with 5 on the busiest day. Use the left and right arrow keys to read each day."', $html );
		$this->assertStringContainsString( '<svg viewBox="0 0 600 120" preserveAspectRatio="none" aria-hidden="true"', $html );
		$this->assertStringContainsString( 'fill="url(#tomorrow-chart-submissions)"', $html );
		$this->assertSame( 4, substr_count( $html, '<th scope="row">' ) );
	}

	private function drawn( Chart $chart ): string {
		$view  = 'submissions';
		$nouns = [ 'submission', 'submissions' ];

		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );

		ob_start();
		require dirname( __DIR__, 2 ) . '/views/overview/chart.php';

		return (string) ob_get_clean();
	}

	private function read( Trend $trend ): array {
		return [ $trend->direction(), $trend->label(), $trend->sentence( '7 days' ) ];
	}

	private function rendered(): string {
		ob_start();
		Overview::render( Overview::panels(), 'dashboard' );

		return (string) ob_get_clean();
	}

	private function printed(): string {
		$feature = new SiteOverview();

		ob_start();
		$feature->addBox();
		$feature->printRow();

		return (string) ob_get_clean();
	}

	private function type( string $name ): object {
		return (object) [
			'name'    => $name,
			'show_ui' => 'hidden' !== $name,
			'labels'  => (object) [ 'name' => self::TYPES[ $name ][0], 'singular_name' => self::TYPES[ $name ][1] ],
		];
	}

	private function database(): object {
		return new class() {

			public string $posts = 'wp_posts';

			public array $asked = [];

			public function prepare( string $sql, string ...$values ): string {
				$this->asked = $values;

				return $sql;
			}

			public function get_results( string $query ): array {
				return [
					[ 'post_status' => 'draft', 'post_type' => 'page', 'posts' => '2' ],
					[ 'post_status' => 'future', 'post_type' => 'case_study', 'posts' => '1' ],
					[ 'post_status' => 'draft', 'post_type' => 'gone', 'posts' => '9' ],
				];
			}
		};
	}
}
