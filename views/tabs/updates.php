<?php

use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Status;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = Status::collect();
$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

?>
<form method="post" action="options.php">
	<?php settings_fields( Plugin::SLUG ) ?>

	<table class="form-table">
		<tr>
			<th scope="row">Installed version</th>
			<td><?= esc_html( $status['version'] ) ?></td>
		</tr>
		<tr>
			<th scope="row">Latest on <?= esc_html( Channel::current()->name ) ?></th>
			<td><?= esc_html( $status['latest'] ? Channel::current()->latest( $status['latest'], $status['version'] ) : $status['update_error'] ) ?></td>
		</tr>
		<tr>
			<th scope="row">Last checked</th>
			<td>
				<?= esc_html( $status['last_checked'] ? wp_date( $format, $status['last_checked'] ) : 'Never' ) ?>
				<a href="<?= esc_url( self_admin_url( 'update-core.php?force-check=1' ) ) ?>">Check now</a>
			</td>
		</tr>
		<tr>
			<th scope="row">Automatic updates</th>
			<td><?= $status['auto_update'] ? 'On' : 'Off' ?>. Change this on the <a href="<?= esc_url( self_admin_url( 'plugins.php' ) ) ?>">Plugins screen</a>.</td>
		</tr>
		<tr>
			<th scope="row">Release channel</th>
			<td>
				<fieldset>
					<legend class="screen-reader-text">Release channel</legend>

					<?php foreach ( Channel::cases() as $channel ) : ?>
						<p>
							<label>
								<input type="radio" name="<?= esc_attr( Channel::OPTION ) ?>" value="<?= esc_attr( $channel->value ) ?>" <?php checked( Channel::current() === $channel ) ?>>
								<strong><?= esc_html( $channel->name ) ?></strong>
							</label>
							<span class="description"><?= esc_html( $channel->description() ) ?></span>
						</p>
					<?php endforeach ?>
				</fieldset>
			</td>
		</tr>
	</table>

	<?php submit_button() ?>
</form>

<h2>Changelog</h2>

<?php require Plugin::path( 'views/changelog.php' ) ?>
