<?php

use Tomorrow\WordPress\Library;
use Tomorrow\WordPress\Packages\Packages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$packages = Packages::checked();

?>
<p>
	<?php if ( Library::isLoaded() ) : ?>
		Packages marked Plugin are updated when this plugin is.
	<?php else : ?>
		This theme has its own packages, so the plugin's copies are not used.
	<?php endif ?>
</p>

<?php if ( $packages ) : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col">Package</th>
				<th scope="col">Installed</th>
				<th scope="col">Latest</th>
				<th scope="col">Status</th>
				<th scope="col">Comes from</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $packages as $package ) : ?>
				<tr>
					<td><?= esc_html( $package->name ) ?></td>
					<td><?= esc_html( ltrim( $package->version, 'v' ) ) ?></td>
					<td><?= esc_html( ltrim( $package->latest ?? '', 'v' ) ) ?></td>
					<td>
						<?php if ( 'Outdated' === $package->status() ) : ?>
							<strong style="color: #b32d2e;">Outdated</strong>
						<?php else : ?>
							<?= esc_html( $package->status() ) ?>
						<?php endif ?>
					</td>
					<td><?= esc_html( $package->source ) ?></td>
				</tr>
			<?php endforeach ?>
		</tbody>
	</table>
<?php endif ?>
