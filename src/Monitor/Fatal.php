<?php

namespace Tomorrow\WordPress\Monitor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A PHP error that ended a request, read from what PHP kept of it.
 */
final readonly class Fatal {

	const TYPES = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;

	const LENGTH = 500;

	private const NAMES = [
		E_ERROR             => 'E_ERROR',
		E_PARSE             => 'E_PARSE',
		E_CORE_ERROR        => 'E_CORE_ERROR',
		E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
		E_USER_ERROR        => 'E_USER_ERROR',
		E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
	];

	private const TRACE = "\nStack trace:";

	private const VOLATILE = [
		'/"[^"]*"|\'[^\']*\'/'           => 'Q',
		'/0x[0-9a-f]+|\b[0-9a-f]{8,}\b/i' => 'H',
		'/\d+/'                          => 'N',
	];

	private const UNKNOWN = 'Unknown';

	private const CORE = 'WordPress';

	private function __construct(
		private int $level,
		private string $message,
		private string $file,
		private int $line,
	) {}

	/**
	 * @param array{type: int, message: string, file: string, line: int}|null $error What error_get_last() returned.
	 */
	public static function from( ?array $error ): ?self {
		if ( ! ( ( $error['type'] ?? 0 ) & self::TYPES ) ) {
			return null;
		}

		return new self( $error['type'], (string) ( $error['message'] ?? '' ), (string) ( $error['file'] ?? '' ), (int) ( $error['line'] ?? 0 ) );
	}

	public function type(): string {
		return self::NAMES[ $this->level ];
	}

	/**
	 * The message without its stack trace, whose arguments can hold what a visitor typed.
	 */
	public function summary(): string {
		$text = Scrubber::clean( self::relative( explode( self::TRACE, $this->message )[0] ) );

		return mb_strlen( $text ) > self::LENGTH ? mb_substr( $text, 0, self::LENGTH ) . '…' : $text;
	}

	public function place(): string {
		return self::relative( $this->file ) . ":{$this->line}";
	}

	/**
	 * The plugin or theme the file is part of, by its folder.
	 */
	public function owner(): string {
		foreach ( self::folders() as $kind => $folder ) {
			if ( str_starts_with( $this->file, $folder ) ) {
				return sprintf( '%s (%s)', basename( explode( '/', substr( $this->file, strlen( $folder ) ) )[0], '.php' ), $kind );
			}
		}

		$core = array_filter( [ ABSPATH . WPINC . '/', ABSPATH . 'wp-admin/' ], fn ( string $folder ): bool => str_starts_with( $this->file, $folder ) );

		return $core ? self::CORE : self::UNKNOWN;
	}

	/**
	 * The same for every occurrence of one error, whatever numbers, ids and quoted values its message carries.
	 */
	public function fingerprint(): string {
		$shape = preg_replace( array_keys( self::VOLATILE ), array_values( self::VOLATILE ), $this->summary() );

		return md5( "{$this->level}|{$this->place()}|{$shape}" );
	}

	/**
	 * Whether the reporter itself failed, which reporting could only repeat.
	 */
	public function isOurs(): bool {
		return str_starts_with( $this->file, __DIR__ . '/' );
	}

	/**
	 * @return array<string, string>
	 */
	private static function folders(): array {
		$folders = [
			'plugin'          => WP_PLUGIN_DIR,
			'must-use plugin' => WPMU_PLUGIN_DIR,
			'theme'           => get_theme_root(),
		];

		return array_map( fn ( string $folder ): string => trailingslashit( wp_normalize_path( $folder ) ), $folders );
	}

	private static function relative( string $text ): string {
		return str_replace( array_unique( [ ABSPATH, trailingslashit( (string) realpath( ABSPATH ) ) ] ), '', $text );
	}
}
