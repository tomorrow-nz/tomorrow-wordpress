<?php

namespace Tomorrow\Forms;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The REST endpoint a multi-page form asks before moving on from a page: does this page validate?
 */
final class PageController {

	const ROUTE = '/forms/' . FormRequest::KEY_PATTERN . '/validate';

	const PAGE_PARAM = '_page';

	const FILES = 'files';

	public static function init(): void {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	public static function register(): void {
		register_rest_route(
			Forms::REST_NAMESPACE,
			self::ROUTE,
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ self::class, 'validate' ],
				'permission_callback' => '__return_true',
			]
		);
	}

	public static function validate( WP_REST_Request $request ): WP_REST_Response {
		$reply = self::check( $request );

		return new WP_REST_Response( $reply->body, $reply->status );
	}

	private static function check( WP_REST_Request $request ): Reply {
		$opened = FormRequest::open( $request );
		$fields = $opened instanceof Reply ? $opened : $opened->fields();

		if ( $fields instanceof Reply ) {
			return $fields;
		}

		$page = Pages::of( $fields )[ self::index( $request ) ] ?? null;

		if ( null === $page ) {
			return FormRequest::stale();
		}

		$submission = SubmissionPipeline::draft( $opened->form, $opened->args, FieldResolver::inputs( $fields ), $opened->posted() );

		Validator::validate( $submission );

		$on_page = self::onPage( $page, $submission );
		$files   = array_filter( $on_page, fn ( array $field ): bool => FieldType::isUpload( $field['type'] ) );
		$errors  = self::errors( $submission, array_diff_key( $on_page, $files ) );
		$reply   = $errors ? Responder::invalidFields( $errors ) : new Reply( Reply::OK, [ 'valid' => true ] );

		return new Reply( $reply->status, $reply->body + [ self::FILES => (object) self::errors( $submission, $files ) ] );
	}

	private static function index( WP_REST_Request $request ): int {
		$index = $request->get_param( self::PAGE_PARAM );

		return is_scalar( $index ) && ctype_digit( (string) $index ) ? (int) $index : -1;
	}

	/**
	 * The page's fields with their sub-fields. Files are not sent until the form is submitted, so the browser
	 * checks a required file field itself and shows the wording given here.
	 */
	private static function onPage( array $page, Submission $submission ): array {
		return array_filter(
			Nested::flat( $submission->fields ),
			fn ( array $field ): bool => in_array( $field[ Nested::ROOT ], $page['keys'], true )
		);
	}

	private static function errors( Submission $submission, array $fields ): array {
		return array_intersect_key( $submission->fieldErrors, array_flip( array_column( $fields, Nested::ERROR_KEY ) ) );
	}
}
