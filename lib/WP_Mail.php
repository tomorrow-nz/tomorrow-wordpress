<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build and send a templated email through wp_mail(). Same calls as the anthonybudd/wp_mail package the themes used.
 */
class WP_Mail {

	private const CONTENT_TYPE = 'wp_mail_content_type';

	private const PLACEHOLDER = '/\{\{\s*(.+?)\s*\}\}/';

	private array $to = [];

	private array $cc = [];

	private array $bcc = [];

	private array $headers = [];

	private array $attachments = [];

	private bool $html = true;

	private string $subject = '';

	private string $from = '';

	private array $parts = [];

	public static function init(): self {
		return new self();
	}

	public function to( $to ): self {
		$this->to = (array) $to;

		return $this;
	}

	public function cc( $cc ): self {
		$this->cc = (array) $cc;

		return $this;
	}

	public function bcc( $bcc ): self {
		$this->bcc = (array) $bcc;

		return $this;
	}

	public function subject( $subject ): self {
		$this->subject = (string) $subject;

		return $this;
	}

	public function from( $from ): self {
		$this->from = (string) $from;

		return $this;
	}

	public function headers( $headers ): self {
		$this->headers = (array) $headers;

		return $this;
	}

	public function sendAsHTML( $html ): self {
		$this->html = (bool) $html;

		return $this;
	}

	public function attach( $paths ): self {
		$this->attachments = array_map( self::existing( ... ), (array) $paths );

		return $this;
	}

	public function templateHeader( $template, $variables = null ): self {
		return $this->part( 'header', $template, $variables );
	}

	public function template( $template, $variables = null ): self {
		return $this->part( 'body', $template, $variables );
	}

	public function templateFooter( $template, $variables = null ): self {
		return $this->part( 'footer', $template, $variables );
	}

	public function getTo(): array {
		return $this->to;
	}

	public function getCc(): array {
		return $this->cc;
	}

	public function getBcc(): array {
		return $this->bcc;
	}

	public function getSubject(): string {
		return $this->subject;
	}

	public function getHeaders(): array {
		return $this->headers;
	}

	public function render(): string {
		return implode( '', array_map( $this->renderPart( ... ), [ 'header', 'body', 'footer' ] ) );
	}

	public function send(): bool {
		if ( ! $this->to ) {
			throw new Exception( 'You must set at least 1 recipient' );
		}

		if ( empty( $this->parts['body'] ) ) {
			throw new Exception( 'You must set a template' );
		}

		if ( ! $this->html ) {
			return $this->deliver();
		}

		$type = fn (): string => 'text/html';

		add_filter( self::CONTENT_TYPE, $type );
		$sent = $this->deliver();
		remove_filter( self::CONTENT_TYPE, $type );

		return $sent;
	}

	private function deliver(): bool {
		return (bool) wp_mail( $this->to, $this->fill( $this->subject, $this->variables() ), $this->render(), $this->allHeaders(), $this->attachments );
	}

	private function part( string $name, $template, $variables ): self {
		$this->parts[ $name ] = [ self::existing( $template ), is_array( $variables ) ? $variables : [] ];

		return $this;
	}

	private function renderPart( string $name ): string {
		if ( empty( $this->parts[ $name ] ) ) {
			return '';
		}

		[ $file, $variables ] = $this->parts[ $name ];

		return match ( strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ) {
			'php'   => self::runTemplate( $file, $variables ),
			'html'  => $this->fill( (string) file_get_contents( $file ), $variables ),
			default => throw new Exception( "Unknown template type: {$file}" ),
		};
	}

	private function fill( string $text, array $variables ): string {
		return preg_replace_callback(
			self::PLACEHOLDER,
			fn ( array $match ): string => is_scalar( $variables[ $match[1] ] ?? null ) ? (string) $variables[ $match[1] ] : $match[0],
			$text
		);
	}

	private function variables(): array {
		return array_merge( ...array_column( array_replace( [ 'header' => [ '', [] ], 'body' => [ '', [] ], 'footer' => [ '', [] ] ], $this->parts ), 1 ) );
	}

	private function allHeaders(): array {
		return [
			...$this->headers,
			...array_map( fn ( string $address ): string => "Bcc: {$address}", $this->bcc ),
			...array_map( fn ( string $address ): string => "Cc: {$address}", $this->cc ),
			...( $this->from ? [ "From: {$this->from}" ] : [] ),
		];
	}

	private static function existing( $path ): string {
		if ( ! file_exists( (string) $path ) ) {
			throw new Exception( "File not found at {$path}" );
		}

		return (string) $path;
	}

	private static function runTemplate( string $file, array $variables ): string {
		ob_start();

		( static function () use ( $file, $variables ): void {
			extract( $variables );

			include $file;
		} )();

		return (string) ob_get_clean();
	}
}
