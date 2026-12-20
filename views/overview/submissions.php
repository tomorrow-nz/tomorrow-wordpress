<?php

use Tomorrow\WordPress\Overview\Overview;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$trend  = $data['week'];
$period = '7 days';
$spark  = $data['spark'];
$chart  = $data['chart'];
$nouns  = [ 'submission', 'submissions' ];

?>
<header class="tomorrow-overview__head">
	<h3><span class="dashicons dashicons-feedback" aria-hidden="true"></span>Form submissions</h3>
	<a href="<?= esc_url( $data['url'] ) ?>">All entries</a>
</header>

<div class="tomorrow-overview__stats">
	<div class="tomorrow-overview__stat">
		<span class="tomorrow-overview__label">Last 7 days</span>
		<strong data-count="<?= esc_attr( $trend->now ) ?>"><?= esc_html( number_format_i18n( $trend->now ) ) ?></strong>
		<?php require Plugin::path( 'views/overview/trend.php' ) ?>
		<?php require Plugin::path( 'views/overview/sparkline.php' ) ?>
	</div>

	<div class="tomorrow-overview__stat">
		<span class="tomorrow-overview__label">Last 30 days</span>
		<strong data-count="<?= esc_attr( $data['month'] ) ?>"><?= esc_html( number_format_i18n( $data['month'] ) ) ?></strong>
	</div>

	<?php if ( null !== $data['unread'] ) : ?>
		<div class="tomorrow-overview__stat">
			<span class="tomorrow-overview__label">
				<?php if ( $data['unread'] ) : ?>
					<a href="<?= esc_url( $data['unread_url'] ) ?>">Unread</a>
				<?php else : ?>
					Unread
				<?php endif ?>
			</span>
			<strong data-count="<?= esc_attr( $data['unread'] ) ?>"><?= esc_html( number_format_i18n( $data['unread'] ) ) ?></strong>
		</div>
	<?php endif ?>
</div>

<?php require Plugin::path( 'views/overview/chart.php' ) ?>

<ul class="tomorrow-overview__list">
	<?php foreach ( $data['latest'] as $entry ) : ?>
		<li class="<?= $entry['unread'] ? 'is-unread' : '' ?>">
			<a href="<?= esc_url( $entry['url'] ) ?>"><?= esc_html( $entry['from'] ?: $entry['form'] ) ?></a>
			<time datetime="<?= esc_attr( wp_date( 'c', $entry['time'] ) ) ?>" title="<?= esc_attr( Overview::moment( $entry['time'] ) ) ?>"><?= esc_html( Overview::ago( $entry['time'] ) ) ?></time>

			<?php if ( $entry['from'] ) : ?>
				<small><?= esc_html( $entry['form'] ) ?></small>
			<?php endif ?>

			<?php if ( $entry['unread'] ) : ?>
				<small class="screen-reader-text">Unread</small>
			<?php endif ?>
		</li>
	<?php endforeach ?>
</ul>
