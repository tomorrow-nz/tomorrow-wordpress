<?php

namespace Tomorrow\WordPress\Updates;

use Tomorrow\WordPress\Plugin;
use UnexpectedValueException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A release from a channel's manifest. Only ever created from a manifest whose signature checks out.
 */
final readonly class Release {

	const REPOSITORY = 'https://github.com/tomorrow-nz/tomorrow-wordpress';

	const DOWNLOADS = self::REPOSITORY . '/releases/download';

	/**
	 * Signed along with the manifest, so a signature made for anything else is worthless here.
	 */
	const PURPOSE = "tomorrow-wordpress release\n";

	private function __construct(
		public string $version,
		public string $sha256,
		public string $requires,
		public string $requires_php,
		public string $tested,
	) {}

	/**
	 * @param string[] $keys
	 */
	public static function open( string $manifest, Channel $channel, array $keys ): self {
		$envelope  = json_decode( $manifest, true );
		$contents  = self::text( $envelope['release'] ?? '' );
		$signature = (string) base64_decode( self::text( $envelope['signature'] ?? '' ), true );

		if ( ! array_any( $keys, fn ( string $key ): bool => self::isSigned( $contents, $signature, $key ) ) ) {
			throw new UnexpectedValueException( 'The release is not signed by Tomorrow Studio.' );
		}

		$release = json_decode( $contents, true );

		if ( $channel->value !== ( $release['channel'] ?? '' ) ) {
			throw new UnexpectedValueException( 'The release is for another channel.' );
		}

		if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $release['version'] ?? '' ) || ! preg_match( '/^[0-9a-f]{64}$/', $release['sha256'] ?? '' ) ) {
			throw new UnexpectedValueException( 'The release is incomplete.' );
		}

		return new self( $release['version'], $release['sha256'], $release['requires'] ?? '', $release['requires_php'] ?? '', $release['tested'] ?? '' );
	}

	public function package(): string {
		return self::DOWNLOADS . "/v{$this->version}/" . Plugin::SLUG . '.zip';
	}

	public function url(): string {
		return self::REPOSITORY . "/releases/tag/v{$this->version}";
	}

	private static function text( mixed $value ): string {
		return is_string( $value ) ? $value : '';
	}

	private static function isSigned( string $contents, string $signature, string $key ): bool {
		return SODIUM_CRYPTO_SIGN_BYTES === strlen( $signature )
			&& sodium_crypto_sign_verify_detached( $signature, self::PURPOSE . $contents, base64_decode( $key, true ) );
	}
}
