<?php

namespace Tomorrow\WordPress\Features;

use PHPMailer\PHPMailer\PHPMailer;
use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\Check;
use Tomorrow\WordPress\CheckResult;
use Tomorrow\WordPress\Feature;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Field;
use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\Hook;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Site;
use Tomorrow\WordPress\Smtp2go\Key;
use Tomorrow\WordPress\Smtp2go\Mailer;
use Tomorrow\WordPress\Smtp2go\OldKey;
use Tomorrow\WordPress\Smtp2go\Option;
use Tomorrow\WordPress\Smtp2go\Sender;
use Tomorrow\WordPress\Smtp2go\Senders;
use Tomorrow\WordPress\TakesOver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

#[Feature(
	key: 'smtp2go',
	label: 'Send email through SMTP2GO',
	description: 'Every email the site sends goes through the SMTP2GO account below.',
	help: 'Email is signed for the site\'s domain, so it is less likely to be treated as spam. Emails that name no sender of their own go out from the address and name below. SMTP2GO refuses a sender it has not verified, so tick the first box where forms or other plugins send from addresses of their own: replies still go to that address. With the second box ticked a page does not wait for each email, but an email SMTP2GO refuses is no longer noted under Activity. Takes over from the SMTP2GO plugin, keeping its key, sender and both choices, and deactivates it.',
	page: Page::Email,
	group: 'Email',
	replaces: [ 'smtp2go/smtp2go-wordpress-plugin.php' ],
	fields: [
		new Field( self::API_KEY, 'API key', FieldType::Secret, 'api-…' ),
		new Field( self::FROM_ADDRESS, 'From address', placeholder: 'wordpress@{domain}' ),
		new Field( self::FROM_NAME, 'From name', placeholder: 'WordPress' ),
		new Field( self::FORCE_FROM, 'Send every email from the From address, keeping the name it was sent under', FieldType::Toggle ),
		new Field( self::FAST_ACCEPT, 'Hand each email over without waiting for SMTP2GO to check it', FieldType::Toggle ),
	],
)]
final class SendWithSmtp2go implements TakesOver {

	const KEY = 'smtp2go';

	const API_KEY = 'api_key';

	const FROM_ADDRESS = 'from_address';

	const FROM_NAME = 'from_name';

	const FORCE_FROM = 'force_from';

	const FAST_ACCEPT = 'fast_accept';

	private const KEY_CONSTANT = 'SMTP2GO_API_KEY';

	private const OLD_PLUGIN_SENDS = 'smtp2go_enabled';

	private const CHECK = 'tomorrow_wordpress_smtp2go_sender_';

	private const CHECK_LIFE = 300;

	private const KEY_CHECK = 'tomorrow_wordpress_smtp2go_key_';

	private const OLD_PLUGIN_OPTIONS = [
		self::FROM_ADDRESS => 'smtp2go_from_address',
		self::FROM_NAME    => 'smtp2go_from_name',
		self::FORCE_FROM   => 'smtp2go_force_from_address',
		self::FAST_ACCEPT  => 'smtp2go_use_fast_accept',
	];

	private const OPTIONS = [
		self::FORCE_FROM  => Option::ForceSender,
		self::FAST_ACCEPT => Option::FastAccept,
	];

	/**
	 * Give WordPress our mailer before it makes its own. Without a key it keeps its own and sends as it always has.
	 */
	#[Hook( 'pre_wp_mail' )]
	public function useMailer( ?bool $sent ): ?bool {
		if ( '' === self::apiKey() ) {
			return $sent;
		}

		global $phpmailer;

		if ( ! $phpmailer instanceof Mailer ) {
			$phpmailer = self::mailer();
		}

		return $sent;
	}

	/**
	 * WordPress points the mailer back at the server's own mail for every email, so point it at SMTP2GO last.
	 */
	#[Hook( 'phpmailer_init', Hook::LAST )]
	public function route( object $mailer ): void {
		if ( ! $mailer instanceof Mailer ) {
			return;
		}

		$feature = Features::find( self::KEY );

		$options = array_filter( self::OPTIONS, fn ( string $field ): bool => (bool) $feature->setting( $field ), ARRAY_FILTER_USE_KEY );

		$mailer->through( self::apiKey(), (string) $feature->setting( self::FROM_ADDRESS ), (string) $feature->setting( self::FROM_NAME ), ...array_values( $options ) );
	}

	#[Hook( 'wp_mail_failed' )]
	public function noteFailure( object $error ): void {
		ActivityLog::writeDaily( "An email could not be sent. {$error->get_error_message()}" );
	}

	/**
	 * Tell administrators when SMTP2GO will not take email under the site's key, which nothing else shows until an email fails.
	 */
	#[Hook( 'admin_notices' )]
	public function warnOfKey(): void {
		if ( ! self::hasKey() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$check = self::keyCheck();

		if ( CheckResult::Failed !== $check->result ) {
			return;
		}

		printf( '<div class="notice notice-error"><p>Email is not being sent. %s <a href="%s">Check the key under Settings &rsaquo; Email</a>.</p></div>', esc_html( $check->message ), esc_url( Page::Email->url() ) );
	}

	/**
	 * Deleting the SMTP2GO plugin deletes its settings, so they are copied first. A site where it was not sending, or whose key cannot be read, keeps it.
	 */
	public static function adopt(): bool {
		$feature = Features::find( self::KEY );
		$key     = self::apiKey() ?: OldKey::read();

		if ( '' === $key || ! get_option( self::OLD_PLUGIN_SENDS ) ) {
			return false;
		}

		if ( '' === self::apiKey() ) {
			update_option( $feature->fieldOption( self::API_KEY ), Secret::seal( $key ) );
		}

		foreach ( self::OLD_PLUGIN_OPTIONS as $field => $old ) {
			if ( '' === $feature->setting( $field ) ) {
				update_option( $feature->fieldOption( $field ), self::carried( get_option( $old, '' ) ) );
			}
		}

		return true;
	}

	public static function hasKey(): bool {
		return '' !== self::apiKey();
	}

	/**
	 * What SMTP2GO says about the address unnamed emails go out from. Kept for a few minutes so the settings page does not ask on every load.
	 */
	public static function sender(): ?Sender {
		if ( ! self::hasKey() ) {
			return null;
		}

		$address = self::fromAddress();
		$name    = self::CHECK . md5( self::apiKey() . " {$address}" );
		$sender  = get_transient( $name );

		if ( ! $sender instanceof Sender ) {
			$sender = Senders::look( self::apiKey(), $address );

			set_transient( $name, $sender, self::CHECK_LIFE );
		}

		return $sender;
	}

	/**
	 * The SMTP2GO plugin saved a ticked box as true or "1", which ours keeps as "1".
	 */
	private static function carried( mixed $theirs ): string {
		return is_bool( $theirs ) ? ( $theirs ? '1' : '' ) : (string) $theirs;
	}

	/**
	 * A key that may send is asked about once an hour, any other answer again within minutes.
	 */
	private static function keyCheck(): Check {
		$name  = self::KEY_CHECK . md5( self::apiKey() );
		$check = get_transient( $name );

		if ( ! $check instanceof Check ) {
			$check = Key::check( self::apiKey() );

			set_transient( $name, $check, CheckResult::Passed === $check->result ? HOUR_IN_SECONDS : self::CHECK_LIFE );
		}

		return $check;
	}

	/**
	 * The From address in the settings, or the one WordPress makes up from the site's domain.
	 */
	private static function fromAddress(): string {
		return (string) Features::find( self::KEY )->setting( self::FROM_ADDRESS ) ?: 'wordpress@' . Site::domain();
	}

	/**
	 * A key in wp-config.php or .env wins, so a copy of the site can send through its own account.
	 */
	private static function apiKey(): string {
		if ( defined( self::KEY_CONSTANT ) ) {
			return (string) constant( self::KEY_CONSTANT );
		}

		return Secret::open( (string) Features::find( self::KEY )->setting( self::API_KEY ) );
	}

	private static function mailer(): Mailer {
		if ( ! class_exists( PHPMailer::class ) ) {
			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
		}

		$mailer = new Mailer( true );

		$mailer::$validator = static fn ( string $email ): bool => (bool) is_email( $email );

		return $mailer;
	}
}
