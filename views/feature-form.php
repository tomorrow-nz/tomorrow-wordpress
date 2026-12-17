<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<form method="post" action="options.php">
	<?php settings_fields( $screen->group() ) ?>

	<table class="form-table" role="presentation">
		<?php do_settings_fields( $screen->group(), 'default' ) ?>
	</table>

	<?php do_settings_sections( $screen->group() ) ?>

	<?php submit_button() ?>
</form>
