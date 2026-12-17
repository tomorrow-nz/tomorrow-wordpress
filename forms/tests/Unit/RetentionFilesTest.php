<?php

namespace Tomorrow\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Tomorrow\Forms\Form;
use Tomorrow\Forms\Forms;
use Tomorrow\Forms\Retention\EntryFiles;
use Tomorrow\Forms\Submission;
use Tomorrow\Tests\TestCase;

class RetentionFilesTest extends TestCase {

	private array $recorded = [];

	private array $posts = [];

	private array $references = [];

	private array $queries = [];

	private array $failing = [];

	private array $files = [];

	private array $linked = [];

	private array $failingLinks = [];

	private array $asked = [];

	private array $contents = [];

	private array $meta = [];

	private array $fields = [];

	private bool $failingContents = false;

	protected function setUp(): void {
		parent::setUp();

		$this->recorded   = [];
		$this->posts      = [];
		$this->references = [ 'wp_postmeta' => [], 'wp_usermeta' => [], 'wp_termmeta' => [], 'wp_options' => [], 'wp_posts' => [] ];
		$this->queries    = [];
		$this->failing    = [];
		$this->files      = [];
		$this->linked     = [];
		$this->failingLinks = [];
		$this->contents     = [];
		$this->meta         = [];
		$this->fields       = [];
		$this->failingContents = false;

		Functions\when( 'get_post_meta' )->alias( fn( int $post_id, string $key = '' ) => match ( $key ) {
			''                    => $this->meta[ $post_id ] ?? [],
			EntryFiles::META      => $this->recorded[ $post_id ] ?? '',
			EntryFiles::FILE_META => $this->files[ $post_id ] ?? '',
			default               => $this->meta[ $post_id ][ $key ][0] ?? '',
		} );
		Functions\when( 'acf_get_field' )->alias( fn( string $key ) => $this->fields[ $key ] ?? false );
		Functions\when( 'get_post' )->alias( fn( int $post_id ) => $this->posts[ $post_id ] ?? null );

		$wpdb           = Mockery::mock();
		$wpdb->postmeta = 'wp_postmeta';
		$wpdb->usermeta = 'wp_usermeta';
		$wpdb->termmeta = 'wp_termmeta';
		$wpdb->options  = 'wp_options';
		$wpdb->posts    = 'wp_posts';
		$wpdb->last_error = '';

		$wpdb->shouldReceive( 'esc_like' )->andReturnArg( 0 );
		$wpdb->shouldReceive( 'prepare' )->andReturnUsing( function ( string $sql, mixed ...$values ): string {
			$this->queries[] = [ $sql, $values ];
			$this->asked     = $values;

			return $sql;
		} );
		$wpdb->shouldReceive( 'get_col' )->andReturnUsing( function ( string $sql ) use ( $wpdb ): array {
			$table = explode( ' ', explode( 'FROM ', $sql )[1] )[0];

			if ( str_starts_with( $sql, 'SELECT post_content ' ) ) {
				$wpdb->last_error = $this->failingContents ? 'Lost connection' : '';

				return array_values( array_filter( $this->contents, fn( string $content ): bool => $this->isRead( $sql, $content ) ) );
			}

			if ( str_starts_with( $sql, 'SELECT 1 ' ) ) {
				$wpdb->last_error = in_array( $table, $this->failingLinks, true ) ? 'Lost connection' : '';

				return array_values( array_filter( $this->linked[ $table ] ?? [], fn( string $value ): bool => array_any( $this->asked, fn( mixed $asked ): bool => str_contains( $value, trim( (string) $asked, '%' ) ) ) ) );
			}

			$wpdb->last_error = in_array( $table, $this->failing, true ) ? 'Lost connection' : '';

			return $this->references[ $table ];
		} );

		$GLOBALS['wpdb'] = $wpdb;

		Functions\when( 'shortcode_parse_atts' )->alias( self::attributes( ... ) );
		Functions\when( 'wp_parse_id_list' )->alias( fn( string $list ): array => array_map( fn( string $id ): int => abs( (int) $id ), preg_split( '/[\s,]+/', $list, -1, PREG_SPLIT_NO_EMPTY ) ) );
		Functions\when( 'parse_blocks' )->alias( self::blocks( ... ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'] );
		new ReflectionProperty( Forms::class, 'submission' )->setValue( null, null );

		parent::tearDown();
	}

	public function test_the_uploads_a_submission_stored_are_recorded_on_its_entry(): void {
		$submission          = $this->submission( 40, [ 7, '8' ] );
		$submission->entryId = 40;

		Functions\expect( 'update_post_meta' )->once()->with( 40, EntryFiles::META, [ 7, 8 ] );

		EntryFiles::record( 40 );
	}

	public function test_nothing_is_recorded_without_uploads_or_for_another_entry(): void {
		Functions\expect( 'update_post_meta' )->never();

		$this->submission( 40, [] );
		EntryFiles::record( 40 );

		$this->submission( 40, [ 7 ] );
		EntryFiles::record( 41 );
	}

	public function test_an_unshared_upload_is_deleted_with_its_entry(): void {
		$this->recorded = [ 40 => [ 7, 8 ], 41 => [ 9 ] ];
		$this->posts    = [ 7 => self::attachment(), 8 => self::attachment( 40 ), 9 => self::attachment() ];

		$this->assertSame( [ 40 => [ 7, 8 ], 41 => [ 9 ] ], EntryFiles::deletable( [ 40, 41 ] ) );
	}

	public function test_an_entry_holding_no_files_looks_nothing_up(): void {
		$this->posts = [ 7 => self::attachment() ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
		$this->assertSame( [], $this->queries );
	}

	public function test_an_entry_saved_without_a_record_takes_the_files_in_its_answers(): void {
		$this->fields = [
			'field_name'   => [ 'type' => 'text' ],
			'field_count'  => [ 'type' => 'number' ],
			'field_cv'     => [ 'type' => 'file' ],
			'field_plan'   => [ 'type' => 'image' ],
			'field_photos' => [ 'type' => 'gallery' ],
		];
		$this->meta   = [
			40 => [
				'name'       => [ 'Nick' ],
				'_name'      => [ 'field_name' ],
				'count'      => [ '11' ],
				'_count'     => [ 'field_count' ],
				'cv'         => [ '7' ],
				'_cv'        => [ 'field_cv' ],
				'docs_plan'  => [ '8' ],
				'_docs_plan' => [ 'field_plan' ],
				'photos'     => [ [ '9', '10' ] ],
				'_photos'    => [ 'field_photos' ],
				'_edit_lock' => [ '1709287200:1' ],
			],
		];
		$this->posts  = [ 40 => self::entry(), 7 => self::attachment(), 8 => self::attachment(), 9 => self::attachment(), 10 => self::attachment(), 11 => self::attachment() ];

		$this->assertSame( [ 40 => [ 7, 8, 9, 10 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_a_file_in_such_an_answer_is_kept_when_used_elsewhere(): void {
		$this->fields                    = [ 'field_cv' => [ 'type' => 'file' ] ];
		$this->meta                      = [ 40 => [ 'cv' => [ '7' ], '_cv' => [ 'field_cv' ] ] ];
		$this->posts                     = [ 40 => self::entry(), 7 => self::attachment() ];
		$this->references['wp_postmeta'] = [ '7' ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_a_file_in_such_an_answer_is_kept_unless_it_arrived_with_the_entry(): void {
		$this->fields = [ 'field_cv' => [ 'type' => 'file' ], 'field_logo' => [ 'type' => 'image' ] ];
		$this->meta   = [ 40 => [ 'cv' => [ '7' ], '_cv' => [ 'field_cv' ], 'logo' => [ '8' ], '_logo' => [ 'field_logo' ], 'old' => [ '9' ], '_old' => [ 'field_gone' ], 'blank' => [ '' ], '_blank' => [ 'field_cv' ] ] ];
		$this->posts  = [ 40 => self::entry(), 7 => self::attachment(), 8 => self::attachment( 0, '2023-11-20 08:00:00' ), 9 => self::attachment() ];

		$this->assertSame( [ 40 => [ 7 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	#[DataProvider( 'libraryFiles' )]
	public function test_a_file_in_such_an_answer_is_kept_unless_the_submission_stored_it( object $file ): void {
		$this->fields = [ 'field_cv' => [ 'type' => 'file' ], 'field_logo' => [ 'type' => 'image' ] ];
		$this->meta   = [ 40 => [ 'cv' => [ '7' ], '_cv' => [ 'field_cv' ], 'logo' => [ '8' ], '_logo' => [ 'field_logo' ] ] ];
		$this->posts  = [ 40 => self::entry(), 7 => self::attachment( 0, '2024-03-01 10:04:59' ), 8 => $file ];

		$this->assertSame( [ 40 => [ 7 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public static function libraryFiles(): array {
		return [
			'uploaded by someone signed in' => [ self::attachment( 0, '2024-03-01 09:59:58', 3 ) ],
			'stored well before the entry'  => [ self::attachment( 0, '2024-03-01 09:54:59' ) ],
			'stored well after the entry'   => [ self::attachment( 0, '2024-03-01 10:05:01' ) ],
			'attached to the entry since'   => [ self::attachment( 40 ) ],
		];
	}

	public function test_a_recorded_entry_takes_only_what_was_recorded(): void {
		$this->fields   = [ 'field_cv' => [ 'type' => 'file' ] ];
		$this->recorded = [ 40 => [ 8 ] ];
		$this->meta     = [ 40 => [ 'cv' => [ '7' ], '_cv' => [ 'field_cv' ] ] ];
		$this->posts    = [ 40 => self::entry(), 7 => self::attachment(), 8 => self::attachment() ];

		$this->assertSame( [ 40 => [ 8 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_an_upload_attached_to_another_post_or_no_longer_an_attachment_is_kept(): void {
		$this->recorded = [ 40 => [ 7, 8, 9 ] ];
		$this->posts    = [ 7 => self::attachment( 99 ), 8 => (object) [ 'post_type' => 'page', 'post_parent' => 0 ] ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_an_upload_still_referenced_elsewhere_is_kept(): void {
		$this->recorded   = [ 40 => [ 7, 8, 9, 10 ] ];
		$this->posts      = [ 7 => self::attachment(), 8 => self::attachment(), 9 => self::attachment(), 10 => self::attachment() ];
		$this->references = [
			'wp_postmeta' => [ '7', 'a:2:{i:0;s:2:"12";i:1;s:1:"8";}' ],
			'wp_usermeta' => [ 'a:1:{i:0;i:9;}' ],
			'wp_termmeta' => [],
			'wp_options'  => [],
			'wp_posts'    => [],
		];

		$this->assertSame( [ 40 => [ 10 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_an_upload_chosen_in_a_field_on_an_options_page_is_kept(): void {
		$this->recorded                 = [ 40 => [ 7, 8, 9 ] ];
		$this->posts                    = [ 7 => self::attachment(), 8 => self::attachment(), 9 => self::attachment() ];
		$this->references['wp_options'] = [ '7', 'a:1:{i:0;s:1:"8";}' ];

		$this->assertSame( [ 40 => [ 9 ] ], EntryFiles::deletable( [ 40 ] ) );

		[ $sql, $values ] = $this->queries[3];

		$this->assertStringContainsString( 'FROM wp_options WHERE ( option_value IN (%s, %s, %s) OR option_value LIKE %s', $sql );
		$this->assertSame( [ '7', '8', '9', '%"7"%', '%"8"%', '%"9"%', '%i:7;%', '%i:8;%', '%i:9;%' ], $values );
	}

	public function test_an_upload_placed_in_a_posts_content_is_kept(): void {
		$this->recorded            = [ 40 => [ 7 ] ];
		$this->posts               = [ 7 => self::attachment() ];
		$this->references['wp_posts'] = [ 91 ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	#[DataProvider( 'listings' )]
	public function test_an_upload_a_posts_content_lists_by_its_id_alone_is_kept( string $content ): void {
		$this->recorded = [ 40 => [ 7, 8 ] ];
		$this->posts    = [ 7 => self::attachment(), 8 => self::attachment() ];
		$this->contents = [ "<p>Our day out</p>{$content}" ];

		$this->assertSame( [ 40 => [ 8 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public static function listings(): array {
		return [
			'a gallery'              => [ '[gallery columns="2" ids="12,7,31"]' ],
			'a gallery of one'       => [ "[gallery ids='7']" ],
			'a gallery that adds it' => [ '[gallery include="5, 7"]' ],
			'a playlist'             => [ '[playlist ids="7,18"]' ],
			'a gallery block'        => [ '<!-- wp:gallery {"ids":[12,7],"columns":2} -->' ],
			'a block that names it'  => [ '<!-- wp:image {"id":7,"sizeSlug":"large"} -->' ],
			'a spaced gallery'       => [ '[gallery ids = "12, 7"]' ],
			'a spaced gallery of one' => [ "[gallery ids = '7' ]" ],
			'an unquoted gallery'    => [ '[gallery columns=2 ids = 12,7]' ],
			'a gallery in capitals'  => [ '[gallery IDS="12,7"]' ],
			'a gallery split by spaces' => [ '[gallery ids="12 7 31"]' ],
			'a gallery in curly quotes' => [ '[gallery ids=”12,7,31”]' ],
			'a spaced playlist'      => [ '[playlist include = "7"]' ],
			'a spaced gallery block' => [ '<!-- wp:gallery {"ids": [12, 7], "columns": 2} -->' ],
			'a gallery block of text' => [ '<!-- wp:gallery {"ids" : [ "12", "7" ]} -->' ],
			'a spaced block'         => [ '<!-- wp:image {"id": 7, "sizeSlug": "large"} -->' ],
			'a spaced media block'   => [ '<!-- wp:media-text {"mediaId" : 7} -->' ],
		];
	}

	public function test_an_upload_a_block_inside_another_names_is_kept(): void {
		$this->recorded = [ 40 => [ 7, 8 ] ];
		$this->posts    = [ 7 => self::attachment(), 8 => self::attachment() ];
		$this->contents = [ '<!-- wp:group --><!-- wp:slider {"slides":[{"id":7e0}]} --><!-- /wp:group -->' ];

		Functions\when( 'parse_blocks' )->justReturn( [
			[
				'blockName'   => 'core/group',
				'attrs'       => [],
				'innerBlocks' => [ [ 'blockName' => 'acme/slider', 'attrs' => [ 'slides' => [ [ 'id' => 7.0 ] ] ], 'innerBlocks' => [] ] ],
			],
		] );

		$this->assertSame( [ 40 => [ 8 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_an_id_inside_a_longer_number_lists_nothing(): void {
		$this->recorded = [ 40 => [ 7 ] ];
		$this->posts    = [ 7 => self::attachment() ];
		$this->contents = [ '[gallery ids="17,70,170"] [gallery ids = "27 71"] [gallery columns="7"] <!-- wp:image {"id":77} --> <!-- wp:image {"id": 70, "width": 7} --> <!-- wp:gallery {"ids":[71,27]} --> 7 days' ];

		$this->assertSame( [ 40 => [ 7 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	public function test_every_upload_is_kept_when_the_listings_cannot_be_read(): void {
		$this->recorded        = [ 40 => [ 7 ] ];
		$this->posts           = [ 7 => self::attachment() ];
		$this->failingContents = true;

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	#[DataProvider( 'lookups' )]
	public function test_every_upload_is_kept_when_any_lookup_fails( string $table ): void {
		$this->recorded = [ 40 => [ 7 ] ];
		$this->posts    = [ 7 => self::attachment() ];
		$this->failing  = [ $table ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	public static function lookups(): array {
		return [ [ 'wp_postmeta' ], [ 'wp_usermeta' ], [ 'wp_termmeta' ], [ 'wp_options' ], [ 'wp_posts' ] ];
	}

	#[DataProvider( 'fields' )]
	public function test_an_upload_a_field_links_to_by_its_address_is_kept( string $table ): void {
		$this->recorded         = [ 40 => [ 7, 8 ] ];
		$this->posts            = [ 7 => self::attachment(), 8 => self::attachment() ];
		$this->files            = [ 7 => '2026/12/quote.pdf', 8 => '2026/12/plan.pdf' ];
		$this->linked[ $table ] = [ '<a href="https://example.nz/wp-content/uploads/2026/12/quote.pdf">Quote</a>' ];

		$this->assertSame( [ 40 => [ 8 ] ], EntryFiles::deletable( [ 40 ] ) );
	}

	#[DataProvider( 'fields' )]
	public function test_every_upload_is_kept_when_a_lookup_of_its_address_fails( string $table ): void {
		$this->recorded     = [ 40 => [ 7 ] ];
		$this->posts        = [ 7 => self::attachment() ];
		$this->files        = [ 7 => '2026/12/quote.pdf' ];
		$this->failingLinks = [ $table ];

		$this->assertSame( [], EntryFiles::deletable( [ 40 ] ) );
	}

	public static function fields(): array {
		return [ [ 'wp_postmeta' ], [ 'wp_usermeta' ], [ 'wp_termmeta' ], [ 'wp_options' ] ];
	}

	public function test_an_address_is_looked_for_outside_the_entries_and_files_themselves(): void {
		$this->recorded = [ 40 => [ 7 ] ];
		$this->posts    = [ 7 => self::attachment() ];
		$this->files    = [ 7 => '2026/12/quote.pdf' ];

		EntryFiles::deletable( [ 40 ] );

		$this->assertContains( [ 'SELECT 1 FROM wp_postmeta WHERE post_id NOT IN (%d, %d) AND meta_value LIKE %s LIMIT 1', [ 40, 7, '%2026/12/quote%' ] ], $this->queries );
		$this->assertContains( [ 'SELECT 1 FROM wp_options WHERE option_value LIKE %s LIMIT 1', [ '%2026/12/quote%' ] ], $this->queries );
	}

	public function test_references_are_looked_up_outside_the_entries_and_files_themselves(): void {
		$this->recorded = [ 40 => [ 7 ], 41 => [] ];
		$this->posts    = [ 7 => self::attachment() ];

		EntryFiles::deletable( [ 40, 41 ] );

		[ $post_sql, $post_values ] = $this->queries[0];
		[ $user_sql, $user_values ] = $this->queries[1];

		$this->assertStringContainsString( 'FROM wp_postmeta WHERE post_id NOT IN (%d, %d, %d) AND ( meta_value IN (%s) OR meta_value LIKE %s OR meta_value LIKE %s )', $post_sql );
		$this->assertSame( [ 40, 41, 7, '7', '%"7"%', '%i:7;%' ], $post_values );
		$this->assertStringContainsString( 'FROM wp_usermeta WHERE ( meta_value IN (%s) OR meta_value LIKE %s OR meta_value LIKE %s )', $user_sql );
		$this->assertSame( [ '7', '%"7"%', '%i:7;%' ], $user_values );
		$this->assertStringContainsString( 'FROM wp_termmeta', $this->queries[2][0] );
	}

	private function isRead( string $sql, string $content ): bool {
		$likes   = array_map( fn( mixed $like ): string => trim( (string) $like, '%' ), array_slice( $this->asked, 2 ) );
		$content = str_contains( $sql, 'LOWER(post_content)' ) ? strtolower( $content ) : $content;

		return str_contains( $content, $likes[0] ) && array_any( array_slice( $likes, 1 ), fn( string $like ): bool => str_contains( $content, $like ) );
	}

	private static function attributes( string $text ): array {
		preg_match_all( '/([\w-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s\'"]+))(?:\s|$)/', $text, $found, PREG_SET_ORDER );

		return array_column( array_map( fn( array $match ): array => [ strtolower( $match[1] ), end( $match ) ], $found ), 1, 0 );
	}

	private static function blocks( string $content ): array {
		preg_match_all( '/<!--\s+wp:\S+\s+(\{.*?\})\s+\/?-->/s', $content, $found );

		return array_map( fn( string $settings ): array => [ 'attrs' => json_decode( $settings, true ) ?? [], 'innerBlocks' => [] ], $found[1] );
	}

	private function submission( int $entry_id, array $uploads ): Submission {
		$submission          = new Submission( Form::fromArray( [ 'key' => 'form_files' ] ), [], [] );
		$submission->entryId = $entry_id;
		$submission->uploads = $uploads;

		Forms::begin( $submission );

		return $submission;
	}

	private static function attachment( int $parent = 0, string $stored = '2024-03-01 09:59:58', int $author = 0 ): object {
		return (object) [
			'post_type'     => 'attachment',
			'post_parent'   => $parent,
			'post_author'   => (string) $author,
			'post_date_gmt' => $stored,
		];
	}

	private static function entry(): object {
		return (object) [
			'post_type'     => 'af_entry',
			'post_parent'   => 0,
			'post_date_gmt' => '2024-03-01 10:00:00',
		];
	}
}
