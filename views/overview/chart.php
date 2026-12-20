<?php

use Tomorrow\WordPress\Overview\Chart;
use Tomorrow\WordPress\Overview\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$marks   = array_map( fn ( array $mark ): array => [ ...$mark, 'label' => Overview::day( $mark['date'] ) ], $chart->marks() );
$top     = $chart->ceiling();
$latest  = $marks[ array_key_last( $marks ) ];
$middle  = $marks[ intdiv( count( $marks ), 2 ) ];
$busy    = array_filter( $marks, fn ( array $mark ): bool => $mark['value'] > 0 );
$today   = wp_date( 'Y-m-d' ) === $latest['date'];
$summary = sprintf( '%s %s over %d days, with %s on the busiest day.', number_format_i18n( $chart->total() ), $nouns[1], count( $marks ), number_format_i18n( $chart->peak() ) );

?>
<figure
	class="tomorrow-chart <?= $chart->isSparse() ? 'tomorrow-chart--bars' : 'tomorrow-chart--line' ?>"
	data-marks="<?= esc_attr( wp_json_encode( $marks ) ) ?>"
	data-one="<?= esc_attr( $nouns[0] ) ?>"
	data-many="<?= esc_attr( $nouns[1] ) ?>"
>
	<div class="tomorrow-chart__scale" aria-hidden="true">
		<span><?= esc_html( number_format_i18n( $top ) ) ?></span>
		<span><?= esc_html( number_format_i18n( $top / 2 ) ) ?></span>
		<span>0</span>
	</div>

	<div class="tomorrow-chart__plot" tabindex="0" role="group" aria-label="<?= esc_attr( "{$summary} Use the left and right arrow keys to read each day." ) ?>">
		<?php if ( $chart->isSparse() ) : ?>
			<div class="tomorrow-chart__bars" aria-hidden="true">
				<?php foreach ( $marks as $day => $mark ) : ?>
					<span class="tomorrow-chart__bar <?= $mark['value'] ? '' : 'is-empty' ?>" style="--share: <?= esc_attr( round( $mark['value'] / $top, 3 ) ) ?>; --day: <?= esc_attr( $day ) ?>"></span>
				<?php endforeach ?>
			</div>
		<?php else : ?>
			<svg viewBox="0 0 <?= esc_attr( Chart::WIDTH ) ?> <?= esc_attr( Chart::HEIGHT ) ?>" preserveAspectRatio="none" aria-hidden="true" focusable="false">
				<defs>
					<linearGradient id="<?= esc_attr( "tomorrow-chart-{$view}" ) ?>" x1="0" y1="0" x2="0" y2="1">
						<stop offset="0" class="tomorrow-chart__fade-from" />
						<stop offset="1" class="tomorrow-chart__fade-to" />
					</linearGradient>
				</defs>

				<path class="tomorrow-chart__area" d="<?= esc_attr( $chart->area() ) ?>" fill="<?= esc_attr( "url(#tomorrow-chart-{$view})" ) ?>" />
				<path class="tomorrow-chart__line" d="<?= esc_attr( $chart->line() ) ?>" vector-effect="non-scaling-stroke" />
			</svg>

			<span class="tomorrow-chart__point tomorrow-chart__point--latest" style="left: <?= esc_attr( $latest['x'] ) ?>%; top: <?= esc_attr( $latest['y'] ) ?>%"></span>
		<?php endif ?>
	</div>

	<figcaption aria-hidden="true">
		<span><?= esc_html( wp_date( 'j M', strtotime( $marks[0]['date'] ) ) ) ?></span>
		<span><?= esc_html( wp_date( 'j M', strtotime( $middle['date'] ) ) ) ?></span>
		<span><?= esc_html( $today ? 'Today' : wp_date( 'j M', strtotime( $latest['date'] ) ) ) ?></span>
	</figcaption>

	<table class="screen-reader-text">
		<caption><?= esc_html( "{$summary} Days with none are left out." ) ?></caption>

		<thead>
			<tr>
				<th scope="col">Day</th>
				<th scope="col"><?= esc_html( ucfirst( $nouns[1] ) ) ?></th>
			</tr>
		</thead>

		<tbody>
			<?php foreach ( $busy as $mark ) : ?>
				<tr>
					<th scope="row"><?= esc_html( $mark['label'] ) ?></th>
					<td><?= esc_html( number_format_i18n( $mark['value'] ) ) ?></td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>
</figure>
