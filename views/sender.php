<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<p>What SMTP2GO says about the address this site sends from. It refuses email from a sender it has not verified.</p>

<table class="form-table" role="presentation">
	<?php foreach ( $sender->rows() as $label => $check ) : ?>
		<tr>
			<th scope="row"><?= esc_html( $label ) ?></th>
			<td>
				<span class="tomorrow-check tomorrow-check-<?= esc_attr( $check->result->value ) ?>">
					<span class="dashicons dashicons-<?= esc_attr( $check->result->icon() ) ?>" aria-hidden="true"></span>
					<?= esc_html( $check->message ) ?>
				</span>
			</td>
		</tr>
	<?php endforeach ?>
</table>
