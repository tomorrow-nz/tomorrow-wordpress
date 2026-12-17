<?php

namespace Tomorrow\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The screen a feature's checkbox is on: a page of our own under Settings, or the WordPress settings screen the feature changes.
 */
enum Page: string {

	case Security = 'security';

	case Email = 'email';

	case General = 'general';

	case Writing = 'writing';

	case Reading = 'reading';

	case Media = 'media';

	const OURS = [ self::Security, self::Email ];

	private const PREFIX = 'tomorrow-';

	public function isOurs(): bool {
		return in_array( $this, self::OURS, true );
	}

	public function slug(): string {
		return self::PREFIX . $this->value;
	}

	/**
	 * The name WordPress saves the screen's settings under. Each of our pages has its own, so saving one leaves the others alone.
	 */
	public function group(): string {
		return $this->isOurs() ? $this->slug() : $this->value;
	}

	public function url(): string {
		return admin_url( $this->isOurs() ? "options-general.php?page={$this->slug()}" : "options-{$this->value}.php" );
	}

	/**
	 * What WordPress calls the screen when it loads scripts and styles for it.
	 */
	public function screen(): string {
		return $this->isOurs() ? "settings_page_{$this->slug()}" : "options-{$this->value}.php";
	}

	public function label(): string {
		return "Settings › {$this->name}";
	}
}
