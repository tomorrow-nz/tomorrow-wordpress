<?php

namespace Tomorrow\WordPress\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Keys {

	/**
	 * Public keys a release may be signed with, base64 encoded: the everyday key, the spare, then the weekly audit's on pi-5. With none, nothing is ever installed.
	 */
	const PUBLIC = [
		'jI5b+ZMCMBjY2hlu9XZZwIK1AWREnGQ4S9TgtvEqcjo=',
		'ToZT9zGXXQHP9yjWYIsN4rJm439vBRJZpnUjOSTkAIk=',
		'QJemSOkDG5Wqofcgo9wTzA7DfQrAi4GCckJ/6MrbCNg=',
	];
}
