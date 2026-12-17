<?php

namespace Tomorrow\Forms;

use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers Advanced Forms' admin-ajax submission, which a theme's own script posts a form to.
 */
final class AjaxSubmission {

	const ACTION = 'af_submission';

	const FORM_INPUT = 'af_form';

	public static function init(): void {
		add_action( 'wp_ajax_' . self::ACTION, [ self::class, 'submit' ] );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, [ self::class, 'submit' ] );
	}

	/**
	 * Run the post through the form's endpoint and reply in the shape Advanced Forms and ACF used.
	 */
	public static function submit(): void {
		$response = SubmissionController::submit( self::request() );

		if ( Reply::OK === $response->status ) {
			wp_send_json_success( $response->data );

			return;
		}

		wp_send_json_error( [ 'errors' => self::errors( (array) ( $response->data['errors'] ?? [] ) ) ], Reply::BAD_REQUEST );
	}

	private static function request(): WP_REST_Request {
		$posted  = (array) wp_unslash( $_POST );
		$request = new WP_REST_Request();

		$request->set_method( 'POST' );
		$request->set_url_params( [ 'key' => $posted[ self::FORM_INPUT ] ?? '' ] );
		$request->set_body_params( $posted );
		$request->set_file_params( $_FILES );
		$request->set_header( 'accept', 'application/json' );

		return $request;
	}

	/**
	 * ACF listed a field's error with the name of its input, and a form's with no input.
	 */
	private static function errors( array $errors ): array {
		$fields = (array) ( $errors['fields'] ?? [] );
		$listed = array_map( fn ( string $message ): array => [ 'message' => $message ], (array) ( $errors['form'] ?? [] ) );

		$inputs = self::inputs();

		foreach ( $fields as $key => $message ) {
			$listed[] = [
				'input'   => $inputs[ $key ] ?? sprintf( '%s[%s]', Validator::INPUT_PREFIX, $key ),
				'message' => $message,
			];
		}

		return $listed;
	}

	private static function inputs(): array {
		$posted = (array) ( wp_unslash( $_POST )[ Validator::INPUT_PREFIX ] ?? [] );
		$fields = Nested::flat( Forms::submission()?->fields ?? [], $posted );

		return array_combine( array_column( $fields, Nested::ERROR_KEY ), array_map( Nested::inputName( ... ), $fields ) );
	}
}
