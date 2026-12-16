<?php

use Tomorrow\WordPress\Admin\SupportForm;
use Tomorrow\WordPress\ErrorLog;
use Tomorrow\WordPress\Support\Inbox;
use Tomorrow\WordPress\Support\Screenshots;
use Tomorrow\WordPress\Support\Urgency;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

[ 'answers' => $answers, 'errors' => $errors ] = SupportForm::draft();

$user    = wp_get_current_user();
$sent    = '1' === ( $_GET['sent'] ?? '' );
$answer  = fn ( string $key, string $default = '' ): string => (string) ( $answers[ $key ] ?? $default );
$urgency = Urgency::tryFrom( $answer( 'urgency' ) ) ?? Urgency::Normal;
$error   = fn ( string $key ): string => isset( $errors[ $key ] ) ? sprintf( '<p class="description" style="color: #b32d2e;">%s</p>', esc_html( $errors[ $key ] ) ) : '';

?>
<?php if ( $sent ) : ?>
	<div class="notice notice-success inline"><p>Sent to <?= esc_html( Inbox::ADDRESS ) ?>. We will reply to the email address you gave.</p></div>
<?php elseif ( $errors ) : ?>
	<div class="notice notice-error inline"><p><?= esc_html( $errors['send'] ?? 'Not sent yet. Check the fields marked below. Screenshots need choosing again.' ) ?></p></div>
<?php endif ?>

<p>Tell the studio about a problem with this site. It is emailed to <?= esc_html( Inbox::ADDRESS ) ?> from <?= esc_html( get_option( 'admin_email' ) ) ?>, and replies go to the address below.</p>

<form method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ) ?>" enctype="multipart/form-data">
	<input type="hidden" name="action" value="<?= esc_attr( SupportForm::ACTION ) ?>">
	<input type="hidden" name="support[browser]" id="tomorrow-support-browser" value="">
	<?php wp_nonce_field( SupportForm::ACTION ) ?>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="tomorrow-support-subject">Problem</label></th>
			<td>
				<input type="text" class="regular-text" id="tomorrow-support-subject" name="support[subject]" value="<?= esc_attr( $answer( 'subject' ) ) ?>" placeholder="Contact form will not send" required>
				<?= $error( 'subject' ) ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-happened">What happened</label></th>
			<td>
				<textarea class="large-text" rows="5" id="tomorrow-support-happened" name="support[happened]" required><?= esc_textarea( $answer( 'happened' ) ) ?></textarea>
				<p class="description">Include any error message, word for word.</p>
				<?= $error( 'happened' ) ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-steps">Steps to reproduce</label></th>
			<td>
				<textarea class="large-text" rows="4" id="tomorrow-support-steps" name="support[steps]" placeholder="1. Open the Contact page&#10;2. Fill in the form&#10;3. Press Send"><?= esc_textarea( $answer( 'steps' ) ) ?></textarea>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-expected">What should have happened</label></th>
			<td>
				<textarea class="large-text" rows="2" id="tomorrow-support-expected" name="support[expected]"><?= esc_textarea( $answer( 'expected' ) ) ?></textarea>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-page">Page it happens on</label></th>
			<td>
				<input type="url" class="large-text" id="tomorrow-support-page" name="support[page]" value="<?= esc_attr( $answer( 'page' ) ) ?>" placeholder="<?= esc_attr( home_url( '/contact/' ) ) ?>">
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-screenshots">Screenshots</label></th>
			<td>
				<input type="file" id="tomorrow-support-screenshots" name="<?= esc_attr( SupportForm::FILES ) ?>[]" accept="<?= esc_attr( implode( ',', Screenshots::TYPES ) ) ?>" multiple>
				<p class="description">Up to <?= (int) Screenshots::LIMIT ?> images or PDFs, <?= esc_html( size_format( Screenshots::MAX_BYTES ) ) ?> each. A screenshot of the whole window, address bar included, helps most.</p>
				<?= $error( 'screenshots' ) ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-urgency">How urgent</label></th>
			<td>
				<select id="tomorrow-support-urgency" name="support[urgency]">
					<?php foreach ( Urgency::cases() as $case ) : ?>
						<option value="<?= esc_attr( $case->value ) ?>" <?php selected( $urgency->value, $case->value ) ?>><?= esc_html( $case->label() ) ?></option>
					<?php endforeach ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-name">Your name</label></th>
			<td>
				<input type="text" class="regular-text" id="tomorrow-support-name" name="support[name]" value="<?= esc_attr( $answer( 'name', $user->display_name ) ) ?>">
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="tomorrow-support-email">Reply to</label></th>
			<td>
				<input type="email" class="regular-text" id="tomorrow-support-email" name="support[email]" value="<?= esc_attr( $answer( 'email', $user->user_email ) ) ?>" required>
				<?= $error( 'email' ) ?>
			</td>
		</tr>
		<tr>
			<th scope="row">Send with it</th>
			<td>
				<fieldset>
					<label><input type="checkbox" name="support[details]" value="1" checked> Site details: WordPress, PHP, theme and plugin versions</label><br>
					<?php if ( ErrorLog::path() ) : ?>
						<label><input type="checkbox" name="support[log]" value="1" checked> The last lines of this site's error log</label>
					<?php endif ?>
				</fieldset>
			</td>
		</tr>
	</table>

	<?php submit_button( 'Send to Tomorrow®' ) ?>
</form>

<script>
	document.getElementById( 'tomorrow-support-browser' ).value = `${ navigator.userAgent }, window ${ window.innerWidth }x${ window.innerHeight }`
</script>
