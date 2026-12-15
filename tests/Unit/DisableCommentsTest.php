<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Features\DisableComments;
use Tomorrow\WordPress\Tests\TestCase;

class DisableCommentsTest extends TestCase {

	private const POST = 1;

	private const PRODUCT = 2;

	private DisableComments $feature;

	protected function setUp(): void {
		parent::setUp();

		$this->feature = new DisableComments();

		Functions\when( 'get_post_type' )->alias( fn ( int $id ): string => self::PRODUCT === $id ? 'product' : 'post' );
	}

	public function test_an_open_post_is_closed_and_its_comments_hidden(): void {
		$this->assertFalse( $this->feature->close( true, self::POST ) );
		$this->assertSame( [], $this->feature->hideExisting( [ 'comment' ], self::POST ) );
		$this->assertSame( 0, $this->feature->hideCount( 4, self::POST ) );
	}

	public function test_product_reviews_keep_their_own_setting(): void {
		$this->assertTrue( $this->feature->close( true, self::PRODUCT ) );
		$this->assertFalse( $this->feature->close( false, self::PRODUCT ) );
		$this->assertSame( [ 'review' ], $this->feature->hideExisting( [ 'review' ], self::PRODUCT ) );
		$this->assertSame( 4, $this->feature->hideCount( 4, self::PRODUCT ) );
	}

	public function test_every_post_type_but_products_loses_comment_support(): void {
		$removed = [];

		Functions\when( 'get_post_types' )->justReturn( [ 'post', 'product', 'project' ] );
		Functions\when( 'remove_post_type_support' )->alias( function ( string $type, string $feature ) use ( &$removed ): void {
			$removed[] = "{$type}:{$feature}";
		} );

		$this->feature->removeSupport();

		$this->assertSame( [ 'post:comments', 'post:trackbacks', 'project:comments', 'project:trackbacks' ], $removed );
	}
}
