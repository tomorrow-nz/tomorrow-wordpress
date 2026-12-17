<?php

use Tomorrow\WordPress\Page;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
	<h1><?= esc_html( $screen->name ) ?></h1>

	<?php require Plugin::path( 'views/feature-form.php' ) ?>

	<?php if ( Page::Email === $screen ) : ?>
		<?php require Plugin::path( 'views/email-tools.php' ) ?>
	<?php endif ?>
</div>
