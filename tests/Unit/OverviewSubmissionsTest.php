<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionClass;
use stdClass;
use Tomorrow\WordPress\FormsLibrary;
use Tomorrow\WordPress\Overview\Direction;
use Tomorrow\WordPress\Overview\Submissions;
use Tomorrow\WordPress\Tests\OverviewTestCase;

#[RunTestsInSeparateProcesses]
class OverviewSubmissionsTest extends OverviewTestCase {

	private const TOTALS = [ 'total' => '743', 'week' => '6', 'month' => '19', 'month_before' => '12' ];

	private const ENTRIES = [
		41 => [ 'entry_form' => 'form_contact', '_email' => 'field_1', 'first_name' => 'Ana', 'email' => 'ana@example.org', '_tomorrow_forms_unread' => '1' ],
		40 => [ 'entry_form' => 'form_gone', 'message' => 'No address given' ],
	];

	private array $totals = self::TOTALS;

	private bool $adminShown = true;

	protected function setUp(): void {
		parent::setUp();

		$this->capabilities = [ 'edit_pages' ];
		$this->totals       = self::TOTALS;
		$this->adminShown   = true;
		$GLOBALS['wpdb']    = $this->database();

		Functions\when( 'get_post_type_object' )->alias( fn (): object => (object) [ 'show_ui' => $this->adminShown, 'cap' => (object) [ 'edit_posts' => 'edit_pages' ] ] );
		Functions\when( 'get_post' )->alias( fn ( int $id ): ?object => isset( self::ENTRIES[ $id ] ) ? (object) [ 'ID' => $id, 'post_type' => 'af_entry' ] : null );
		Functions\when( 'get_post_meta' )->alias( fn ( int $id ): array => array_map( fn ( string $value ): array => [ $value ], self::ENTRIES[ $id ] ) );
		Functions\when( 'get_edit_post_link' )->alias( fn ( int $id ): string => "https://example.nz/wp-admin/post.php?post={$id}&action=edit" );
		Functions\when( 'get_post_timestamp' )->justReturn( 1773100000 );
		Functions\when( 'is_email' )->alias( fn ( string $value ): bool => str_contains( $value, '@' ) );
		Functions\when( 'af_get_form' )->alias( fn ( string $key ): array|false => 'form_contact' === $key ? [ 'title' => 'Contact' ] : false );
	}

	public function test_a_site_without_a_forms_plugin_has_no_submissions_panel(): void {
		$this->assertSame( [], new Submissions()->data() );
		$this->assertSame( [], $GLOBALS['wpdb']->asked );
	}

	public function test_advanced_forms_entries_are_counted_without_an_unread_count(): void {
		$this->runAdvancedForms();

		$data = new Submissions()->data();

		$graph = $data['graph'];

		$this->assertSame( [ 19, 19, 12 ], [ $graph->total, $graph->trend->now, $graph->trend->before ] );
		$this->assertSame( Direction::Up, $graph->trend->direction() );
		$this->assertSame( [ [ 'label' => 'Last 7 days', 'value' => 6, 'url' => '' ] ], $graph->facts );
		$this->assertSame( [ '30 days', 'All entries' ], [ $graph->period(), $graph->link ] );
		$this->assertNull( $data['unread'] );
		$this->assertSame( 'https://example.nz/wp-admin/edit.php?post_type=af_entry', $data['url'] );
	}

	public function test_tomorrow_forms_entries_are_counted_with_those_nobody_has_opened(): void {
		$this->runTomorrowForms();

		$data = new Submissions()->data();

		$this->assertSame( 3, $data['unread'] );
		$this->assertSame( [ 'label' => 'Unread', 'value' => 3, 'url' => 'https://example.nz/wp-admin/edit.php?post_type=af_entry&entry_read=unread' ], $data['graph']->facts[1] );
		$this->assertSame( 'https://example.nz/wp-admin/edit.php?post_type=af_entry&entry_read=unread', $data['unread_url'] );
	}

	public function test_the_periods_are_whole_days_ending_today_in_the_sites_own_time(): void {
		$this->runAdvancedForms();

		new Submissions()->data();

		$this->assertSame( [ '2026-03-04 00:00:00', '2026-02-09 00:00:00', '2026-01-10 00:00:00', '2026-02-09 00:00:00', 'af_entry', 'publish' ], $GLOBALS['wpdb']->asked['total'] );
	}

	public function test_every_one_of_the_last_thirty_days_has_a_bar_even_with_no_entries(): void {
		$this->runAdvancedForms();

		$data = new Submissions()->data();
		$days = $data['graph']->chart->values;

		$this->assertCount( 30, $days );
		$this->assertSame( [ '2026-02-09', '2026-03-10' ], [ array_key_first( $days ), array_key_last( $days ) ] );
		$this->assertSame( [ 2, 0, 5 ], [ $days['2026-03-08'], $days['2026-03-09'], $days['2026-03-10'] ] );
	}

	public function test_the_newest_entries_are_named_by_the_senders_address_or_their_form(): void {
		$this->runTomorrowForms();

		[ $newest, $older ] = new Submissions()->data()['latest'];

		$this->assertSame( [ 'Contact', 'ana@example.org', true ], [ $newest['form'], $newest['from'], $newest['unread'] ] );
		$this->assertSame( 'https://example.nz/wp-admin/post.php?post=41&action=edit', $newest['url'] );
		$this->assertSame( [ 'Form', '', false ], [ $older['form'], $older['from'], $older['unread'] ] );
	}

	public function test_someone_who_cannot_open_entries_does_not_see_them(): void {
		$this->runAdvancedForms();
		$this->capabilities = [ 'edit_posts' ];

		$this->assertSame( [], new Submissions()->data() );
		$this->assertSame( [], $GLOBALS['wpdb']->asked );
	}

	public function test_a_theme_that_hides_the_forms_from_the_admin_hides_the_panel(): void {
		$this->runAdvancedForms();
		$this->adminShown = false;

		$this->assertSame( [], new Submissions()->data() );
	}

	public function test_a_site_that_has_never_kept_an_entry_has_no_empty_panel(): void {
		$this->runAdvancedForms();
		$this->totals = [ 'total' => '0', 'week' => '0', 'month' => '0', 'month_before' => '0' ];

		$this->assertSame( [], new Submissions()->data() );
	}

	public function test_the_counts_are_kept_for_ten_minutes(): void {
		$this->runAdvancedForms();

		new Submissions()->data();
		$asked = $GLOBALS['wpdb']->asked;
		new Submissions()->data();

		$this->assertSame( [ 'tomorrow_overview_entries' => 600 ], $this->kept );
		$this->assertSame( 1, $GLOBALS['wpdb']->queries['total'] );
		$this->assertSame( $asked, $GLOBALS['wpdb']->asked );
	}

	public function test_what_is_kept_holds_no_answers_from_an_entry(): void {
		$this->runTomorrowForms();

		new Submissions()->data();

		$this->assertStringNotContainsString( 'ana@example.org', (string) json_encode( $this->transients ) );
	}

	private function runAdvancedForms(): void {
		class_alias( stdClass::class, 'AF' );
	}

	private function runTomorrowForms(): void {
		new ReflectionClass( FormsLibrary::class )->setStaticPropertyValue( 'started', true );
	}

	private function database(): object {
		return new class( fn (): array => $this->totals ) {

			public string $posts = 'wp_posts';

			public string $postmeta = 'wp_postmeta';

			public array $asked = [];

			public array $queries = [];

			public function __construct( private \Closure $totals ) {}

			public function prepare( string $sql, mixed ...$values ): string {
				$name = match ( true ) {
					str_contains( $sql, 'AS total' )   => 'total',
					str_contains( $sql, 'AS day' )     => 'days',
					str_contains( $sql, 'meta_key' )   => 'unread',
					default                            => 'latest',
				};

				$this->asked[ $name ]   = $values;
				$this->queries[ $name ] = 1 + ( $this->queries[ $name ] ?? 0 );

				return $name;
			}

			public function get_row( string $query ): array {
				return ( $this->totals )();
			}

			public function get_results( string $query ): array {
				return [
					[ 'day' => '2026-03-08', 'entries' => '2' ],
					[ 'day' => '2026-03-10', 'entries' => '5' ],
				];
			}

			public function get_col( string $query ): array {
				return [ '41', '40', '39' ];
			}

			public function get_var( string $query ): string {
				return '3';
			}
		};
	}
}
