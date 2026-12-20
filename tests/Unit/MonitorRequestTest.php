<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tomorrow\WordPress\Monitor\Context;
use Tomorrow\WordPress\Monitor\Request;
use Tomorrow\WordPress\Tests\MonitorTestCase;

class MonitorRequestTest extends MonitorTestCase {

	#[DataProvider( 'requests' )]
	public function test_the_request_keeps_parameter_names_and_drops_their_values( string $method, string $address, string $expected ): void {
		$_SERVER['REQUEST_METHOD'] = $method;
		$_SERVER['REQUEST_URI']    = $address;

		$this->assertSame( $expected, Request::line() );
	}

	public static function requests(): array {
		return [
			[ 'GET', '/shop/', 'GET /shop/' ],
			[ 'GET', '/?s=private+search&page=2', 'GET /?s=…&page=…' ],
			[ 'POST', '/wp-login.php?action=rp&key=abc123&login=sam', 'POST /wp-login.php?action=…&key=…&login=…' ],
			[ 'GET', '/?filter[colour]=red&flag', 'GET /?filter[colour]=…&flag' ],
			[ 'GET', '/unsubscribe/sam@example.nz/', 'GET /unsubscribe/[email]/' ],
			[ 'GET', '/?sam%40example.nz&page=2', 'GET /?[email]&page=…' ],
			[ 'get<script>', '/a', 'OTHER /a' ],
			[ 'delete', '/a', 'DELETE /a' ],
		];
	}

	public function test_a_run_with_no_request_says_so(): void {
		unset( $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'] );

		$this->assertSame( 'No request', Request::line() );
	}

	public function test_it_says_which_part_of_wordpress_was_asked_for(): void {
		$this->assertSame( Context::FrontEnd, Context::current() );

		$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/posts?per_page=5';
		$this->assertSame( Context::Rest, Context::current() );

		Functions\when( 'is_admin' )->justReturn( true );
		$_SERVER['REQUEST_URI'] = '/wp-admin/edit.php';
		$this->assertSame( Context::Admin, Context::current() );

		Functions\when( 'wp_doing_ajax' )->justReturn( true );
		$this->assertSame( Context::Ajax, Context::current() );

		Functions\when( 'wp_doing_cron' )->justReturn( true );
		$this->assertSame( Context::Cron, Context::current() );
	}
}
