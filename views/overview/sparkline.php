<?php

use Tomorrow\WordPress\Overview\Chart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $spark->isSparse() ) {
	return;
}

?>
<svg class="tomorrow-overview__spark" viewBox="0 0 <?= esc_attr( Chart::WIDTH ) ?> <?= esc_attr( Chart::HEIGHT ) ?>" preserveAspectRatio="none" aria-hidden="true" focusable="false">
	<path class="tomorrow-overview__spark-area" d="<?= esc_attr( $spark->area() ) ?>" />
	<path class="tomorrow-overview__spark-line" d="<?= esc_attr( $spark->line() ) ?>" vector-effect="non-scaling-stroke" />
</svg>
