<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="notice notice-warning inline">
	<p>This server already sends its email through a mail relay, <?= esc_html( $relay ) ?>. Sending through SMTP2GO overrules the relay for this site, so only switch it on here if the site was sending with the SMTP2GO plugin.</p>
</div>
