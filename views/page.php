<?php

use Tomorrow\WordPress\MailRelay;
use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$relay = Page::Email === $screen ? MailRelay::host() : '';

?>
<div class="wrap">
	<h1><?= esc_html( $screen->name ) ?></h1>

	<?php if ( '' !== $relay ) : ?>
		<?php require Plugin::path( 'views/relay-warning.php' ) ?>
	<?php endif ?>

	<?php require Plugin::path( 'views/feature-form.php' ) ?>

	<?php if ( Page::Email === $screen ) : ?>
		<?php require Plugin::path( 'views/email-tools.php' ) ?>
	<?php endif ?>
</div>
