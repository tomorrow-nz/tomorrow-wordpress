<?php

namespace Tomorrow;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

class AdvancedForms {
	public function __construct() {
		// Prefill form fields from URL parameters.
		if ( ! empty( $_GET ) ) {
			add_filter( 'af/field/prefill_value', [ $this, 'prefill_form_fields_from_url' ], 10, 4 );
		}
	}

	public function prefill_form_fields_from_url( $value, $field, $form, $args ) {
		$field_name = $field['name'];

		// Check if a URL parameter exists that matches the form field name.
		if ( isset( $_GET[ $field_name ] ) ) {
			return sanitize_text_field( $_GET[ $field_name ] );
		}

		return $value;
	}

	/**
	 * Initialise the class.
	 */
	public static function init() {
		new self();
	}
}
