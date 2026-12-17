<?php

use Tomorrow\WordPress\Admin\TestEmail;
use Tomorrow\WordPress\Features\HoldLocalEmail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
$tested = $_GET[ TestEmail::RESULT ] ?? null;
$tester = wp_get_current_user()->user_email;

?>
<h2>Test email</h2>

<?php if ( '1' === $tested ) : ?>
	<div class="notice notice-success inline"><p>Sent to <?= esc_html( $tester ) ?>. If it does not arrive, check the spam folder.</p></div>
<?php elseif ( '0' === $tested ) : ?>
	<div class="notice notice-error inline"><p>The email could not be sent. The reason, where the site was given one, is under Activity on Settings › Tomorrow® › Debugging.</p></div>
<?php endif ?>

<form method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ) ?>">
	<input type="hidden" name="action" value="<?= esc_attr( TestEmail::ACTION ) ?>">
	<?php wp_nonce_field( TestEmail::ACTION ) ?>

	<p>Sends a short email to <?= esc_html( $tester ) ?>, the way the site sends all its email.</p>

	<?php submit_button( 'Send a test email', 'secondary', 'submit', false ) ?>
</form>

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
