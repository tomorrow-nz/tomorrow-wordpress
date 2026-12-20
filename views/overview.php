<?php

use Tomorrow\WordPress\Overview\Overview;
use Tomorrow\WordPress\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = count( $graphs );

?>
<div class="tomorrow-overview-row">
	<div id="<?= esc_attr( Overview::ID ) ?>" class="postbox <?= esc_attr( $classes ) ?>">
		<div class="postbox-header">
			<h2 class="hndle"><?= esc_html( Overview::TITLE ) ?></h2>

			<div class="handle-actions hide-if-no-js">
				<button type="button" class="handlediv" aria-expanded="<?= str_contains( $classes, 'closed' ) ? 'false' : 'true' ?>">
					<span class="screen-reader-text">Toggle panel: <?= esc_html( Overview::TITLE ) ?></span>
					<span class="toggle-indicator" aria-hidden="true"></span>
				</button>
			</div>
		</div>

		<div class="inside">
			<div class="tomorrow-overview is-entering">
				<section class="tomorrow-hero" aria-label="At a glance">
					<header class="tomorrow-hero__head">
						<div class="tomorrow-hero__site">
							<h3><?= esc_html( get_bloginfo( 'name' ) ) ?></h3>

							<p>
								<a href="<?= esc_url( home_url( '/' ) ) ?>"><?= esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) ?></a>
								<span><?= esc_html( wp_date( 'l j F' ) ) ?></span>
							</p>
						</div>

						<?php require Plugin::path( 'views/overview/new.php' ) ?>
					</header>

					<?php if ( $graphs ) : ?>
						<div class="tomorrow-hero__graphs">
							<?php foreach ( $graphs as $place => $graph ) : ?>
								<?php require Plugin::path( 'views/overview/graph.php' ) ?>
							<?php endforeach ?>
						</div>
					<?php endif ?>
				</section>

				<?php if ( $columns ) : ?>
					<div class="tomorrow-overview__columns">
						<?php foreach ( $columns as $view => $data ) : ?>
							<section class="tomorrow-overview__panel tomorrow-overview__panel--<?= esc_attr( $view ) ?>" style="--order: <?= esc_attr( $order++ ) ?>">
								<?php require Plugin::path( "views/overview/{$view}.php" ) ?>
							</section>
						<?php endforeach ?>
					</div>
				<?php endif ?>

				<footer class="tomorrow-overview__foot" style="--order: <?= esc_attr( $order ) ?>">
					<nav aria-label="Shortcuts">
						<?php foreach ( $links as $label => $url ) : ?>
							<a href="<?= esc_url( $url ) ?>"><?= esc_html( $label ) ?></a>
						<?php endforeach ?>
					</nav>

					<p class="tomorrow-overview__credit">
						Managed by

						<?php if ( $support ) : ?>
							<a href="<?= esc_url( $support ) ?>" title="Get help from Tomorrow"><span class="tomorrow-overview__mark" role="img" aria-label="Tomorrow"></span><span class="screen-reader-text">. Get help</span></a>
						<?php else : ?>
							<span class="tomorrow-overview__mark" role="img" aria-label="Tomorrow"></span>
						<?php endif ?>
					</p>
				</footer>
			</div>
		</div>
	</div>
</div>
