<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$most = max( [ 1, ...array_column( $data['pages'], 'views' ) ] );

?>
<header class="tomorrow-overview__head">
	<h3><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>Most viewed pages</h3>
	<a href="<?= esc_url( $data['url'] ) ?>"><?= esc_html( $data['source'] ) ?></a>
</header>

<ol class="tomorrow-overview__list tomorrow-overview__list--ranked">
	<?php foreach ( $data['pages'] as $rank => $page ) : ?>
		<li style="--share: <?= esc_attr( round( $page['views'] / $most, 3 ) ) ?>; --rank: <?= esc_attr( $rank ) ?>">
			<a href="<?= esc_url( home_url( $page['path'] ) ) ?>"><?= esc_html( $page['path'] ) ?></a>
			<span><?= esc_html( number_format_i18n( $page['views'] ) ) ?></span>
		</li>
	<?php endforeach ?>
</ol>

<p class="tomorrow-overview__aside">Page views over the last <?= esc_html( $data['days'] ) ?> days.</p>
