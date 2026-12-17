<?php

namespace Tomorrow\WordPress\Smtp2go;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress's mailer, handing each finished email to SMTP2GO's API in place of the server's own mail.
 */
final class Mailer extends PHPMailer {

	const NAME = 'smtp2go';

	private const ENDPOINT = 'https://api.smtp2go.com/v3/email/send';

	private const TIMEOUT = 15;

	private const HTTP_OK = 200;

	private const HTML = 'text/html';

	private const WORDPRESS_DEFAULT = 'WordPress';

	private const WORDPRESS_ADDRESS = 'wordpress@';

	private const WWW = 'www.';

	private const NEVER_CONNECTED = [ 'cURL error 6:', 'cURL error 7:' ];

	private const ATTACHED = 'attachment';

	private const EMBEDDED = 'inline';

	private string $key = '';

	private string $address = '';

	private string $name = '';

	/**
	 * @var Option[]
	 */
	private array $options = [];

	/**
	 * Send through the account this key belongs to, as this sender unless the email names its own.
	 */
	public function through( string $key, string $address, string $name, Option ...$options ): void {
		$this->Mailer  = self::NAME;
		$this->key     = $key;
		$this->address = $address;
		$this->name    = $name;
		$this->options = $options;
	}

	/**
	 * PHPMailer calls the method named after its Mailer, once the email has passed its own checks.
	 */
	protected function smtp2goSend(): bool {
		$request = [
			'timeout' => self::TIMEOUT,
			'headers' => [ 'Content-Type' => 'application/json' ],
			'body'    => wp_json_encode( $this->payload() ),
		];

		$response = wp_remote_post( self::ENDPOINT, $request );

		if ( self::neverLeft( $response ) ) {
			$response = wp_remote_post( self::ENDPOINT, $request );
		}

		$refusal = self::refusal( $response );

		return '' === $refusal ? true : throw new Exception( "SMTP2GO did not take the email: {$refusal}" );
	}

	private function payload(): array {
		$html = self::HTML === $this->ContentType;

		return array_filter( [
			'api_key'        => $this->key,
			'sender'         => $this->sender(),
			'to'             => array_map( self::format( ... ), $this->getToAddresses() ),
			'cc'             => array_map( self::format( ... ), $this->getCcAddresses() ),
			'bcc'            => array_map( self::format( ... ), $this->getBccAddresses() ),
			'subject'        => $this->Subject,
			'html_body'      => $html ? $this->Body : '',
			'text_body'      => $html ? $this->AltBody : $this->Body,
			'custom_headers' => self::replyTo( $this->replies() ),
			'attachments'    => array_map( self::attachment( ... ), $this->filed( self::ATTACHED ) ),
			'inlines'        => array_map( self::inline( ... ), $this->filed( self::EMBEDDED ) ),
			'fastaccept'     => in_array( Option::FastAccept, $this->options, true ),
		] );
	}

	/**
	 * @return array[] The images the email's HTML shows by content ID, or every other file PHPMailer holds, which is attached.
	 */
	private function filed( string $disposition ): array {
		return array_values( array_filter( $this->getAttachments(), fn ( array $attachment ): bool => ( self::EMBEDDED === $disposition ) === ( self::EMBEDDED === $attachment[6] ) ) );
	}

	/**
	 * WordPress names itself as the sender when an email does not, and that is the one the settings replace.
	 */
	private function sender(): string {
		if ( $this->isUnnamed() ) {
			return self::format( [ $this->address ?: $this->From, $this->name ?: $this->FromName ] );
		}

		return self::format( [ $this->isForced() ? $this->address : $this->From, $this->FromName ] );
	}

	/**
	 * A forced sender takes the email's own address off it, so replies are pointed back there unless the email says where they go.
	 */
	private function replies(): array {
		$named    = array_values( $this->getReplyToAddresses() );
		$replaced = $this->isForced() && $this->hasOwnAddress() && 0 !== strcasecmp( $this->From, $this->address );

		return $named || ! $replaced ? $named : [ [ $this->From, $this->isUnnamed() ? '' : $this->FromName ] ];
	}

	/**
	 * An email that gives only an address still gets WordPress's name, so it is the made-up address that marks one with no sender of its own.
	 */
	private function hasOwnAddress(): bool {
		return '' !== $this->From && ( ! $this->isUnnamed() || 0 !== strcasecmp( $this->From, self::madeUp() ) );
	}

	/**
	 * The address WordPress gives an email that names none: wordpress@ the site's host, without its www.
	 */
	private static function madeUp(): string {
		$host = (string) wp_parse_url( network_home_url(), PHP_URL_HOST );

		return self::WORDPRESS_ADDRESS . ( str_starts_with( $host, self::WWW ) ? substr( $host, strlen( self::WWW ) ) : $host );
	}

	private function isUnnamed(): bool {
		return self::WORDPRESS_DEFAULT === $this->FromName || '' === $this->From;
	}

	private function isForced(): bool {
		return '' !== $this->address && in_array( Option::ForceSender, $this->options, true );
	}

	/**
	 * @param array{0: string, 1: string} $address An address and its name, as PHPMailer keeps them.
	 */
	private static function format( array $address ): string {
		[ $email, $name ] = $address;

		return '' === $name ? $email : sprintf( '"%s" <%s>', addcslashes( $name, '"\\' ), $email );
	}

	/**
	 * An email takes one Reply-To header, however many addresses it names.
	 */
	private static function replyTo( array $addresses ): array {
		if ( ! $addresses ) {
			return [];
		}

		return [ [ 'header' => 'Reply-To', 'value' => implode( ', ', array_map( self::format( ... ), $addresses ) ) ] ];
	}

	private static function attachment( array $attachment ): array {
		[ $source, , $name, , $type, $inline ] = $attachment;

		return [
			'filename' => $name,
			'fileblob' => base64_encode( $inline ? $source : (string) file_get_contents( $source ) ),
			'mimetype' => $type,
		];
	}

	/**
	 * SMTP2GO matches an inline file to the HTML by its name, so it goes under its content ID.
	 */
	private static function inline( array $attachment ): array {
		return array_filter( [ 'filename' => $attachment[7] ], fn ( mixed $id ): bool => is_string( $id ) && '' !== $id ) + self::attachment( $attachment );
	}

	/**
	 * Why SMTP2GO or the connection to it turned the email down, or nothing if it was taken.
	 */
	/**
	 * Only a host not found or a connection refused is sure to have sent nothing. After any other failure SMTP2GO may hold the email.
	 */
	private static function neverLeft( mixed $response ): bool {
		if ( ! is_wp_error( $response ) ) {
			return false;
		}

		$message = $response->get_error_message();

		return array_any( self::NEVER_CONNECTED, fn ( string $failure ): bool => str_starts_with( $message, $failure ) );
	}

	private static function refusal( mixed $response ): string {
		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}

		$code   = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true )['data'] ?? [];
		$reason = $data['field_validation_errors']['message'] ?? $data['error'] ?? $data['failures'][0] ?? ( self::HTTP_OK === $code ? '' : "HTTP {$code}" );

		return is_string( $reason ) ? $reason : (string) wp_json_encode( $reason );
	}
}
