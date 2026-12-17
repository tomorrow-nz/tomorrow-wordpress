<?php

use Tomorrow\WordPress\Features;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$groups = [];

foreach ( Features::all() as $feature ) {
	$groups[ $feature->group ][] = $feature;
}

?>
<?php foreach ( $groups as $group => $features ) : ?>
	<h3><?= esc_html( $group ) ?></h3>

	<ul>
		<?php foreach ( $features as $feature ) : ?>
			<li><strong><?= esc_html( $feature->label ) ?>.</strong> <?= esc_html( $feature->explained() ) ?></li>
		<?php endforeach ?>
	</ul>
<?php endforeach ?>
