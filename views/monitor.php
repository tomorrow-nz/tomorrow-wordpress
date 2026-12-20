<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<p>
	<span class="tomorrow-check tomorrow-check-<?= esc_attr( $state->result()->value ) ?>">
		<span class="dashicons dashicons-<?= esc_attr( $state->result()->icon() ) ?>" aria-hidden="true"></span>
		<?= esc_html( $state->message() ) ?>
	</span>
</p>
