<?php

namespace Tomorrow\WordPress;

use ReflectionClass;
use Throwable;
use Tomorrow\WordPress\Features\BlockAuthorPages;
use Tomorrow\WordPress\Features\BrandLogin;
use Tomorrow\WordPress\Features\ClassicEditor;
use Tomorrow\WordPress\Features\CleanSvgUploads;
use Tomorrow\WordPress\Features\DisableApplicationPasswords;
use Tomorrow\WordPress\Features\DisableComments;
use Tomorrow\WordPress\Features\DisableFileEditor;
use Tomorrow\WordPress\Features\DisableXmlRpc;
use Tomorrow\WordPress\Features\EnvironmentBadge;
use Tomorrow\WordPress\Features\HideAcf;
use Tomorrow\WordPress\Features\HideTestSites;
use Tomorrow\WordPress\Features\HideUsers;
use Tomorrow\WordPress\Features\HideVersion;
use Tomorrow\WordPress\Features\HoldLocalEmail;
use Tomorrow\WordPress\Features\KeepFullSizeImages;
use Tomorrow\WordPress\Features\LimitLoginAttempts;
use Tomorrow\WordPress\Features\LimitRevisions;
use Tomorrow\WordPress\Features\MoveLogin;
use Tomorrow\WordPress\Features\RemoveEmoji;
use Tomorrow\WordPress\Features\SecurityHeaders;
use Tomorrow\WordPress\Features\TidyDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every feature, and whether each is on: the theme decides first, then the saved setting, then the default.
 */
final class Features {

	private const CLASSES = [
		DisableXmlRpc::class,
		HideUsers::class,
		DisableFileEditor::class,
		HideVersion::class,
		DisableApplicationPasswords::class,
		BlockAuthorPages::class,
		LimitLoginAttempts::class,
		MoveLogin::class,
		SecurityHeaders::class,
		EnvironmentBadge::class,
		BrandLogin::class,
		TidyDashboard::class,
		HideAcf::class,
		HoldLocalEmail::class,
		LimitRevisions::class,
		RemoveEmoji::class,
		ClassicEditor::class,
		DisableComments::class,
		HideTestSites::class,
		KeepFullSizeImages::class,
		CleanSvgUploads::class,
	];

	/**
	 * What a theme's own copy of tomorrow/wordpress-bootstrap already does, so switching it off here would change nothing.
	 */
	private const BOOTSTRAP = [ 'disable-xmlrpc', 'hide-users', 'remove-emoji' ];

	private static array $overrides = [];

	/**
	 * Keep a feature on from theme code, which locks its setting.
	 */
	public static function enable( string $key ): void {
		self::$overrides[ $key ] = true;
	}

	/**
	 * Keep a feature off from theme code, which locks its setting.
	 */
	public static function disable( string $key ): void {
		self::$overrides[ $key ] = false;
	}

	/**
	 * Start the features that are on, once the theme has had its say. One that fails is logged and skipped, so it cannot take the site down.
	 */
	#[Hook( 'after_setup_theme', Hook::LAST )]
	public function start(): void {
		if ( class_exists( 'Tomorrow\TimberSite', false ) && ! Library::isLoaded() ) {
			self::$overrides += array_fill_keys( self::BOOTSTRAP, true );
		}

		array_map( self::takeOver( ... ), self::all() );

		foreach ( array_filter( self::all(), self::isEnabled( ... ) ) as $class => $feature ) {
			try {
				Hook::register( new $class() );
			} catch ( Throwable $error ) {
				ActivityLog::writeDaily( "{$feature->label} could not start: {$error->getMessage()}" );
			}
		}
	}

	/**
	 * @return array<class-string, Feature>
	 */
	public static function all(): array {
		return array_combine( self::CLASSES, array_map( self::describe( ... ), self::CLASSES ) );
	}

	public static function find( string $key ): ?Feature {
		return array_find( self::all(), fn ( Feature $feature ): bool => $feature->key === $key );
	}

	public static function findByOption( string $option ): ?Feature {
		return array_find( self::all(), fn ( Feature $feature ): bool => $feature->option() === $option );
	}

	public static function isEnabled( Feature $feature ): bool {
		return self::$overrides[ $feature->key ] ?? self::saved( $feature ) ?? $feature->default;
	}

	public static function source( Feature $feature ): Source {
		return match ( true ) {
			isset( self::$overrides[ $feature->key ] ) => Source::Theme,
			null !== self::saved( $feature )           => Source::Setting,
			default                                    => Source::Standard,
		};
	}

	public static function save( Feature $feature, bool $enabled ): void {
		update_option( $feature->option(), $enabled ? '1' : '0' );
	}

	/**
	 * Switch on a feature whose old plugin is running, and save it, so the feature carries on once that plugin is deleted.
	 */
	private static function takeOver( Feature $feature ): void {
		$running = in_array( $feature->replaces, (array) get_option( 'active_plugins', [] ), true );

		if ( $feature->replaces && $running && null === self::saved( $feature ) ) {
			self::save( $feature, true );
		}
	}

	private static function saved( Feature $feature ): ?bool {
		$saved = get_option( $feature->option(), null );

		return null === $saved ? null : (bool) $saved;
	}

	private static function describe( string $class ): Feature {
		return new ReflectionClass( $class )->getAttributes( Feature::class )[0]->newInstance();
	}
}
