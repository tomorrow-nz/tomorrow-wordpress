<?php

use Tomorrow\WordPress\FieldType;
use Tomorrow\WordPress\PostTypes;
use Tomorrow\WordPress\Secret;
use Tomorrow\WordPress\Site;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$name  = $feature->fieldOption( $field->name );
$saved = $feature->setting( $field->name );

?>
<?php if ( FieldType::PostTypes === $field->type ) : ?>
	<fieldset style="display: flex; flex-wrap: wrap; gap: 6px 24px; margin-top: 8px;">
		<legend class="screen-reader-text"><?= esc_html( $field->label ) ?></legend>

		<?php foreach ( PostTypes::content() as $type => $label ) : ?>
			<label>
				<input type="checkbox" name="<?= esc_attr( $name ) ?>[]" value="<?= esc_attr( $type ) ?>" <?php checked( in_array( $type, (array) $saved, true ) ) ?>>
				<?= esc_html( $label ) ?>
			</label>
		<?php endforeach ?>
	</fieldset>
<?php elseif ( FieldType::Secret === $field->type ) : ?>
	<p>
		<label>
			<span style="display: inline-block; min-width: 110px;"><?= esc_html( $field->label ) ?></span>
			<input type="password" class="regular-text" name="<?= esc_attr( $name ) ?>" value="<?= esc_attr( $saved ? Secret::MASK : '' ) ?>" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore placeholder="<?= esc_attr( $field->hint() ) ?>">
		</label>
	</p>
<?php elseif ( FieldType::Toggle === $field->type ) : ?>
	<p>
		<label>
			<input type="checkbox" name="<?= esc_attr( $name ) ?>" value="1" <?php checked( (bool) $saved ) ?>>
			<?= esc_html( $field->label ) ?>
		</label>
	</p>
<?php elseif ( FieldType::Slug === $field->type ) : ?>
	<p>
		<label>
			<span style="display: inline-block; min-width: 110px;"><?= esc_html( $field->label ) ?></span>
			<span class="tomorrow-affix">
				<span class="tomorrow-prefix"><?= esc_html( Site::home() ) ?></span>
				<input type="text" name="<?= esc_attr( $name ) ?>" value="<?= esc_attr( $saved ) ?>" placeholder="<?= esc_attr( $field->hint() ) ?>" autocapitalize="none" spellcheck="false">
			</span>
		</label>
	</p>
<?php else : ?>
	<p>
		<label>
			<span style="display: inline-block; min-width: 110px;"><?= esc_html( $field->label ) ?></span>
			<input type="text" class="regular-text" name="<?= esc_attr( $name ) ?>" value="<?= esc_attr( $saved ) ?>" placeholder="<?= esc_attr( $field->hint() ) ?>">
		</label>
	</p>
<?php endif ?>
