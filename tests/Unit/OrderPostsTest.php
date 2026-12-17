<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Features\OrderPosts;
use Tomorrow\WordPress\Tests\TestCase;

class OrderPostsTest extends TestCase {

	private const ORDER = [ 'menu_order' => 'ASC', 'date' => 'DESC' ];

	private bool $admin = false;

	private array $needs = [];

	private array $stamps = [];

	protected function setUp(): void {
		parent::setUp();

		$this->options['tomorrow_wordpress_order_posts_types'] = [ 'post', 'case_study' ];

		Functions\when( 'is_admin' )->alias( fn (): bool => $this->admin );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
	}

	public function test_a_chosen_post_type_lists_in_its_dragged_order(): void {
		$this->assertSame( self::ORDER, $this->sorted( [ 'post_type' => 'case_study' ] ) );
	}

	public function test_the_blog_lists_in_its_dragged_order_when_no_post_type_is_asked_for(): void {
		$this->assertSame( self::ORDER, $this->sorted( [] ) );
	}

	public function test_a_query_that_asks_for_another_order_keeps_it(): void {
		$this->assertSame( 'title', $this->sorted( [ 'post_type' => 'case_study', 'orderby' => 'title' ] ) );
	}

	public function test_get_posts_always_asks_for_date_order_so_that_counts_as_no_order(): void {
		$this->assertSame( self::ORDER, $this->sorted( [ 'post_type' => 'case_study', 'orderby' => 'date', 'suppress_filters' => true ] ) );
		$this->assertSame( 'date', $this->sorted( [ 'post_type' => 'case_study', 'orderby' => 'date' ] ) );
	}

	public function test_posts_nobody_dragged_keep_the_date_direction_the_list_asked_for(): void {
		$this->assertSame( [ 'menu_order' => 'ASC', 'date' => 'ASC' ], $this->sorted( [ 'post_type' => 'case_study', 'order' => 'ASC' ] ) );
		$this->assertSame( [ 'menu_order' => 'ASC', 'date' => 'ASC' ], $this->sorted( [ 'post_type' => 'case_study', 'orderby' => 'date', 'order' => 'asc', 'suppress_filters' => true ] ) );
		$this->assertSame( self::ORDER, $this->sorted( [ 'post_type' => 'case_study', 'order' => 'DESC' ] ) );
	}

	public function test_other_post_types_and_mixed_lists_are_left_alone(): void {
		$this->assertSame( '', $this->sorted( [ 'post_type' => 'page' ] ) );
		$this->assertSame( '', $this->sorted( [ 'post_type' => [ 'post', 'case_study' ] ] ) );
	}

	public function test_search_results_stay_in_order_of_relevance(): void {
		$this->assertSame( '', $this->sorted( [ 'post_type' => 'case_study', 's' => 'landfill' ] ) );
	}

	public function test_an_admin_list_is_ordered_until_someone_sorts_or_searches_it(): void {
		$this->admin = true;

		$this->assertSame( self::ORDER, $this->sorted( [ 'post_type' => 'case_study', 's' => '' ] ) );
		$this->assertSame( 'title', $this->sorted( [ 'post_type' => 'case_study', 'orderby' => 'title' ] ) );
		$this->assertSame( '', $this->sorted( [ 'post_type' => 'case_study', 's' => 'landfill' ] ) );
		$this->assertSame( '', $this->sorted( [] ) );
	}

	public function test_previous_and_next_links_follow_the_dragged_order(): void {
		$feature = new OrderPosts();
		$post    = (object) [ 'post_type' => 'case_study', 'menu_order' => 4 ];
		$where   = "WHERE (p.post_date < '2026-01-01 00:00:00' OR (p.post_date = '2026-01-01 00:00:00' AND p.ID < 40)) AND p.post_type = 'case_study'";

		$this->assertStringStartsWith( 'WHERE (p.menu_order < 4 OR ', $feature->walkOrder( $where, false, '', 'category', $post ) );
		$this->assertStringStartsWith( 'WHERE (p.menu_order > 4 OR ', $feature->walkOrder( "WHERE p.post_date > '2026-01-01 00:00:00' AND p.post_type = 'case_study'", false, '', 'category', $post ) );
		$this->assertStringStartsWith( 'ORDER BY p.menu_order DESC, ', $feature->walkSort( 'ORDER BY p.post_date DESC, p.ID DESC LIMIT 1', $post, 'DESC' ) );
	}

	public function test_posts_in_the_same_position_are_walked_by_date_as_wordpress_walks_them(): void {
		$feature = new OrderPosts();
		$post    = (object) [ 'post_type' => 'case_study', 'menu_order' => 0 ];
		$older   = "(p.post_date < '2026-01-01 00:00:00' OR (p.post_date = '2026-01-01 00:00:00' AND p.ID < 40))";
		$newer   = "p.post_date > '2026-01-01 00:00:00'";

		$this->assertSame(
			"WHERE (p.menu_order < 0 OR (p.menu_order = 0 AND {$older})) AND p.post_type = 'case_study'",
			$feature->walkOrder( "WHERE {$older} AND p.post_type = 'case_study'", false, '', 'category', $post )
		);
		$this->assertSame(
			"WHERE (p.menu_order > 0 OR (p.menu_order = 0 AND {$newer})) AND p.post_type = 'case_study'",
			$feature->walkOrder( "WHERE {$newer} AND p.post_type = 'case_study'", false, '', 'category', $post )
		);
		$this->assertSame( 'ORDER BY p.menu_order DESC, p.post_date DESC, p.ID DESC LIMIT 1', $feature->walkSort( 'ORDER BY p.post_date DESC, p.ID DESC LIMIT 1', $post, 'DESC' ) );
		$this->assertSame( 'ORDER BY p.menu_order ASC, p.post_date ASC, p.ID ASC LIMIT 1', $feature->walkSort( 'ORDER BY p.post_date ASC, p.ID ASC LIMIT 1', $post, 'ASC' ) );
	}

	public function test_previous_and_next_links_of_other_post_types_still_follow_dates(): void {
		$feature = new OrderPosts();
		$post    = (object) [ 'post_type' => 'page', 'menu_order' => 4 ];

		$this->assertSame( "WHERE p.post_date < '2026-01-01'", $feature->walkOrder( "WHERE p.post_date < '2026-01-01'", false, '', 'category', $post ) );
		$this->assertSame( 'ORDER BY p.post_date ASC LIMIT 1', $feature->walkSort( 'ORDER BY p.post_date ASC LIMIT 1', $post, 'ASC' ) );
	}

	public function test_it_keeps_the_post_types_simple_custom_post_order_was_ordering(): void {
		unset( $this->options['tomorrow_wordpress_order_posts_types'] );
		$this->options['scporder_options'] = [ 'objects' => [ 'team', 'page' ] ];

		$this->assertTrue( OrderPosts::adopt() );
		$this->assertSame( [ 'team', 'page' ], Features::find( 'order-posts' )->setting( 'types' ) );
	}

	public function test_it_takes_over_where_simple_custom_post_order_was_ordering_nothing(): void {
		unset( $this->options['tomorrow_wordpress_order_posts_types'] );
		$this->options['scporder_options'] = [ 'objects' => '', 'tags' => '' ];

		$this->assertTrue( OrderPosts::adopt() );
		$this->assertSame( [], Features::find( 'order-posts' )->setting( 'types' ) );
	}

	public function test_post_types_already_chosen_here_are_not_replaced(): void {
		$this->options['scporder_options'] = [ 'objects' => [ 'team' ] ];

		$this->assertTrue( OrderPosts::adopt() );
		$this->assertSame( [ 'post', 'case_study' ], Features::find( 'order-posts' )->setting( 'types' ) );
	}

	public function test_it_leaves_simple_custom_post_order_running_where_that_orders_categories(): void {
		Functions\expect( 'deactivate_plugins' )->never();

		$this->options['scporder_options'] = [ 'objects' => [ 'team' ], 'tags' => [ 'category' ] ];
		$this->options['active_plugins']   = [ 'simple-custom-post-order/simple-custom-post-order.php' ];

		new Features()->start();

		$this->assertFalse( Features::isEnabled( Features::find( 'order-posts' ) ) );
	}

	public function test_dropped_rows_are_saved_for_posts_the_person_can_edit(): void {
		$arranged = [];

		$_POST['posts'] = [ '14', '12', '50', '13' ];

		Functions\when( 'check_ajax_referer' )->justReturn( true );
		Functions\when( 'get_post_type' )->alias( fn ( int $id ): string => 50 === $id ? 'page' : 'case_study' );
		Functions\when( 'current_user_can' )->alias( fn ( string $capability, int $id ): bool => 13 !== $id );
		Functions\when( 'wp_send_json_success' )->justReturn();
		Functions\when( 'clean_post_cache' )->justReturn();

		$wpdb        = \Mockery::mock( 'wpdb' );
		$wpdb->posts = 'wp_posts';
		$wpdb->shouldReceive( 'prepare' )->andReturn( 'sql' );
		$wpdb->shouldReceive( 'get_results' )->andReturn( [ (object) [ 'ID' => '12', 'menu_order' => '1' ], (object) [ 'ID' => '13', 'menu_order' => '2' ], (object) [ 'ID' => '14', 'menu_order' => '3' ] ] );
		$wpdb->shouldReceive( 'update' )->andReturnUsing( function ( string $table, array $data, array $where ) use ( &$arranged ): void {
			$arranged[ $where['ID'] ] = $data['menu_order'];
		} );
		$GLOBALS['wpdb'] = $wpdb;

		new OrderPosts()->save();

		unset( $GLOBALS['wpdb'], $_POST['posts'] );

		$this->assertSame( [ 14 => 1, 12 => 3 ], $arranged );
	}

	public function test_the_list_of_an_ordered_post_type_can_be_dragged(): void {
		$this->assertSame( [ 'order-posts.js', 'order-posts.css' ], $this->loadedOn( 'edit.php', 'case_study' ) );
	}

	public function test_the_drag_script_can_announce_a_saved_order(): void {
		$this->loadedOn( 'edit.php', 'case_study' );

		$this->assertContains( 'wp-a11y', $this->needs );
	}

	public function test_the_drag_script_and_styles_get_a_new_address_whenever_they_change(): void {
		$this->loadedOn( 'edit.php', 'case_study' );

		$assets = dirname( __DIR__, 2 ) . '/assets';

		$this->assertSame( [ (string) filemtime( "{$assets}/order-posts.js" ), (string) filemtime( "{$assets}/order-posts.css" ) ], $this->stamps );
	}

	public function test_other_lists_and_sorted_lists_cannot_be_dragged(): void {
		$this->assertSame( [], $this->loadedOn( 'edit.php', 'page' ) );
		$this->assertSame( [], $this->loadedOn( 'post.php', 'case_study' ) );

		$_GET['orderby'] = 'title';
		$loaded          = $this->loadedOn( 'edit.php', 'case_study' );
		unset( $_GET['orderby'] );

		$this->assertSame( [], $loaded );
	}

	public function test_a_list_the_theme_or_wordpress_sorts_another_way_cannot_be_dragged(): void {
		$this->assertSame( [], $this->loadedOn( 'edit.php', 'case_study', 'title' ) );
		$this->assertSame( [], $this->loadedOn( 'edit.php', 'case_study', 'modified' ) );
		$this->assertSame( [], $this->loadedOn( 'edit.php', 'case_study', [ 'title' => 'ASC' ] ) );
	}

	public function test_a_list_of_pages_wordpress_already_sorts_by_position_can_be_dragged(): void {
		$this->assertSame( [ 'order-posts.js', 'order-posts.css' ], $this->loadedOn( 'edit.php', 'case_study', 'menu_order title' ) );
	}

	private function loadedOn( string $screen, string $type, mixed $orderby = self::ORDER ): array {
		$loaded = [];
		$load   = function ( string $handle, string $url, array $needs = [], string $stamp = '' ) use ( &$loaded ): void {
			$loaded[]       = basename( $url );
			$this->needs    = [ ...$this->needs, ...$needs ];
			$this->stamps[] = $stamp;
		};

		Functions\when( 'get_current_screen' )->justReturn( (object) [ 'post_type' => $type ] );
		Functions\when( 'get_file_data' )->justReturn( [ 'value' => '1.0.0' ] );
		Functions\when( 'plugins_url' )->alias( fn ( string $file ): string => "https://example.nz/wp-content/plugins/tomorrow-wordpress/{$file}" );
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce' );
		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'wp_add_inline_script' )->justReturn( true );
		Functions\when( 'wp_add_inline_style' )->justReturn( true );
		Functions\when( 'wp_enqueue_script' )->alias( $load );
		Functions\when( 'wp_enqueue_style' )->alias( $load );

		$GLOBALS['wp_query'] = new class( $orderby ) {

			public function __construct( private mixed $orderby ) {}

			public function get( string $name ): mixed {
				return 'orderby' === $name ? $this->orderby : '';
			}
		};

		new OrderPosts()->makeDraggable( $screen );

		unset( $GLOBALS['wp_query'] );

		return $loaded;
	}

	private function sorted( array $asked ): mixed {
		$query = new class( $asked ) {

			public array $set = [];

			public function __construct( public array $query ) {}

			public function get( string $name ): mixed {
				return $this->set[ $name ] ?? $this->query[ $name ] ?? '';
			}

			public function set( string $name, mixed $value ): void {
				$this->set[ $name ] = $value;
			}

			public function is_search(): bool {
				return '' !== $this->get( 's' );
			}
		};

		new OrderPosts()->sort( $query );

		return $query->get( 'orderby' );
	}
}
