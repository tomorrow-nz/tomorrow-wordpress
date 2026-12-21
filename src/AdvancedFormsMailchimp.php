<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Advanced Forms Pro asks Mailchimp for every audience each time it loads a form that subscribes to one, so a page showing that form waits on Mailchimp. Only wp-admin lists them.
 */
final class AdvancedFormsMailchimp {

	private const LIST_FILTER = 'acf/load_field/name=form_mailchimp_list';

	private const LOOKUP = 'populate_mailchimp_list_choices';

	private const INTEGRATIONS = 'pro_admin_integrations';

	private const INTEGRATIONS_CLASS = 'AF_Pro_Admin_Integrations';

	#[Hook( 'acf/init', Hook::LAST )]
	public function skipLookup(): void {
		$integrations = self::integrations();

		if ( null === $integrations || self::isAdminScreen() ) {
			return;
		}

		remove_filter( self::LIST_FILTER, [ $integrations, self::LOOKUP ] );
	}

	private static function integrations(): ?object {
		if ( ! function_exists( 'AF' ) ) {
			return null;
		}

		$integrations = AF()->classes[ self::INTEGRATIONS ] ?? null;

		return is_a( $integrations, self::INTEGRATIONS_CLASS ) ? $integrations : null;
	}

	private static function isAdminScreen(): bool {
		return is_admin() && ! wp_doing_ajax();
	}
}
