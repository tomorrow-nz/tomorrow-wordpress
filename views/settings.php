<?php

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\ErrorLog;
use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Plugin;
use Tomorrow\WordPress\Source;
use Tomorrow\WordPress\Status;
use Tomorrow\WordPress\Updates\Channel;
use Tomorrow\WordPress\Updates\Updater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = Status::collect();
$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

?>
<div class="wrap" style="max-width: 900px;">
	<h1><?= esc_html( Plugin::NAME ) ?></h1>

	<h2>Features</h2>

	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col">Feature</th>
				<th scope="col">State</th>
				<th scope="col">Change it</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( Features::all() as $feature ) : ?>
				<tr>
					<td><?= esc_html( $feature->label ) ?></td>
					<td><?= Features::isEnabled( $feature ) ? 'On' : 'Off' ?></td>
					<td>
						<?php if ( Source::Theme === Features::source( $feature ) ) : ?>
							Set by the theme
						<?php else : ?>
							<a href="<?= esc_url( $feature->page->url() ) ?>">Settings &rsaquo; <?= esc_html( $feature->page->name ) ?></a>
						<?php endif ?>
					</td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>

	<h2>Updates</h2>

	<form method="post" action="options.php">
		<?php settings_fields( Plugin::SLUG ) ?>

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

	<h2>Activity</h2>

	<?php if ( ActivityLog::all() ) : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col">When</th>
					<th scope="col">Who</th>
					<th scope="col">What</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( ActivityLog::all() as $entry ) : ?>
					<tr>
						<td><?= esc_html( wp_date( $format, $entry['time'] ) ) ?></td>
						<td><?= esc_html( $entry['user'] ) ?></td>
						<td><?= esc_html( $entry['message'] ) ?></td>
					</tr>
				<?php endforeach ?>
			</tbody>
		</table>
	<?php else : ?>
		<p>Nothing yet.</p>
	<?php endif ?>

	<h2><label for="tomorrow-debug">Debug information</label></h2>

	<textarea id="tomorrow-debug" class="large-text code" rows="16" readonly onfocus="this.select()"><?= esc_textarea( wp_json_encode( $status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ?></textarea>

	<p>There is more under <a href="<?= esc_url( admin_url( 'site-health.php?tab=debug' ) ) ?>">Site Health</a>.</p>

	<h2><label for="tomorrow-errors">PHP errors</label></h2>

	<?php if ( ErrorLog::tail() ) : ?>
		<textarea id="tomorrow-errors" class="large-text code" rows="16" readonly><?= esc_textarea( ErrorLog::tail() ) ?></textarea>
	<?php elseif ( ErrorLog::path() ) : ?>
		<p>The log is empty.</p>
	<?php else : ?>
		<p>This site does not keep its own error log.</p>
	<?php endif ?>

	<h2>Changelog</h2>

	<?= Updater::changelog() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by Markdown::toHtml(). ?>
</div>
