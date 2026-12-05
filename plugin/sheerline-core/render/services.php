<?php
/**
 * Services from the Services post type. Layout "grid" (cards with hover photo) or "list" (detailed rows).
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a    = $attributes;
$list = array_slice( sheerline_services(), 0, max( 1, (int) $a['count'] ) );
$rows = 'list' === $a['layout'];
?>
<section <?php echo sheerline_wrapper( 'sl-services' . ( $rows ? ' sl-services--list' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="sl-head">
		<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
	</header>
	<?php if ( ! $list ) : ?>
		<p><?php esc_html_e( 'Add services under Sheerline → Services.', 'sheerline-core' ); ?></p>
	<?php elseif ( $rows ) : ?>
		<ol class="sl-svc-rows">
			<?php foreach ( $list as $i => $s ) : ?>
				<li class="sl-svc-row" id="<?php echo esc_attr( $s['slug'] ); ?>">
					<a class="sl-svc-row__media" href="<?php echo esc_url( $s['url'] ); ?>" tabindex="-1" aria-hidden="true">
						<?php if ( $s['image'] ) : ?><img src="<?php echo esc_url( $s['image'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
					</a>
					<div class="sl-svc-row__body">
						<span class="sl-svc-row__n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<h3><a href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['title'] ); ?></a></h3>
						<p class="sl-svc-row__tag"><?php echo esc_html( $s['tagline'] ); ?></p>
						<?php if ( $s['includes'] ) : ?>
							<ul class="sl-ticks"><?php foreach ( array_slice( $s['includes'], 0, 4 ) as $inc ) : ?><li><?php echo esc_html( $inc ); ?></li><?php endforeach; ?></ul>
						<?php endif; ?>
						<div class="sl-svc-row__foot">
							<span class="sl-price"><small><?php esc_html_e( 'from', 'sheerline-core' ); ?></small> <?php echo esc_html( sheerline_money( $s['from'] ) ); ?></span>
							<?php if ( $s['duration'] ) : ?><span class="sl-meta"><?php echo esc_html( $s['duration'] ); ?></span><?php endif; ?>
							<a class="sl-link" href="<?php echo esc_url( add_query_arg( 'service', $s['slug'], home_url( '/quote/' ) ) ); ?>"><?php esc_html_e( 'Estimate this', 'sheerline-core' ); ?> →</a>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php else : ?>
		<div class="sl-svc-grid">
			<?php foreach ( $list as $i => $s ) : ?>
				<a class="sl-svc" href="<?php echo esc_url( $s['url'] ); ?>" data-cursor="<?php esc_attr_e( 'View', 'sheerline-core' ); ?>">
					<span class="sl-svc__media"><?php if ( $s['image'] ) : ?><img src="<?php echo esc_url( $s['image'] ); ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
					<span class="sl-svc__top"><?php echo sheerline_icon( $s['icon'] ); // phpcs:ignore ?><span class="sl-svc__n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span></span>
					<span class="sl-svc__body">
						<strong class="sl-svc__title"><?php echo esc_html( $s['title'] ); ?></strong>
						<span class="sl-svc__tag"><?php echo esc_html( $s['tagline'] ); ?></span>
						<span class="sl-svc__price"><?php esc_html_e( 'from', 'sheerline-core' ); ?> <b><?php echo esc_html( sheerline_money( $s['from'] ) ); ?></b></span>
					</span>
					<span class="sl-svc__arrow" aria-hidden="true">→</span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
