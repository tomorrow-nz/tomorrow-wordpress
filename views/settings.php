<?php

use Tomorrow\WordPress\Admin\SettingsPage;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Tab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap tomorrow-settings">
	<h1><?= esc_html( Plugin::NAME ) ?></h1>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
	<?php endif ?>

	<nav class="nav-tab-wrapper">
		<?php foreach ( Tab::cases() as $tab ) : ?>
			<a href="<?= esc_url( SettingsPage::url( $tab ) ) ?>" class="nav-tab <?= $tab === $current ? 'nav-tab-active' : '' ?>" <?= $tab === $current ? 'aria-current="page"' : '' ?>><?= esc_html( $tab->name ) ?></a>
		<?php endforeach ?>
	</nav>

	<form method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ) ?>">
		<input type="hidden" name="action" value="<?= esc_attr( SettingsPage::ACTION ) ?>">
		<input type="hidden" name="tab" value="<?= esc_attr( $current->value ) ?>">
		<?php wp_nonce_field( SettingsPage::ACTION ) ?>

		<?php foreach ( $features as $feature ) : ?>
			<?php $locked = Source::Theme === Features::source( $feature ) ?>

			<div class="tomorrow-feature">
				<input type="checkbox" id="<?= esc_attr( $feature->key ) ?>" name="features[<?= esc_attr( $feature->key ) ?>]" value="1" aria-describedby="<?= esc_attr( $feature->key ) ?>-description" <?php checked( Features::isEnabled( $feature ) ) ?> <?php disabled( $locked ) ?>>

				<div>
					<label for="<?= esc_attr( $feature->key ) ?>"><?= esc_html( $feature->label ) ?></label>

					<?php if ( $locked ) : ?>
						<span class="tomorrow-locked">Set by the theme</span>
					<?php endif ?>

					<p id="<?= esc_attr( $feature->key ) ?>-description" class="description"><?= esc_html( $feature->description ) ?></p>
				</div>
			</div>
		<?php endforeach ?>

		<?php if ( Tab::Updates === $current ) : ?>
			<?php require Plugin::path( 'views/updates.php' ) ?>
		<?php endif ?>

		<?php submit_button() ?>
	</form>
</div>
