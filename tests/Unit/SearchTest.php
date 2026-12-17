<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tomorrow\Search;
use Tomorrow\WordPress\Tests\TestCase;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class SearchTest extends TestCase {

	private const TITLE = "((wp_posts.post_title LIKE '%camp%') OR (wp_posts.post_content LIKE '%camp%'))";

	private Search $search;

	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['wpdb'] = (object) [ 'posts' => 'wp_posts', 'postmeta' => 'wp_postmeta' ];

		Functions\when( 'is_search' )->justReturn( true );

		require_once dirname( __DIR__, 2 ) . '/lib/bootstrap/Search.php';

		$this->search = new Search();
	}

	public function test_a_search_looks_in_custom_fields(): void {
		$query = $this->query( searches: true );

		$this->assertStringContainsString( 'LEFT JOIN wp_postmeta AS search_meta ON wp_posts.ID = search_meta.post_id', $this->search->acf_search_join( '', $query ) );
		$this->assertStringContainsString( "(search_meta.meta_value LIKE '%camp%')", $this->search->acf_search_where( self::TITLE, $query ) );
		$this->assertSame( 'DISTINCT', $this->search->acf_search_distinct( '', $query ) );
	}

	public function test_other_queries_on_a_search_page_are_left_alone(): void {
		$query = $this->query( searches: false );
		$join  = ' INNER JOIN wp_postmeta ON ( wp_posts.ID = wp_postmeta.post_id )';

		$this->assertSame( $join, $this->search->acf_search_join( $join, $query ) );
		$this->assertSame( self::TITLE, $this->search->acf_search_where( self::TITLE, $query ) );
		$this->assertSame( '', $this->search->acf_search_distinct( '', $query ) );
	}

	public function test_a_search_that_filters_by_custom_field_joins_the_table_under_another_name(): void {
		$join = $this->search->acf_search_join( ' INNER JOIN wp_postmeta ON ( wp_posts.ID = wp_postmeta.post_id )', $this->query( searches: true ) );

		$this->assertSame( 1, preg_match_all( '/JOIN wp_postmeta (?!AS)/', $join ) );
	}

	private function query( bool $searches ): object {
		return new class( $searches ) {

			public function __construct( private bool $searches ) {}

			public function is_search(): bool {
				return $this->searches;
			}
		};
	}
}
