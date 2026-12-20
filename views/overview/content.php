<?php

use Tomorrow\WordPress\Overview\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<header class="tomorrow-overview__head">
	<h3><span class="dashicons dashicons-edit" aria-hidden="true"></span>Recent updates</h3>
</header>

<ul class="tomorrow-overview__list">
	<?php foreach ( $data['recent'] as $post ) : ?>
		<li>
			<span class="tomorrow-overview__tile dashicons <?= esc_attr( $post['icon'] ) ?>" aria-hidden="true"></span>

			<span class="tomorrow-overview__title">
				<?php if ( $post['url'] ) : ?>
					<a href="<?= esc_url( $post['url'] ) ?>"><?= esc_html( $post['title'] ) ?></a>
				<?php else : ?>
					<span><?= esc_html( $post['title'] ) ?></span>
				<?php endif ?>

				<?php if ( $post['status'] ) : ?>
					<span class="tomorrow-overview__badge"><?= esc_html( $post['status'] ) ?></span>
				<?php endif ?>
			</span>

			<time datetime="<?= esc_attr( wp_date( 'c', $post['time'] ) ) ?>" title="<?= esc_attr( Overview::moment( $post['time'] ) ) ?>"><?= esc_html( Overview::ago( $post['time'] ) ) ?></time>
			<small><?= esc_html( implode( ' · ', array_filter( [ $post['type'], $post['editor'] ] ) ) ) ?></small>
		</li>
	<?php endforeach ?>
</ul>

<?php if ( $data['waiting'] ) : ?>
	<dl class="tomorrow-overview__waiting">
		<?php foreach ( $data['waiting'] as $label => $types ) : ?>
			<dt><?= esc_html( $label ) ?></dt>
			<dd>
				<?php foreach ( $types as $type ) : ?>
					<a href="<?= esc_url( $type['url'] ) ?>"><?= esc_html( $type['label'] ) ?> <span><?= esc_html( number_format_i18n( $type['count'] ) ) ?></span></a>
				<?php endforeach ?>
			</dd>
		<?php endforeach ?>
	</dl>
<?php endif ?>
