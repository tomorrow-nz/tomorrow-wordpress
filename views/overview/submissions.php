<?php

use Tomorrow\WordPress\Overview\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<header class="tomorrow-overview__head">
	<h3>
		<span class="dashicons dashicons-feedback" aria-hidden="true"></span>Submissions

		<?php if ( $data['unread'] ) : ?>
			<a class="tomorrow-overview__badge tomorrow-overview__badge--new" href="<?= esc_url( $data['unread_url'] ) ?>"><?= esc_html( number_format_i18n( $data['unread'] ) ) ?> unread</a>
		<?php endif ?>
	</h3>

	<a href="<?= esc_url( $data['url'] ) ?>">All entries</a>
</header>

<ul class="tomorrow-overview__list">
	<?php foreach ( $data['latest'] as $entry ) : ?>
		<li class="<?= $entry['unread'] ? 'is-unread' : '' ?>">
			<span class="tomorrow-overview__tile dashicons dashicons-email-alt" aria-hidden="true"></span>

			<span class="tomorrow-overview__title">
				<a href="<?= esc_url( $entry['url'] ) ?>"><?= esc_html( $entry['from'] ?: $entry['form'] ) ?></a>

				<?php if ( $entry['unread'] ) : ?>
					<span class="screen-reader-text">Unread</span>
				<?php endif ?>
			</span>

			<time datetime="<?= esc_attr( wp_date( 'c', $entry['time'] ) ) ?>" title="<?= esc_attr( Overview::moment( $entry['time'] ) ) ?>"><?= esc_html( Overview::ago( $entry['time'] ) ) ?></time>
			<small><?= esc_html( $entry['from'] ? $entry['form'] : 'No email address given' ) ?></small>
		</li>
	<?php endforeach ?>
</ul>
