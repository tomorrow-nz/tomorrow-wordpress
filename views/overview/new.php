<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $new ) {
	return;
}

?>
<div class="tomorrow-new">
	<button type="button" class="tomorrow-new__button" aria-haspopup="menu" aria-expanded="false" aria-controls="tomorrow-new-menu">
		New
		<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
	</button>

	<ul id="tomorrow-new-menu" class="tomorrow-new__menu" role="menu" aria-label="New" hidden>
		<?php foreach ( $new as $item ) : ?>
			<li role="none">
				<a href="<?= esc_url( $item['url'] ) ?>" role="menuitem" tabindex="-1">
					<span class="dashicons <?= esc_attr( $item['icon'] ) ?>" aria-hidden="true"></span>
					<?= esc_html( $item['label'] ) ?>
				</a>
			</li>
		<?php endforeach ?>
	</ul>
</div>
