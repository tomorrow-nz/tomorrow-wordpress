<?php

namespace Tomorrow\WordPress\Smtp2go;

use Tomorrow\WordPress\Check;
use Tomorrow\WordPress\CheckResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What SMTP2GO said about an address the site sends from. The DNS records are null when its domain is not in the account.
 */
final readonly class Sender {

	public function __construct(
		public string $address,
		public string $domain,
		public ?bool $dkim = null,
		public ?bool $returnPath = null,
		public bool $single = false,
		public string $error = '',
	) {}

	public function isVerified(): bool {
		return $this->hasDomain() || $this->single;
	}

	/**
	 * One line for each thing SMTP2GO checks, as the Email settings page lists them.
	 *
	 * @return array<string, Check>
	 */
	public function rows(): array {
		if ( '' !== $this->error ) {
			return [ 'Sender' => new Check( CheckResult::Unknown, "SMTP2GO would not say whether {$this->address} is verified: {$this->error}" ) ];
		}

		return [
			'Sender' => $this->isVerified()
				? new Check( CheckResult::Passed, "{$this->address} is a verified sender." )
				: new Check( CheckResult::Failed, "{$this->address} is not a verified sender, so SMTP2GO will refuse email from it." ),
			'Domain' => $this->domainRow(),
			...$this->recordRows(),
		];
	}

	private function hasDomain(): bool {
		return true === $this->dkim && true === $this->returnPath;
	}

	private function domainRow(): Check {
		return match ( true ) {
			$this->hasDomain()   => new Check( CheckResult::Passed, "{$this->domain} is verified." ),
			null !== $this->dkim => new Check( CheckResult::Failed, "{$this->domain} is in the SMTP2GO account, but its DNS records are not all verified." ),
			$this->single        => new Check( CheckResult::Unknown, "{$this->domain} is not in the SMTP2GO account. The address is verified on its own." ),
			default              => new Check( CheckResult::Failed, "{$this->domain} is not in the SMTP2GO account." ),
		};
	}

	/**
	 * @return array<string, Check>
	 */
	private function recordRows(): array {
		if ( null === $this->dkim ) {
			return [];
		}

		return [
			'DKIM record'        => self::record( $this->dkim ),
			'Return path record' => self::record( (bool) $this->returnPath ),
		];
	}

	private static function record( bool $verified ): Check {
		return $verified ? new Check( CheckResult::Passed, 'Verified' ) : new Check( CheckResult::Failed, 'Not verified' );
	}
}
