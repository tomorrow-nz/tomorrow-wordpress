<?php

use Tomorrow\WordPress\Features;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<label>
	<input type="checkbox" name="<?= esc_attr( $feature->option() ) ?>" value="1" aria-describedby="<?= esc_attr( $feature->key ) ?>-description" <?php checked( Features::isEnabled( $feature ) ) ?> <?php disabled( $locked ) ?>>
	<?= esc_html( $feature->label ) ?>
</label>

<p id="<?= esc_attr( $feature->key ) ?>-description" class="description">
	<?= esc_html( $feature->description ) ?>

	<?php if ( $locked ) : ?>
		<strong>Set by the theme.</strong>
	<?php endif ?>
</p>
