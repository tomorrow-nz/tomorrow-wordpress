<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\SiteOverview;
use Tomorrow\WordPress\Features\TidyDashboard;
use Tomorrow\WordPress\Overview\Chart;
use Tomorrow\WordPress\Overview\Content;
use Tomorrow\WordPress\Overview\Direction;
use Tomorrow\WordPress\Overview\Graph;
use Tomorrow\WordPress\Overview\Health;
use Tomorrow\WordPress\Overview\NewMenu;
use Tomorrow\WordPress\Overview\Overview;
use Tomorrow\WordPress\Overview\SiteHealth;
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

	private array $userMeta = [];

	private int $comments = 0;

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

		$this->userMeta = [];
		$this->comments = 0;

		$this->options['blog_public'] = '1';

		$GLOBALS['wpdb'] = $this->database();
		$GLOBALS['menu'] = [ [ 'Pages', 'edit_pages', 'edit.php?post_type=page' ], [ 'Case studies', 'edit_pages', 'edit.php?post_type=case_study' ] ];

		$GLOBALS['wp_meta_boxes'] = [
			'dashboard' => [
				'normal' => [ 'core' => [ 'dashboard_right_now' => [], 'dashboard_site_health' => false ] ],
				'side'   => [ 'core' => [ 'dashboard_primary' => [] ] ],
				'wide'   => [ 'high' => [ Overview::ID => [] ] ],
			],
		];

		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'get_user_meta' )->alias( fn ( int $user, string $key ): mixed => $this->userMeta[ $key ] ?? '' );
		Functions\when( 'update_user_meta' )->alias( function ( int $user, string $key, mixed $value ): bool {
			$this->userMeta[ $key ] = $value;

			return true;
		} );
		Functions\when( 'check_ajax_referer' )->justReturn( 1 );
		Functions\when( 'wp_count_comments' )->alias( fn (): object => (object) [ 'moderated' => $this->comments ] );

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

	public function test_it_is_on_until_someone_switches_it_off(): void {
		$this->assertTrue( Features::isEnabled( Features::find( 'site-overview' ) ) );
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
			'tomorrow_overview_entries'  => [ 'total' => 1 ],
			'tomorrow_overview_edits'    => [ 'recent' => [] ],
			'tomorrow_overview_visitors' => [ 'visitors' => 1 ],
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
		$this->assertSame( [ 'tomorrow_overview_edits' => 600 ], $this->kept );
	}

	public function test_waiting_updates_are_raised_with_the_studio(): void {
		$this->email   = 'Someone@TomorrowStudio.co.nz';
		$this->updates = 1;
		$this->assertSame( '1 update is waiting to be installed.', new Health()->data()['items'][0]['text'] );

		$this->updates = 4;
		$this->assertSame( [ '4 updates are waiting to be installed.', 'https://example.nz/wp-admin/update-core.php' ], [ new Health()->data()['items'][0]['text'], new Health()->data()['items'][0]['url'] ] );
	}

	public function test_a_client_is_not_asked_to_install_updates(): void {
		$this->updates = 4;

		$this->assertSame( [], new Health()->data() );

		$this->email = 'someone@nottomorrowstudio.co.nz.example';

		$this->assertSame( [], new Health()->data() );
	}

	public function test_a_site_can_say_who_else_is_the_studio(): void {
		$this->updates = 4;

		Filters\expectApplied( 'tomorrow_wordpress_studio_member' )->once()->with( false, \Mockery::type( 'object' ) )->andReturn( true );

		$this->assertCount( 1, new Health()->data()['items'] );
	}

	public function test_a_live_site_hidden_from_search_engines_is_raised_with_an_administrator(): void {
		$this->options['blog_public'] = '0';

		$this->assertSame( [], new Health()->data() );

		$this->capabilities = [ 'manage_options' ];

		$this->assertSame( 'Search engines are being asked not to list this site.', new Health()->data()['items'][0]['text'] );
	}

	public function test_a_test_site_hidden_from_search_engines_is_nothing_to_act_on(): void {
		$this->options['blog_public'] = '0';
		$this->capabilities           = [ 'manage_options' ];

		Functions\when( 'home_url' )->justReturn( 'https://example.tmrw.nz' );

		$this->assertSame( [], new Health()->data()['items'] );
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
		$this->assertStringContainsString( '<h3>Example &amp; Co</h3>', $html );
		$this->assertStringNotContainsString( '<b>us</b>', $html );
		$this->assertStringContainsString( 'tomorrow-overview__panel--health', $html );
		$this->assertStringContainsString( 'tomorrow-overview__panel--content', $html );
		$this->assertStringNotContainsString( 'tomorrow-overview__panel--submissions', $html );
		$this->assertStringNotContainsString( 'tomorrow-overview__panel--visitors', $html );
	}

	public function test_the_shortcuts_are_the_screens_the_person_may_open(): void {
		$this->capabilities = [ 'edit_pages' ];

		$editor = $this->rendered();

		$this->capabilities = [ 'edit_pages', 'upload_files', 'edit_theme_options', 'manage_options' ];

		$administrator = $this->rendered();

		$this->assertStringContainsString( 'View the site', $editor );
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

	public function test_a_quiet_month_is_drawn_as_a_bar_for_each_day_instead_of_a_line(): void {
		$quiet = new Chart( [ '2026-03-01' => 0, '2026-03-02' => 1, '2026-03-03' => 0, '2026-03-04' => 1, '2026-03-05' => 0 ] );

		$html = $this->drawn( $quiet );

		$this->assertTrue( $quiet->isSparse() );
		$this->assertSame( [ 5, 3 ], [ substr_count( $html, 'class="tomorrow-chart__bar ' ), substr_count( $html, 'is-empty' ) ] );
		$this->assertStringContainsString( '--share: 0.5; --day: 1', $html );
		$this->assertSame( [ 30.0, 55.0 ], [ $quiet->marks()[1]['x'], $quiet->marks()[1]['y'] ] );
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

	public function test_days_with_only_one_or_two_are_bars_however_many_there_are(): void {
		$this->assertTrue( new Chart( [ '2026-03-01' => 2, '2026-03-02' => 1, '2026-03-03' => 2, '2026-03-04' => 1 ] )->isSparse() );
	}

	public function test_the_scale_tops_out_at_a_round_number_that_halves_evenly(): void {
		$tops = array_map( fn ( int $peak ): int => new Chart( [ '2026-03-01' => $peak ] )->ceiling(), [ 0, 1, 3, 4, 9, 10, 13, 125, 1300 ] );

		$this->assertSame( [ 2, 2, 4, 4, 10, 10, 14, 140, 1400 ], $tops );
	}

	public function test_the_first_two_charts_are_submissions_then_visitors_then_edits(): void {
		$this->capabilities = [ 'edit_pages' ];

		$alone = $this->rendered();
		$all   = $this->renderedWith( [ 'submissions', 'visitors' ] );
		$one   = $this->renderedWith( [ 'visitors' ] );

		$this->assertSame( [ 1, 2, 2 ], array_map( fn ( string $html ): int => substr_count( $html, '<article class="tomorrow-graph"' ), [ $alone, $all, $one ] ) );
		$this->assertStringContainsString( 'Content updates', $alone );
		$this->assertStringNotContainsString( 'Content updates', $all );
		$this->assertLessThan( strpos( $one, 'Content updates' ), strpos( $one, 'Made of visitors' ) );
	}

	public function test_edits_are_charted_by_day_without_a_trend(): void {
		$this->capabilities = [ 'edit_pages' ];

		$graph = new Content()->data()['graph'];

		$this->assertCount( 30, $graph->chart->values );
		$this->assertSame( [ 3, 3, null ], [ $graph->total, $graph->chart->values['2026-03-09'], $graph->trend ] );
		$this->assertSame( [ [ 'label' => 'Drafts', 'value' => 2, 'url' => '' ], [ 'label' => 'Scheduled', 'value' => 1, 'url' => '' ] ], $graph->facts );
	}

	public function test_new_lists_the_kinds_of_content_the_person_may_add(): void {
		$this->capabilities = [ 'edit_pages', 'edit_case_studys' ];

		$this->assertSame( [ 'Page', 'Case study' ], array_column( NewMenu::items(), 'label' ) );
		$this->assertSame( [ 'label' => 'Page', 'url' => 'https://example.nz/wp-admin/post-new.php?post_type=page', 'icon' => 'dashicons-admin-page' ], NewMenu::items()[0] );
		$this->assertSame( 'dashicons-portfolio', NewMenu::items()[1]['icon'] );

		$this->capabilities = [ 'edit_pages' ];

		$this->assertSame( [ 'Page' ], array_column( NewMenu::items(), 'label' ) );
	}

	public function test_a_type_whose_menu_the_site_removed_is_not_offered(): void {
		$this->capabilities = [ 'edit_pages', 'edit_case_studys' ];
		$GLOBALS['menu']    = [ [ 'Case studies', 'edit_pages', 'edit.php?post_type=case_study' ] ];

		$this->assertSame( [ 'Case study' ], array_column( NewMenu::items(), 'label' ) );
	}

	public function test_the_new_button_is_a_menu_and_is_left_out_with_nothing_to_add(): void {
		$this->capabilities = [ 'edit_pages' ];

		$with = $this->rendered();

		$GLOBALS['menu'] = [];

		$this->assertStringContainsString( 'aria-haspopup="menu" aria-expanded="false" aria-controls="tomorrow-new-menu"', $with );
		$this->assertStringContainsString( 'post-new.php?post_type=page" role="menuitem"', $with );
		$this->assertStringNotContainsString( 'tomorrow-new', $this->rendered() );
	}

	public function test_site_health_is_rated_the_way_wordpress_rates_it(): void {
		$this->transients['health-check-site-status-result'] = '{"good":20,"recommended":6,"critical":0}';

		$passing = SiteHealth::latest();
		$failing = new SiteHealth( 20, 0, 1 );

		$this->assertSame( [ 88, true, 'Good' ], [ $passing->score(), $passing->isGood(), $passing->label() ] );
		$this->assertSame( [ 93, false, 'Should be improved' ], [ $failing->score(), $failing->isGood(), $failing->label() ] );
		$this->assertSame( [ 'Critical' => 0, 'Recommended' => 6, 'Passed' => 20 ], $passing->counts() );
	}

	public function test_site_health_shows_to_those_who_may_open_it(): void {
		$this->transients['health-check-site-status-result'] = '{"good":20,"recommended":6,"critical":0}';

		$this->assertSame( [], new Health()->data() );

		$this->capabilities = [ 'view_site_health_checks' ];

		$data = new Health()->data();

		$this->assertSame( [ 20, 'https://example.nz/wp-admin/site-health.php', [] ], [ $data['health']->good, $data['url'], $data['items'] ] );
	}

	public function test_site_health_that_has_never_run_says_so(): void {
		$this->capabilities = [ 'edit_pages', 'view_site_health_checks' ];

		$this->assertNull( new Health()->data()['health'] );
		$this->assertStringContainsString( 'Not checked yet', $this->rendered() );
	}

	public function test_comments_waiting_are_raised_with_a_moderator(): void {
		$this->comments = 2;

		$this->assertSame( [], new Health()->data() );

		$this->capabilities = [ 'moderate_comments' ];

		$this->assertSame( [ '2 comments are waiting to be approved.', 'https://example.nz/wp-admin/edit-comments.php?comment_status=moderated' ], [ new Health()->data()['items'][0]['text'], new Health()->data()['items'][0]['url'] ] );
	}

	public function test_an_administrator_can_request_support_from_the_health_card(): void {
		$this->capabilities = [ 'edit_pages', 'moderate_comments' ];
		$this->comments     = 1;

		$editor = $this->rendered();

		$this->capabilities = [ 'edit_pages', 'manage_options' ];

		$administrator = $this->rendered();

		$this->assertStringNotContainsString( 'Request Support', $editor );
		$this->assertStringContainsString( '<a class="button" href="https://example.nz/wp-admin/options-general.php?page=tomorrow-wordpress&tab=support">Request Support</a>', $administrator );
		$this->assertStringContainsString( 'Something not right?', $administrator );
	}

	public function test_every_other_box_starts_hidden_until_the_person_chooses(): void {
		$this->capabilities = [ 'edit_pages' ];

		$feature = new SiteOverview();
		$saved   = [ 'dashboard_primary' ];

		$this->assertSame( $saved, $feature->hideOtherBoxes( $saved ) );

		$feature->addBox();

		$this->assertSame( [ 'dashboard_right_now', 'dashboard_primary' ], $feature->hideOtherBoxes( $saved ) );
		$this->assertSame( [ 'dashboard_right_now', 'dashboard_primary' ], $feature->hideOtherBoxes( false ) );

		$_POST['page'] = 'dashboard';
		$feature->keepBoxChoice();
		unset( $_POST['page'] );

		$this->assertSame( $saved, $feature->hideOtherBoxes( $saved ) );
	}

	public function test_a_choice_made_on_another_screen_does_not_count(): void {
		$this->capabilities = [ 'edit_pages' ];

		$feature = new SiteOverview();
		$feature->addBox();

		$_POST['page'] = 'page';
		$feature->keepBoxChoice();
		unset( $_POST['page'] );

		$this->assertSame( [ 'dashboard_right_now', 'dashboard_primary' ], $feature->hideOtherBoxes( [] ) );
	}

	public function test_the_welcome_panel_starts_hidden_until_the_person_brings_it_back(): void {
		$this->capabilities = [ 'edit_pages' ];

		$feature = new SiteOverview();

		$this->assertSame( '1', $feature->hideWelcome( '1', 7, 'show_welcome_panel' ) );

		$feature->addBox();

		$this->assertSame( [ 0 ], $feature->hideWelcome( null, 7, 'show_welcome_panel' ) );
		$this->assertNull( $feature->hideWelcome( null, 7, 'nickname' ) );

		$feature->keepWelcomeChoice();

		$this->assertNull( $feature->hideWelcome( null, 7, 'show_welcome_panel' ) );
	}

	public function test_someone_without_the_overview_keeps_their_own_dashboard(): void {
		$this->capabilities = [ 'read' ];

		$feature = new SiteOverview();
		$feature->addBox();

		$this->assertSame( [], $feature->hideOtherBoxes( [] ) );
		$this->assertNull( $feature->hideWelcome( null, 7, 'show_welcome_panel' ) );
	}

	private function renderedWith( array $charted ): string {
		$panels = Overview::panels();

		foreach ( $charted as $view ) {
			$panels[ $view ] = [
				'graph'  => new Graph( $view, "Made of {$view}", 'chart-area', 4, new Chart( [ '2026-03-01' => 4, '2026-03-02' => 0 ] ), [ 'thing', 'things' ] ),
				'listed' => false,
			];
		}

		ob_start();
		Overview::render( $panels, 'dashboard' );

		return (string) ob_get_clean();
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
			'name'         => $name,
			'show_ui'      => 'hidden' !== $name,
			'show_in_menu' => true,
			'menu_icon'    => 'case_study' === $name ? 'dashicons-portfolio' : null,
			'cap'          => (object) [ 'create_posts' => "edit_{$name}s" ],
			'labels'       => (object) [ 'name' => self::TYPES[ $name ][0], 'singular_name' => self::TYPES[ $name ][1] ],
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
				if ( str_contains( $query, 'AS day' ) ) {
					return [ [ 'day' => '2026-03-09', 'posts' => '3' ] ];
				}

				return [
					[ 'post_status' => 'draft', 'post_type' => 'page', 'posts' => '2' ],
					[ 'post_status' => 'future', 'post_type' => 'case_study', 'posts' => '1' ],
					[ 'post_status' => 'draft', 'post_type' => 'gone', 'posts' => '9' ],
				];
			}
		};
	}
}
