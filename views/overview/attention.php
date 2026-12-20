<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<h3 class="screen-reader-text">Needs attention</h3>

<ul class="tomorrow-overview__notes">
	<?php foreach ( $data['items'] as $item ) : ?>
		<li>
			<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
			<?= esc_html( $item['text'] ) ?>
			<a href="<?= esc_url( $item['url'] ) ?>"><?= esc_html( $item['link'] ) ?></a>
		</li>
	<?php endforeach ?>
</ul>
