<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Tests\TestCase;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Keys;
use Tomorrow\WordPress\Updates\Updater;

require_once dirname( __DIR__, 2 ) . '/bin/manifest.php';

class UpdaterTest extends TestCase {

	private const PACKAGE = 'https://github.com/tomorrow-nz/tomorrow-wordpress/releases/download/v1.2.3/tomorrow-wordpress.zip';

	private const CONTENTS = 'the signed zip';

	private string $secret;

	private Updater $updater;

	private array $release;

	private int $status = 200;

	private array $transients = [];

	private array $requests = [];

	private string $downloaded = self::CONTENTS;

	protected function setUp(): void {
		parent::setUp();

		$pair = sodium_crypto_sign_keypair();

		$this->secret  = sodium_crypto_sign_secretkey( $pair );
		$this->updater = new Updater( [ base64_encode( sodium_crypto_sign_publickey( $pair ) ) ] );
		$this->release = [
			'channel'      => 'stable',
			'version'      => '1.2.3',
			'sha256'       => hash( 'sha256', self::CONTENTS ),
			'requires'     => '6.8',
			'requires_php' => '8.4',
			'tested'       => '7.2',
		];

		Mockery::mock( 'overload:WP_Error' );
		Functions\when( 'get_site_transient' )->alias( fn ( string $key ): mixed => $this->transients[ $key ] ?? false );
		Functions\when( 'set_site_transient' )->alias( function ( string $key, mixed $value ): bool {
			$this->transients[ $key ] = $value;

			return true;
		} );
		Functions\when( 'delete_site_transient' )->alias( function ( string $key ): void {
			unset( $this->transients[ $key ] );
		} );
		Functions\when( 'wp_remote_get' )->alias( function ( string $url, array $args ): array {
			$this->requests[] = [ $url, $args['user-agent'] ];

			return [];
		} );
		Functions\when( 'wp_remote_retrieve_response_code' )->alias( fn (): int => $this->status );
		Functions\when( 'wp_remote_retrieve_body' )->alias( fn (): string => sign_manifest( $this->release, $this->secret ) );
		Functions\when( 'is_wp_error' )->alias( fn ( mixed $value ): bool => $value instanceof \WP_Error );
		Functions\when( 'wp_delete_file' )->alias( 'unlink' );
		Functions\when( 'download_url' )->alias( function (): string {
			$file = tempnam( sys_get_temp_dir(), 'release' );

			file_put_contents( $file, $this->downloaded );

			return $file;
		} );
	}

	public function test_a_signed_release_is_offered(): void {
		$update = $this->offer();

		$this->assertSame( '1.2.3', $update['version'] );
		$this->assertSame( self::PACKAGE, $update['package'] );
	}

	public function test_the_offer_says_what_the_release_needs_and_was_tested_with(): void {
		$update = $this->offer();

		$this->assertSame( '6.8', $update['requires'] );
		$this->assertSame( '8.4', $update['requires_php'] );
		$this->assertSame( '7.2', $update['tested'] );
	}

	public function test_a_release_signed_before_tested_versions_were_recorded_is_still_offered(): void {
		unset( $this->release['tested'] );

		$this->assertSame( '', $this->offer()['tested'] );
	}

	public function test_the_plugin_header_says_which_wordpress_it_was_tested_with(): void {
		$header = file_get_contents( dirname( __DIR__, 2 ) . '/tomorrow-wordpress.php' );

		$this->assertMatchesRegularExpression( '/^ \* Tested up to: \d+\.\d+$/m', $header );
	}

	public function test_other_plugins_are_left_alone(): void {
		$this->assertFalse( $this->updater->offer( false, [], 'akismet/akismet.php' ) );
		$this->assertSame( 'theirs', $this->updater->download( 'theirs', 'https://example.com/a.zip', (object) [], [ 'plugin' => 'akismet/akismet.php' ] ) );
		$this->assertSame( [], $this->requests );
	}

	public function test_a_release_signed_by_someone_else_is_refused(): void {
		$this->secret = sodium_crypto_sign_secretkey( sodium_crypto_sign_keypair() );

		$this->assertFalse( $this->offer() );
		$this->assertStringContainsString( 'not signed', $this->updater->check()['error'] );
	}

	public function test_a_manifest_changed_after_signing_is_refused(): void {
		$envelope = json_decode( sign_manifest( $this->release, $this->secret ), true );

		$envelope['release'] = str_replace( '1.2.3', '9.9.9', $envelope['release'] );

		$this->transients[ Updater::CACHE_KEY ] = json_encode( $envelope );

		$this->assertFalse( $this->offer() );
	}

	public function test_the_shipped_keys_are_three_different_public_keys(): void {
		$keys = array_map( base64_decode( ... ), Keys::PUBLIC );

		$this->assertCount( 3, array_unique( $keys ) );
		$this->assertSame( [ SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ], array_unique( array_map( strlen( ... ), $keys ) ) );
	}

	public function test_nothing_is_trusted_without_a_key(): void {
		$this->assertFalse( new Updater( [] )->offer( false, [], Plugin::BASENAME ) );
	}

	public function test_an_early_release_cannot_be_served_to_stable_sites(): void {
		$this->release['channel'] = 'early';

		$this->assertFalse( $this->offer() );
		$this->assertStringContainsString( 'another channel', $this->updater->check()['error'] );
	}

	public function test_damaged_or_missing_manifests_offer_nothing(): void {
		foreach ( [ '', 'not json', '[]', '"text"', '{"release":[],"signature":[]}', '{"release":"{}","signature":"aaaa"}' ] as $manifest ) {
			$this->transients[ Updater::CACHE_KEY ] = $manifest;

			$this->assertFalse( $this->offer(), $manifest );
		}
	}

	public function test_an_incomplete_release_is_refused(): void {
		foreach ( [ [ 'version' => '1.2' ], [ 'version' => '1.2.3/../../evil' ], [ 'sha256' => 'abc' ] ] as $change ) {
			$this->transients = [];
			$this->transients[ Updater::CACHE_KEY ] = sign_manifest( $change + $this->release, $this->secret );

			$this->assertFalse( $this->offer() );
		}
	}

	public function test_a_failed_request_is_remembered_briefly(): void {
		$this->status = 500;

		$this->assertFalse( $this->offer() );
		$this->assertFalse( $this->offer() );
		$this->assertCount( 1, $this->requests );
	}

	public function test_the_channel_decides_where_to_look_and_github_is_not_told_the_site(): void {
		$this->release['channel'] = 'early';

		$this->options[ Channel::OPTION ] = 'early';

		$this->assertSame( '1.2.3', $this->offer()['version'] );

		[ $url, $user_agent ] = $this->requests[0];

		$this->assertSame( 'https://github.com/tomorrow-nz/tomorrow-wordpress/releases/download/channels/early.json', strtok( $url, '?' ) );
		$this->assertSame( 'Tomorrow WordPress', $user_agent );
	}

	public function test_each_check_gets_past_githubs_cache(): void {
		$this->offer();

		$this->assertMatchesRegularExpression( '/\.json\?t=\d+$/', $this->requests[0][0] );
	}

	public function test_a_check_time_saved_in_local_time_is_corrected(): void {
		$this->options['gmt_offset'] = 13;

		$checked = time() - 60;

		$this->assertSame( $checked, $this->updater->correctCheckTime( (object) [ 'last_checked' => $checked + 13 * HOUR_IN_SECONDS ] )->last_checked );
		$this->assertSame( $checked, $this->updater->correctCheckTime( (object) [ 'last_checked' => $checked ] )->last_checked );
		$this->assertFalse( $this->updater->correctCheckTime( false ) );
	}

	public function test_the_signed_file_is_handed_to_wordpress(): void {
		$file = $this->download( self::PACKAGE );

		$this->assertSame( self::CONTENTS, file_get_contents( $file ) );
	}

	public function test_a_file_that_is_not_the_signed_one_is_refused(): void {
		$this->downloaded = 'something else';

		$this->assertInstanceOf( \WP_Error::class, $this->download( self::PACKAGE ) );
	}

	public function test_a_package_from_anywhere_else_is_refused(): void {
		$this->assertInstanceOf( \WP_Error::class, $this->download( 'https://example.com/tomorrow-wordpress.zip' ) );
	}

	private function offer(): mixed {
		return $this->updater->offer( false, [], Plugin::BASENAME );
	}

	private function download( string $package ): mixed {
		return $this->updater->download( false, $package, (object) [], [ 'plugin' => Plugin::BASENAME ] );
	}
}
