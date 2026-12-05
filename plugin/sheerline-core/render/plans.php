<?php
/**
 * Maintenance plans (three tiers). Edit tiers in the block's attributes (code editor) or replace the block.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a = $attributes;
?>
<section <?php echo sheerline_wrapper( 'sl-plans' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="sl-head sl-head--center">
		<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
	</header>
	<div class="sl-plans__grid">
		<?php foreach ( (array) $a['items'] as $p ) : ?>
			<article class="sl-plan<?php echo ! empty( $p['featured'] ) ? ' is-featured' : ''; ?>">
				<header>
					<h3><?php echo esc_html( $p['name'] ); ?></h3>
					<p class="sl-plan__price"><strong><?php echo esc_html( $p['price'] ); ?></strong><span><?php echo esc_html( $p['per'] ); ?></span></p>
					<p class="sl-plan__note"><?php echo esc_html( $p['note'] ); ?></p>
				</header>
				<ul class="sl-ticks"><?php foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $p['features'] ) ) ) as $f ) : ?><li><?php echo esc_html( $f ); ?></li><?php endforeach; ?></ul>
				<a class="sl-btn <?php echo ! empty( $p['featured'] ) ? 'sl-btn--solid' : 'sl-btn--ghost'; ?>" href="<?php echo esc_url( home_url( '/quote/' ) ); ?>"><span><?php echo esc_html( sprintf( __( 'Start with %s', 'sheerline-core' ), $p['name'] ) ); ?></span></a>
			</article>
		<?php endforeach; ?>
	</div>
</section>
