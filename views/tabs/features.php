<?php

use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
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
