<?php

use Tomorrow\WordPress\Admin\Tab;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap" style="max-width: 900px;">
	<h1><?= esc_html( Plugin::NAME ) ?></h1>

	<nav class="nav-tab-wrapper" style="margin-bottom: 20px;" aria-label="Tomorrow® settings">
		<?php foreach ( Tab::cases() as $tab ) : ?>
			<a href="<?= esc_url( $tab->url() ) ?>" class="nav-tab <?= Tab::current() === $tab ? 'nav-tab-active' : '' ?>" <?= Tab::current() === $tab ? 'aria-current="page"' : '' ?>><?= esc_html( $tab->name ) ?></a>
		<?php endforeach ?>
	</nav>

	<?php require Tab::current()->view() ?>
</div>
