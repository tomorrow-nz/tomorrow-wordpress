<?php

use Tomorrow\WordPress\Changelog;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$colours = [
	'Added'   => '#00713a',
	'Changed' => '#2271b1',
	'Fixed'   => '#996800',
	'Removed' => '#b32d2e',
];

$code = fn ( string $text ): string => preg_replace( '/`([^`]+)`/', '<code>$1</code>', esc_html( $text ) );

?>
<?php foreach ( Changelog::releases() as $release ) : ?>
	<div class="card" style="max-width: none; margin-top: 12px; padding: 4px 20px 12px;">
		<h3 style="display: flex; align-items: baseline; gap: 10px;">
			<?= esc_html( $release['version'] ) ?>

			<?php if ( Plugin::version() === $release['version'] ) : ?>
				<span style="background: #edfaef; border-radius: 3px; color: #00713a; font-size: 12px; font-weight: 500; padding: 2px 8px;">Installed</span>
			<?php endif ?>

			<span style="color: #646970; font-size: 13px; font-weight: 400; margin-left: auto;"><?= esc_html( wp_date( get_option( 'date_format' ), strtotime( $release['date'] ) ) ) ?></span>
		</h3>

		<table style="border-spacing: 0 6px;">
			<?php foreach ( $release['changes'] as $change ) : ?>
				<tr>
					<td style="vertical-align: top; width: 76px;">
						<?php if ( $change['kind'] ) : ?>
							<span style="border: 1px solid currentColor; border-radius: 3px; color: <?= esc_attr( $colours[ $change['kind'] ] ) ?>; font-size: 11px; font-weight: 600; padding: 1px 6px; text-transform: uppercase;"><?= esc_html( $change['kind'] ) ?></span>
						<?php endif ?>
					</td>
					<td><?= $code( $change['text'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before the code tags are added. ?></td>
				</tr>
			<?php endforeach ?>
		</table>
	</div>
<?php endforeach ?>
