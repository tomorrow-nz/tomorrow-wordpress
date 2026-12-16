<?php

use Tomorrow\WordPress\Features;
use Tomorrow\WordPress\Source;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$groups = [];

foreach ( Features::all() as $feature ) {
	$groups[ $feature->group ][] = $feature;
}

?>
<?php foreach ( $groups as $group => $features ) : ?>
	<h2><?= esc_html( $group ) ?></h2>

	<table class="widefat striped" style="margin-bottom: 24px;">
		<thead>
			<tr>
				<th scope="col">Feature</th>
				<th scope="col" style="width: 60px;">State</th>
				<th scope="col" style="width: 160px;">Change it</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $features as $feature ) : ?>
				<tr>
					<td>
						<strong><?= esc_html( $feature->label ) ?></strong>
						<p class="description"><?= esc_html( $feature->description ) ?></p>
					</td>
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
<?php endforeach ?>
