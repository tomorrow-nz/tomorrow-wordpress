<?php

use Tomorrow\WordPress\Changes;
use Tomorrow\WordPress\Status;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = Status::collect();
$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

?>
<table class="form-table">
	<tr>
		<th scope="row">Installed version</th>
		<td><?= esc_html( $status['version'] ) ?></td>
	</tr>
	<tr>
		<th scope="row">Latest version</th>
		<td><?= esc_html( $status['latest'] ?? $status['update_error'] ) ?></td>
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
							<input type="radio" name="channel" value="<?= esc_attr( $channel->value ) ?>" <?php checked( Channel::current() === $channel ) ?>>
							<strong><?= esc_html( $channel->name ) ?></strong>
						</label>
						<span class="description"><?= esc_html( $channel->description() ) ?></span>
					</p>
				<?php endforeach ?>
			</fieldset>
		</td>
	</tr>
</table>

<h2>Recent changes to settings</h2>

<?php if ( Changes::all() ) : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col">When</th>
				<th scope="col">Who</th>
				<th scope="col">Setting</th>
				<th scope="col">Changed to</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( array_slice( Changes::all(), 0, 10 ) as $change ) : ?>
				<tr>
					<td><?= esc_html( wp_date( $format, $change['time'] ) ) ?></td>
					<td><?= esc_html( $change['user'] ) ?></td>
					<td><?= esc_html( $change['setting'] ) ?></td>
					<td><?= esc_html( $change['value'] ) ?></td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>
<?php else : ?>
	<p>None yet.</p>
<?php endif ?>

<h2>Changelog</h2>

<?= Updater::changelog() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Markdown::toHtml(). ?>
