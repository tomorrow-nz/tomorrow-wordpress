<?php

use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<fieldset>
	<legend class="screen-reader-text"><?= esc_html( $row['group'] ) ?></legend>

	<?php foreach ( $row['features'] as $feature ) : ?>
		<?php $locked = Source::Theme === Features::source( $feature ) ?>

		<div style="margin-bottom: 16px;">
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

			<?php if ( $feature->input ) : ?>
				<p>
					<label>
						<?= esc_html( $feature->input ) ?>
						<input type="text" class="regular-text" name="<?= esc_attr( $feature->inputOption() ) ?>" value="<?= esc_attr( $feature->value() ) ?>">
					</label>
				</p>
			<?php endif ?>
		</div>
	<?php endforeach ?>
</fieldset>
