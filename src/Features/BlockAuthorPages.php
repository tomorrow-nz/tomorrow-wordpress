<?php

namespace Tomorrow\WordPress\Features;

use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'block-author-pages',
	label: 'Turn off author pages',
	description: 'Author pages reveal usernames. Leave this off if the site links to its authors.',
	page: Page::Security,
	group: 'Security',
)]
final class BlockAuthorPages {

	#[Hook( 'template_redirect', 1 )]
	public function notFound(): void {
		if ( ! is_author() ) {
			return;
		}

		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
