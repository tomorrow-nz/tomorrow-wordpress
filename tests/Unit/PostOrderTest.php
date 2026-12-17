<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use Tomorrow\WordPress\PostOrder;
use Tomorrow\WordPress\Tests\TestCase;

class PostOrderTest extends TestCase {

	private array $updates = [];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'clean_post_cache' )->justReturn();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );

		parent::tearDown();
	}

	public function test_rows_dropped_in_a_new_order_swap_the_places_they_held(): void {
		$this->posts( [ 11 => 1, 12 => 2, 13 => 3, 14 => 4, 15 => 5 ] );

		PostOrder::arrange( 'article', [ 14, 12, 13 ] );

		$this->assertSame( [ 14 => 2, 12 => 3, 13 => 4 ], $this->updates );
	}

	public function test_posts_on_other_pages_of_the_list_keep_their_places(): void {
		$this->posts( [ 11 => 1, 12 => 2, 13 => 3, 14 => 4, 15 => 5 ] );

		PostOrder::arrange( 'article', [ 15, 14 ] );

		$this->assertSame( [ 15 => 4, 14 => 5 ], $this->updates );
	}

	public function test_a_list_that_was_never_ordered_is_numbered_from_the_order_it_showed(): void {
		$this->posts( [ 11 => 0, 12 => 0, 13 => 0 ] );

		PostOrder::arrange( 'article', [ 12, 11, 13 ] );

		$this->assertSame( [ 12 => 1, 11 => 2, 13 => 3 ], $this->updates );
	}

	public function test_posts_of_another_type_are_ignored(): void {
		$this->posts( [ 11 => 1, 12 => 2 ] );

		PostOrder::arrange( 'article', [ 99, 12, 11 ] );

		$this->assertSame( [ 12 => 1, 11 => 2 ], $this->updates );
	}

	/**
	 * @param array<int, int> $places Each post's menu_order, in the order the database returns them.
	 */
	private function posts( array $places ): void {
		$rows = array_map( fn ( int $id, int $place ): object => (object) [ 'ID' => (string) $id, 'menu_order' => (string) $place ], array_keys( $places ), $places );

		$wpdb        = Mockery::mock( 'wpdb' );
		$wpdb->posts = 'wp_posts';

		$wpdb->shouldReceive( 'prepare' )->andReturnUsing( fn ( string $sql, string $type ): string => str_replace( '%s', "'{$type}'", $sql ) );
		$wpdb->shouldReceive( 'get_results' )->with( Mockery::pattern( "/post_type = 'article'.*ORDER BY menu_order ASC, post_date DESC/s" ) )->andReturn( $rows );
		$wpdb->shouldReceive( 'update' )->andReturnUsing( function ( string $table, array $data, array $where ): void {
			$this->updates[ $where['ID'] ] = $data['menu_order'];
		} );

		$GLOBALS['wpdb'] = $wpdb;
	}
}
