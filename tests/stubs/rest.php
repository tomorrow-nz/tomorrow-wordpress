<?php

if ( ! class_exists( 'WP_REST_Request' ) ) {
	/**
	 * Just enough of the REST request to see what a report asked for.
	 */
	class WP_REST_Request {

		private array $query = [];

		public function __construct(
			public string $method = '',
			public string $route = '',
		) {}

		public function set_query_params( array $params ): void {
			$this->query = $params;
		}

		public function get_query_params(): array {
			return $this->query;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {

		public function __construct(
			private mixed $data = null,
			private int $status = 200,
		) {}

		public function get_data(): mixed {
			return $this->data;
		}

		public function is_error(): bool {
			return $this->status >= 400;
		}
	}
}
