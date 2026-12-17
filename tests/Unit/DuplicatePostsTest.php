<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\DuplicatePosts;
use Tomorrow\WordPress\PostCopy;
use Tomorrow\WordPress\Tests\TestCase;

class DuplicatePostsTest extends TestCase {

	private array $inserted = [];

	private array $fields = [];

	private array $terms = [];

	private array $allowed = [ 'edit_post', 'create_pages' ];

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'wp_slash' )->returnArg();
		Functions\when( 'maybe_unserialize' )->alias( fn ( string $value ): mixed => str_starts_with( $value, 'a:' ) ? unserialize( $value ) : $value );
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'get_post_meta' )->justReturn( [] );
		Functions\when( 'get_object_taxonomies' )->justReturn( [] );
		Functions\when( 'wp_insert_post' )->alias( function ( array $post ): int {
			$this->inserted = $post;

			return 99;
		} );
		Functions\when( 'add_post_meta' )->alias( function ( int $post, string $key, mixed $value ): void {
			$this->fields[ $post ][ $key ][] = $value;
		} );
		Functions\when( 'wp_set_object_terms' )->alias( function ( int $post, array $terms, string $taxonomy ): void {
			$this->terms[ $post ][ $taxonomy ] = $terms;
		} );
		Functions\when( 'current_user_can' )->alias( fn ( string $capability ): bool => in_array( $capability, $this->allowed, true ) );
		Functions\when( 'get_post_type_object' )->justReturn( (object) [ 'cap' => (object) [ 'create_posts' => 'create_pages' ] ] );
		Functions\when( 'admin_url' )->alias( fn ( string $path ): string => "https://example.nz/wp-admin/{$path}" );
		Functions\when( 'wp_nonce_url' )->alias( fn ( string $url, string $action ): string => "{$url}&_wpnonce={$action}" );
		Functions\when( 'esc_url' )->returnArg();
	}

	public function test_the_copy_is_a_draft_of_the_same_content_owned_by_whoever_made_it(): void {
		$copy = PostCopy::of( $this->page() );

		$this->assertSame( 99, $copy );
		$this->assertEquals( [
			'post_type'    => 'page',
			'post_title'   => 'About us (copy)',
			'post_content' => 'Hello',
			'post_excerpt' => 'Short',
			'post_parent'  => 3,
			'menu_order'   => 4,
			'post_status'  => 'draft',
			'post_author'  => 7,
		], $this->inserted );
	}

	public function test_custom_fields_come_across_but_edit_locks_and_the_old_plugins_own_do_not(): void {
		Functions\when( 'get_post_meta' )->justReturn( [
			'_thumbnail_id' => [ '12' ],
			'sections'      => [ serialize( [ 'hero', 'content' ] ) ],
			'gallery'       => [ '5', '6' ],
			'_edit_lock'    => [ '1797456034:1' ],
			'_wp_old_slug'  => [ 'about' ],
			'_dp_original'  => [ '40' ],
		] );

		PostCopy::of( $this->page() );

		$this->assertSame( [
			'_thumbnail_id' => [ '12' ],
			'sections'      => [ [ 'hero', 'content' ] ],
			'gallery'       => [ '5', '6' ],
		], $this->fields[99] );
	}

	public function test_categories_and_tags_come_across(): void {
		Functions\when( 'get_object_taxonomies' )->justReturn( [ 'category', 'label' ] );
		Functions\when( 'wp_get_object_terms' )->alias( fn ( int $post, string $taxonomy ): array => 'category' === $taxonomy ? [ 2, 8 ] : [] );

		PostCopy::of( $this->page() );

		$this->assertSame( [ 'category' => [ 2, 8 ], 'label' => [] ], $this->terms[99] );
	}

	public function test_a_post_someone_can_edit_gets_a_duplicate_link(): void {
		$actions = new DuplicatePosts()->addLink( [ 'edit' => 'Edit' ], $this->page() );

		$this->assertSame( [ 'edit', 'duplicate' ], array_keys( $actions ) );
		$this->assertSame( '<a href="https://example.nz/wp-admin/admin-post.php?action=tomorrow_duplicate_post&post=40&_wpnonce=tomorrow_duplicate_post_40">Duplicate</a>', $actions['duplicate'] );
	}

	public function test_a_post_someone_cannot_edit_gets_no_link(): void {
		$this->allowed = [ 'create_pages' ];

		$this->assertSame( [ 'edit' => 'Edit' ], new DuplicatePosts()->addLink( [ 'edit' => 'Edit' ], $this->page() ) );
	}

	public function test_binned_posts_and_another_tools_records_get_no_link(): void {
		$binned = $this->page();
		$binned->post_status = 'trash';

		$entry = $this->page();
		$entry->post_type = 'af_entry';

		$product = $this->page();
		$product->post_type = 'product';

		foreach ( [ $binned, $entry, $product ] as $post ) {
			$this->assertSame( [], new DuplicatePosts()->addLink( [], $post ) );
		}
	}

	private function page(): object {
		return (object) [
			'ID'           => 40,
			'post_type'    => 'page',
			'post_title'   => 'About us',
			'post_content' => 'Hello',
			'post_excerpt' => 'Short',
			'post_parent'  => 3,
			'menu_order'   => 4,
			'post_status'  => 'publish',
			'post_name'    => 'about-us',
			'post_date'    => '2026-01-01 00:00:00',
			'post_author'  => 1,
		];
	}
}
