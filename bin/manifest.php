<?php

use Tomorrow\WordPress\Updates\Release;

/**
 * Sign a release for a channel, in the form Release::open() reads.
 */
function sign_manifest( array $release, string $secret_key ): string {
	$contents = json_encode( $release, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES );

	return json_encode( [
		'release'   => $contents,
		'signature' => base64_encode( sodium_crypto_sign_detached( Release::PURPOSE . $contents, $secret_key ) ),
	], JSON_THROW_ON_ERROR );
}
