<?php

use Tomorrow\WordPress\ActivityLog;
use Tomorrow\WordPress\ErrorLog;
use Tomorrow\WordPress\Features\HoldLocalEmail;
use Tomorrow\WordPress\Status;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = Status::collect();
$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

?>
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

<?php if ( HoldLocalEmail::held() ) : ?>
	<h2>Held email</h2>

	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col">When</th>
				<th scope="col">To</th>
				<th scope="col">Email</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( HoldLocalEmail::held() as $email ) : ?>
				<tr>
					<td><?= esc_html( wp_date( $format, $email['time'] ) ) ?></td>
					<td><?= esc_html( $email['to'] ) ?></td>
					<td>
						<details>
							<summary><?= esc_html( $email['subject'] ) ?></summary>
							<pre style="white-space: pre-wrap;"><?= esc_html( $email['message'] ) ?></pre>
						</details>
					</td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>
<?php endif ?>

<h2><label for="tomorrow-errors">PHP errors</label></h2>

<?php if ( ErrorLog::tail() ) : ?>
	<textarea id="tomorrow-errors" class="large-text code" rows="16" readonly><?= esc_textarea( ErrorLog::tail() ) ?></textarea>
<?php elseif ( ErrorLog::path() ) : ?>
	<p>The log is empty.</p>
<?php else : ?>
	<p>This site does not keep its own error log.</p>
<?php endif ?>

<h2><label for="tomorrow-debug">Debug information</label></h2>

<textarea id="tomorrow-debug" class="large-text code" rows="16" readonly onfocus="this.select()"><?= esc_textarea( wp_json_encode( $status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ?></textarea>

<p>There is more under <a href="<?= esc_url( admin_url( 'site-health.php?tab=debug' ) ) ?>">Site Health</a>.</p>
