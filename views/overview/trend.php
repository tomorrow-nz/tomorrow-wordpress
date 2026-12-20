<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<span class="tomorrow-overview__chip tomorrow-overview__chip--<?= esc_attr( $trend->direction()->value ) ?>" title="<?= esc_attr( $trend->sentence( $period ) ) ?>">
	<span aria-hidden="true"><?= esc_html( $trend->label() ) ?></span>
	<span class="screen-reader-text"><?= esc_html( $trend->sentence( $period ) ) ?></span>
</span>
