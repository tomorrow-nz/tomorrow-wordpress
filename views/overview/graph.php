<?php

use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$view   = $graph->key;
$chart  = $graph->chart;
$nouns  = $graph->nouns;
$trend  = $graph->trend;
$period = $graph->period();

?>
<article class="tomorrow-graph" style="--order: <?= esc_attr( $place ) ?>">
	<header class="tomorrow-graph__head">
		<h4><span class="dashicons dashicons-<?= esc_attr( $graph->icon ) ?>" aria-hidden="true"></span><?= esc_html( $graph->title ) ?></h4>

		<?php if ( $graph->url ) : ?>
			<a href="<?= esc_url( $graph->url ) ?>"><?= esc_html( $graph->link ) ?></a>
		<?php endif ?>
	</header>

	<div class="tomorrow-graph__numbers">
		<p class="tomorrow-graph__total">
			<strong data-count="<?= esc_attr( $graph->total ) ?>"><?= esc_html( number_format_i18n( $graph->total ) ) ?></strong>

			<?php if ( $trend ) : ?>
				<?php require Plugin::path( 'views/overview/trend.php' ) ?>
			<?php endif ?>

			<span class="tomorrow-graph__period">Last <?= esc_html( $period ) ?></span>
		</p>

		<?php if ( $graph->facts ) : ?>
			<dl class="tomorrow-graph__facts">
				<?php foreach ( $graph->facts as $fact ) : ?>
					<div>
						<dt><?= esc_html( $fact['label'] ) ?></dt>
						<dd>
							<?php if ( $fact['url'] ) : ?>
								<a href="<?= esc_url( $fact['url'] ) ?>"><?= esc_html( number_format_i18n( $fact['value'] ) ) ?></a>
							<?php else : ?>
								<?= esc_html( number_format_i18n( $fact['value'] ) ) ?>
							<?php endif ?>
						</dd>
					</div>
				<?php endforeach ?>
			</dl>
		<?php endif ?>
	</div>

	<?php require Plugin::path( 'views/overview/chart.php' ) ?>
</article>
