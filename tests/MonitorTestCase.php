<?php

namespace Tomorrow\WordPress\Tests;

use Brain\Monkey\Functions;
use Tomorrow\WordPress\Monitor\Webhook;

abstract class MonitorTestCase extends TestCase {

	protected const WEBHOOK = 'https://hooks.example.test/services/T0000/B0000/abcdefghijklmnop12345678';

	protected const ERROR = [
		'type'    => E_ERROR,
		'message' => 'Call to undefined function render_menu()',
		'file'    => ABSPATH . 'wp-content/themes/shop-theme/functions.php',
		'line'    => 42,
	];

	protected string $host = 'example.nz';

	protected array $posts = [];

	protected mixed $answer = [ 'response' => [ 'code' => 200 ] ];

	protected function setUp(): void {
		parent::setUp();

		$this->host   = 'example.nz';
		$this->posts  = [];
		$this->answer = [ 'response' => [ 'code' => 200 ] ];

		$_ENV[ Webhook::KEY ] = self::WEBHOOK;
		$_SERVER              = [ 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/shop/' ] + $_SERVER;

		Functions\when( 'home_url' )->alias( fn ( string $path = '' ): string => "https://{$this->host}{$path}" );
		Functions\when( 'wp_parse_url' )->alias( parse_url( ... ) );
		Functions\when( 'wp_get_environment_type' )->justReturn( 'production' );
		Functions\when( 'wp_normalize_path' )->returnArg();
		Functions\when( 'trailingslashit' )->alias( fn ( string $path ): string => rtrim( $path, '/' ) . '/' );
		Functions\when( 'get_theme_root' )->justReturn( ABSPATH . 'wp-content/themes' );
		Functions\when( 'wp_specialchars_decode' )->returnArg();
		Functions\when( 'wp_get_wp_version' )->justReturn( '7.2' );
		Functions\when( 'get_file_data' )->justReturn( [ 'value' => '0.8.0' ] );
		Functions\when( 'wp_date' )->alias( fn ( string $format, ?int $time = null ): string => gmdate( $format, $time ?? 1797822240 ) );
		Functions\when( 'wp_doing_cron' )->justReturn( false );
		Functions\when( 'wp_is_maintenance_mode' )->justReturn( false );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'is_admin' )->justReturn( false );
		Functions\when( 'rest_get_url_prefix' )->justReturn( 'wp-json' );
		Functions\when( 'wp_json_encode' )->alias( json_encode( ... ) );
		Functions\when( 'is_wp_error' )->alias( fn ( mixed $thing ): bool => is_object( $thing ) );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( fn ( array $answer ): int => $answer['response']['code'] );
		Functions\when( 'wp_remote_post' )->alias( function ( string $url, array $request ): mixed {
			$this->posts[] = [ 'url' => $url ] + $request;

			return $this->answer;
		} );

		$this->options['blogname'] = 'Example & Co';
	}

	protected function tearDown(): void {
		unset( $_ENV[ Webhook::KEY ], $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['QUERY_STRING'] );

		parent::tearDown();
	}

	/**
	 * Where WordPress keeps plugins and themes. Constants last for the whole run, so only a test in its own process may call this.
	 */
	protected function define_folders(): void {
		define( 'WP_PLUGIN_DIR', ABSPATH . 'wp-content/plugins' );
		define( 'WPMU_PLUGIN_DIR', ABSPATH . 'wp-content/mu-plugins' );
		define( 'WPINC', 'wp-includes' );
	}

	/**
	 * @return array[] The messages posted to the webhook, decoded.
	 */
	protected function messages(): array {
		return array_map( fn ( array $post ): array => json_decode( $post['body'], true ), $this->posts );
	}

	protected function text( array $message ): string {
		return (string) json_encode( $message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
