<?php

use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<fieldset>
	<legend class="screen-reader-text"><?= esc_html( $row['group'] ) ?></legend>

	<?php foreach ( $row['features'] as $feature ) : ?>
		<?php $locked = Source::Theme === Features::source( $feature ) ?>

		<div class="tomorrow-feature" style="margin-bottom: 16px;">
			<label>
				<input type="checkbox" class="tomorrow-switch" name="<?= esc_attr( $feature->option() ) ?>" value="1" aria-describedby="<?= esc_attr( $feature->key ) ?>-description<?= $feature->help ? esc_attr( " {$feature->key}-help" ) : '' ?>" <?php checked( Features::isEnabled( $feature ) ) ?> <?php disabled( $locked ) ?>>
				<?= esc_html( $feature->label ) ?>
			</label>

			<?php if ( $feature->help ) : ?>
				<span class="tomorrow-help">
					<button type="button" aria-describedby="<?= esc_attr( $feature->key ) ?>-help">
						<span class="dashicons dashicons-editor-help" aria-hidden="true"></span>
						<span class="screen-reader-text">More about <?= esc_html( $feature->label ) ?></span>
					</button>
					<span role="tooltip" id="<?= esc_attr( $feature->key ) ?>-help"><?= esc_html( $feature->help ) ?></span>
				</span>
			<?php endif ?>

			<p id="<?= esc_attr( $feature->key ) ?>-description" class="description">
				<?= esc_html( $feature->description ) ?>

				<?php if ( $locked ) : ?>
					<strong>Set by the theme.</strong>
				<?php endif ?>
			</p>

			<div class="tomorrow-fields">
				<?php foreach ( $feature->fields as $field ) : ?>
					<?php require Plugin::path( 'views/field.php' ) ?>
				<?php endforeach ?>
			</div>
		</div>
	<?php endforeach ?>
</fieldset>
