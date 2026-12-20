<?php

namespace Tomorrow;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

class AdvancedForms {
	private const COMPILED_TYPES = [ 'textarea', 'wysiwyg' ];

	private const TEMPLATE_DELIMITERS = [ '{', '}' ];

	public function __construct() {
		// Prefill form fields from URL parameters.
		if ( ! empty( $_GET ) ) {
			add_filter( 'af/field/prefill_value', [ $this, 'prefill_form_fields_from_url' ], 10, 4 );
		}

		add_filter( 'af/field/before_render', [ $this, 'strip_template_delimiters' ], 20 );
		add_filter( 'af/form/field_attributes', [ $this, 'skip_template_compiling' ], 10, 2 );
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
	 * Take braces out of a value printed as element text, whichever of the URL, a post or the theme set it.
	 */
	public function strip_template_delimiters( $field ) {
		if ( self::is_compiled( $field ) && is_string( $field['value'] ?? null ) ) {
			$field['value'] = str_replace( self::TEMPLATE_DELIMITERS, '', $field['value'] );
		}

		return $field;
	}

	/**
	 * Mark the field with v-pre, so a theme's Vue app prints its value instead of compiling it.
	 */
	public function skip_template_compiling( $attributes, $field ) {
		if ( self::is_compiled( $field ) ) {
			$attributes['v-pre'] = true;
		}

		return $attributes;
	}

	/**
	 * Initialise the class.
	 */
	public static function init() {
		new self();
	}

	private static function is_compiled( $field ) {
		return is_array( $field ) && in_array( $field['type'] ?? '', self::COMPILED_TYPES, true );
	}
}
