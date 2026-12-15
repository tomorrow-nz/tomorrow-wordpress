<?php

namespace Tomorrow\WordPress\Admin;

use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tabs on Settings > Tomorrow®, each drawn by the file of the same name in views/tabs.
 */
enum Tab: string {

	case Features = 'features';

	case Updates = 'updates';

	case Packages = 'packages';

	case Debugging = 'debugging';

	public static function current(): self {
		$tab = $_GET['tab'] ?? '';

		return self::tryFrom( is_string( $tab ) ? $tab : '' ) ?? self::Features;
	}

	public function url(): string {
		return admin_url( 'options-general.php?page=' . Plugin::SLUG . "&tab={$this->value}" );
	}

	public function view(): string {
		return Plugin::path( "views/tabs/{$this->value}.php" );
	}
}
