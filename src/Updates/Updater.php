<?php

namespace Tomorrow\WordPress\Updates;

use RuntimeException;
use Tomorrow\WordPress\Changelog;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Library;
use Tomorrow\WordPress\Markdown;
use Tomorrow\WordPress\Plugin;
use UnexpectedValueException;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Updates the plugin through WordPress's own update screen and background updates, installing only what Tomorrow Studio has signed.
 */
final class Updater {

	const CACHE_KEY = 'tomorrow_wordpress_manifest';

	const CACHE_SECONDS = 300;

	const TIMEOUT = 5;

	const DRAIN_SECONDS = 5;

	const HTTP_OK = 200;

	const CHANGED = 'tomorrow_release_changed';

	const ALTERED = 'tomorrow_release_altered';

	const ERRORS = [ self::CHANGED, self::ALTERED ];

	const AUTO_UPDATES_OPTION = 'auto_update_plugins';

	const ENABLED_OPTION = 'tomorrow_wordpress_auto_update_enabled';

	/**
	 * @param string[] $keys
	 */
	public function __construct(
		private readonly array $keys = Keys::PUBLIC,
	) {}

	/**
	 * Answer WordPress's update check with the channel's latest release.
	 */
	#[Hook( 'update_plugins_github.com' )]
	public function offer( mixed $update, array $plugin, string $file ): mixed {
		if ( Plugin::BASENAME !== $file ) {
			return $update;
		}

		$release = $this->latest();

		return $release ? [
			'id'           => Release::REPOSITORY,
			'slug'         => Plugin::SLUG,
			'version'      => $release->version,
			'url'          => $release->url(),
			'package'      => $release->package(),
			'requires'     => $release->requires,
			'requires_php' => $release->requires_php,
			'tested'       => $release->tested,
		] : $update;
	}

	/**
	 * Download our own update ourselves, and refuse it unless it is exactly the file that was signed.
	 */
	#[Hook( 'upgrader_pre_download', Hook::LAST )]
	public function download( mixed $reply, string $package, object $upgrader, array $extra ): mixed {
		if ( Plugin::BASENAME !== ( $extra['plugin'] ?? '' ) ) {
			return $reply;
		}

		$release = $this->latest();

		if ( $release?->package() !== $package ) {
			return new WP_Error( self::CHANGED, 'This update is no longer the latest signed release. Check for updates again.' );
		}

		$file = download_url( $package );

		if ( is_wp_error( $file ) || hash_equals( $release->sha256, hash_file( 'sha256', $file ) ) ) {
			return $file;
		}

		wp_delete_file( $file );

		return new WP_Error( self::ALTERED, 'The downloaded update is not the file Tomorrow Studio signed, so it was not installed.' );
	}

	/**
	 * A new channel may offer a different release, so forget what the last one said.
	 */
	#[Hook( 'add_option_' . Channel::OPTION )]
	#[Hook( 'update_option_' . Channel::OPTION )]
	public function forget(): void {
		delete_site_transient( self::CACHE_KEY );
		delete_site_transient( 'update_plugins' );
	}

	/**
	 * Once WordPress is turning visitors away, let pages already loading finish before the files they need are replaced.
	 */
	#[Hook( 'upgrader_pre_install', 20 )]
	public function drain( mixed $response, array $extra ): mixed {
		if ( Plugin::BASENAME === ( $extra['plugin'] ?? '' ) && Library::isLoaded() && is_file( ABSPATH . '.maintenance' ) ) {
			sleep( self::DRAIN_SECONDS );
		}

		return $response;
	}

	/**
	 * Advanced Forms Pro saves the last check in local time, hours ahead, which makes WordPress skip its next one.
	 */
	#[Hook( 'site_transient_update_plugins' )]
	public function correctCheckTime( mixed $updates ): mixed {
		if ( is_object( $updates ) && ( $updates->last_checked ?? 0 ) > time() ) {
			$updates->last_checked -= (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		}

		return $updates;
	}

	/**
	 * WordPress forgets a plugin with no update waiting, and with it the auto-update toggle and "View details" link; keep it listed.
	 */
	#[Hook( 'site_transient_update_plugins' )]
	public function keepListed( mixed $updates ): mixed {
		if ( ! is_object( $updates ) || isset( $updates->response[ Plugin::BASENAME ] ) || isset( $updates->no_update[ Plugin::BASENAME ] ) ) {
			return $updates;
		}

		$updates->no_update = [
			Plugin::BASENAME => (object) [
				'id'          => Release::REPOSITORY,
				'slug'        => Plugin::SLUG,
				'plugin'      => Plugin::BASENAME,
				'new_version' => Plugin::version(),
				'url'         => Release::REPOSITORY,
				'package'     => '',
			],
		] + (array) ( $updates->no_update ?? [] );

		return $updates;
	}

	/**
	 * Fill the "View details" window ourselves, since WordPress.org knows nothing of the plugin.
	 */
	#[Hook( 'plugins_api' )]
	public function details( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action || Plugin::SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}

		return (object) [
			'name'          => Plugin::NAME,
			'slug'          => Plugin::SLUG,
			'version'       => $this->latest()?->version ?? Plugin::version(),
			'author'        => '<a href="https://tomorrowstudio.co.nz">Tomorrow Studio</a>',
			'homepage'      => Release::REPOSITORY,
			'download_link' => '',
			'requires'      => Plugin::header( 'Requires at least' ),
			'requires_php'  => Plugin::header( 'Requires PHP' ),
			'tested'        => Plugin::header( 'Tested up to' ),
			'last_updated'  => Changelog::releases()[0]['date'] ?? '',
			'banners'       => [
				'low'  => Plugin::url( 'assets/banner-772x250.png' ),
				'high' => Plugin::url( 'assets/banner-1544x500.png' ),
			],
			'sections'      => [
				'description' => self::view( 'description' ),
				'features'    => self::view( 'features' ),
				'changelog'   => self::changelog(),
			],
		];
	}

	private static function view( string $name ): string {
		ob_start();

		require Plugin::path( "views/details/{$name}.php" );

		return (string) ob_get_clean();
	}

	/**
	 * Turn auto-updates on the first time the plugin is activated; after that the toggle on the Plugins screen decides.
	 */
	public static function enableOnce(): void {
		if ( get_site_option( self::ENABLED_OPTION ) ) {
			return;
		}

		$enabled = (array) get_site_option( self::AUTO_UPDATES_OPTION, [] );

		update_site_option( self::AUTO_UPDATES_OPTION, array_values( array_unique( [ ...$enabled, Plugin::BASENAME ] ) ) );
		update_site_option( self::ENABLED_OPTION, 1 );
	}

	public static function isAutomatic(): bool {
		return in_array( Plugin::BASENAME, (array) get_site_option( self::AUTO_UPDATES_OPTION, [] ), true );
	}

	public static function lastChecked(): ?int {
		return get_site_transient( 'update_plugins' )->last_checked ?? null;
	}

	public static function changelog(): string {
		return Markdown::toHtml( str_replace( '# Changelog', '', (string) file_get_contents( Plugin::path( 'CHANGELOG.md' ) ) ) );
	}

	public function latest(): ?Release {
		return $this->check()['release'];
	}

	/**
	 * The channel's release, or why there is none. The signature is checked on every read, so a tampered cache gains nothing.
	 *
	 * @return array{release: ?Release, error: ?string}
	 */
	public function check(): array {
		try {
			return [ 'release' => Release::open( $this->manifest(), Channel::current(), $this->keys ), 'error' => null ];
		} catch ( UnexpectedValueException | RuntimeException $error ) {
			return [ 'release' => null, 'error' => $error->getMessage() ];
		}
	}

	private function manifest(): string {
		$cached = get_site_transient( self::CACHE_KEY );

		if ( is_string( $cached ) ) {
			return $cached ?: throw new RuntimeException( 'No release was found on GitHub.' );
		}

		$manifest = $this->fetch();

		set_site_transient( self::CACHE_KEY, $manifest, self::CACHE_SECONDS );

		return $manifest ?: throw new RuntimeException( 'No release was found on GitHub.' );
	}

	/**
	 * Asks under the plugin's own name: WordPress's default user agent would tell GitHub the site's address.
	 */
	private function fetch(): string {
		// GitHub caches the plain address, which hides a new release.
		$response = wp_remote_get( Channel::current()->url() . '?t=' . time(), [
			'timeout'    => self::TIMEOUT,
			'user-agent' => 'Tomorrow WordPress',
		] );

		return self::HTTP_OK === wp_remote_retrieve_response_code( $response ) ? wp_remote_retrieve_body( $response ) : '';
	}
}
