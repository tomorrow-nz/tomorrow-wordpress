<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$health = $data['health'];
$rating = match ( true ) {
	null === $health  => 'unknown',
	$health->isGood() => 'good',
	default           => 'improve',
};

?>
<header class="tomorrow-overview__head">
	<h3><span class="dashicons dashicons-heart" aria-hidden="true"></span>Site health</h3>

	<?php if ( $data['url'] ) : ?>
		<a href="<?= esc_url( $data['url'] ) ?>">Site Health</a>
	<?php endif ?>
</header>

<?php if ( $data['url'] ) : ?>
	<div class="tomorrow-health tomorrow-health--<?= esc_attr( $rating ) ?>">
		<svg class="tomorrow-health__ring" viewBox="0 0 36 36" aria-hidden="true" focusable="false">
			<circle cx="18" cy="18" r="15" />
			<circle cx="18" cy="18" r="15" pathLength="100" stroke-dasharray="<?= esc_attr( $health?->score() ?? 0 ) ?> 100" />
		</svg>

		<p>
			<strong><?= esc_html( $health?->label() ?? 'Not checked yet' ) ?></strong>
			<span><?= esc_html( $health ? 'As WordPress last rated it' : 'Open Site Health to run its checks' ) ?></span>
		</p>

		<?php if ( $health ) : ?>
			<dl>
				<?php foreach ( $health->counts() as $label => $count ) : ?>
					<div>
						<dt><?= esc_html( $label ) ?></dt>
						<dd><?= esc_html( number_format_i18n( $count ) ) ?></dd>
					</div>
				<?php endforeach ?>
			</dl>
		<?php endif ?>
	</div>
<?php endif ?>

<?php if ( $data['items'] ) : ?>
	<h4>Needs attention</h4>

	<ul class="tomorrow-overview__notes">
		<?php foreach ( $data['items'] as $item ) : ?>
			<li>
				<span class="dashicons dashicons-<?= esc_attr( $item['icon'] ) ?>" aria-hidden="true"></span>
				<span><?= esc_html( $item['text'] ) ?></span>
				<a href="<?= esc_url( $item['url'] ) ?>"><?= esc_html( $item['link'] ) ?></a>
			</li>
		<?php endforeach ?>
	</ul>
<?php elseif ( $data['url'] ) : ?>
	<p class="tomorrow-overview__clear"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>Nothing else needs attention.</p>
<?php else : ?>
	<p class="tomorrow-overview__clear">Something not right?</p>
<?php endif ?>

<?php if ( $data['support'] ) : ?>
	<p class="tomorrow-overview__support"><a class="button" href="<?= esc_url( $data['support'] ) ?>">Request Support</a></p>
<?php endif ?>
