<?php

namespace Tomorrow\WordPress\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tomorrow\WordPress\Monitor\Scrubber;
use Tomorrow\WordPress\Tests\MonitorTestCase;

class MonitorScrubberTest extends MonitorTestCase {

	#[DataProvider( 'secrets' )]
	public function test_anything_that_looks_like_a_secret_is_taken_out( string $text, string $expected ): void {
		$this->assertSame( $expected, Scrubber::clean( $text ) );
	}

	public static function secrets(): array {
		return [
			'email address'    => [ 'No account for sam@example.nz found', 'No account for [email] found' ],
			'named value'      => [ 'Login failed: password=hunter2 for the API', 'Login failed: password=[redacted] for the API' ],
			'array style'      => [ "Bad config 'api_key' => 'abc123'", "Bad config 'api_key' => '[redacted]'" ],
			'bearer token'     => [ 'Refused the header Bearer abc.def-ghi', 'Refused the header Bearer [redacted]' ],
			'long random text' => [ 'Token 9f8a7b6c5d4e3f2a1b0c9d8e7f6a5b4c was refused', 'Token [redacted] was refused' ],
			'query values'     => [ 'Could not fetch https://api.example.test/v1/orders?customer=42&page=2', 'Could not fetch https://api.example.test/v1/orders?customer=…&page=…' ],
			'address password' => [ 'Could not reach https://sam:hunter2@api.example.test/v1', 'Could not reach https://api.example.test/v1' ],
			'the webhook'      => [ 'Could not post to ' . self::WEBHOOK, 'Could not post to [webhook]' ],
			'ordinary message' => [ 'Call to undefined function render_menu()', 'Call to undefined function render_menu()' ],
			'class name'       => [ 'Class "Tomorrow\Shop\ProductCollectionRepository" not found', 'Class "Tomorrow\Shop\ProductCollectionRepository" not found' ],
		];
	}
}
