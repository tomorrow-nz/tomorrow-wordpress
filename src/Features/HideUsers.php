<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use WP_Error;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'hide-users',
	label: 'Hide the list of users from visitors',
	description: 'Stops usernames being read from the REST API and the sitemap.',
	help: 'People who are signed in are not affected.',
	page: Page::Security,
	group: 'Security',
	default: true,
)]
final class HideUsers {

	private const ROUTE = '/wp/v2/users';

	#[Hook( 'rest_request_before_callbacks' )]
	public function block( mixed $response, array $handler, WP_REST_Request $request ): mixed {
		if ( is_user_logged_in() || ! str_starts_with( strtolower( $request->get_route() ), self::ROUTE ) ) {
			return $response;
		}

		return new WP_Error( 'rest_user_cannot_view', 'Sorry, you are not allowed to list users.', [ 'status' => 401 ] );
	}

	#[Hook( 'wp_sitemaps_add_provider' )]
	public function removeFromSitemap( mixed $provider, string $name ): mixed {
		return 'users' === $name ? false : $provider;
	}
}
