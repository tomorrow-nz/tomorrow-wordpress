<?php

use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$period = "{$data['days']} days";
$most   = max( [ 1, ...array_column( $data['pages'], 'views' ) ] );
$chart  = $data['chart'];
$nouns  = [ 'visitor', 'visitors' ];
$stats  = [
	'Visitors'   => [ $data['visitors'], $data['sparks'][0] ],
	'Page views' => [ $data['views'], $data['sparks'][1] ],
];

?>
<header class="tomorrow-overview__head">
	<h3><span class="dashicons dashicons-chart-area" aria-hidden="true"></span>Visitors</h3>
	<a href="<?= esc_url( $data['url'] ) ?>"><?= esc_html( $data['source'] ) ?></a>
</header>

<div class="tomorrow-overview__stats">
	<?php foreach ( $stats as $label => [ $trend, $spark ] ) : ?>
		<div class="tomorrow-overview__stat">
			<span class="tomorrow-overview__label"><?= esc_html( "{$label}, last {$period}" ) ?></span>
			<strong data-count="<?= esc_attr( $trend->now ) ?>"><?= esc_html( number_format_i18n( $trend->now ) ) ?></strong>
			<?php require Plugin::path( 'views/overview/trend.php' ) ?>
			<?php require Plugin::path( 'views/overview/sparkline.php' ) ?>
		</div>
	<?php endforeach ?>
</div>

<?php if ( $chart->values ) : ?>
	<?php require Plugin::path( 'views/overview/chart.php' ) ?>
<?php endif ?>

<?php if ( $data['pages'] ) : ?>
	<h4>Most viewed pages</h4>

	<ol class="tomorrow-overview__list tomorrow-overview__list--ranked">
		<?php foreach ( $data['pages'] as $rank => $page ) : ?>
			<li style="--share: <?= esc_attr( round( $page['views'] / $most, 3 ) ) ?>; --rank: <?= esc_attr( $rank ) ?>">
				<a href="<?= esc_url( home_url( $page['path'] ) ) ?>"><?= esc_html( $page['path'] ) ?></a>
				<span><?= esc_html( number_format_i18n( $page['views'] ) ) ?></span>
			</li>
		<?php endforeach ?>
	</ol>
<?php endif ?>
