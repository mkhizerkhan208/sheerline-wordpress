<?php
/**
 * Single service: hero behind rain-on-glass, pricing facts, what's included, other services.
 * Placed by the single-sl_service template; the post content follows it.
 *
 * @var array    $attributes
 * @var WP_Block $block
 */

defined( 'ABSPATH' ) || exit;

$pid  = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
$post = $pid ? get_post( $pid ) : null;
if ( ! $post || 'sl_service' !== $post->post_type ) {
	$all  = sheerline_services();
	$post = $all ? get_post( $all[0]['id'] ) : null;
}
if ( ! $post ) {
	echo '<p>' . esc_html__( 'Service detail appears on service pages.', 'sheerline-core' ) . '</p>';
	return;
}
$s   = sheerline_service_data( $post );
$img = $s['image'] ? $s['image'] : sheerline_theme_img( 'hero-villa.webp' );
if ( function_exists( 'wp_enqueue_script_module' ) ) {
	wp_enqueue_script_module( 'sheerline-glass' );
}
$quote = add_query_arg( 'service', $s['slug'], home_url( '/quote/' ) );
?>
<div <?php echo sheerline_wrapper( 'sl-sd' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<section class="sl-phero sl-phero--service" data-sl-glass="rain" data-tex="<?php echo esc_attr( wp_json_encode( array( 'image' => $img ) ) ); ?>">
		<div class="sl-phero__stage">
			<img class="sl-phero__poster" src="<?php echo esc_url( $img ); ?>" alt="" decoding="async" fetchpriority="high">
			<canvas class="sl-phero__canvas" aria-hidden="true"></canvas>
			<div class="sl-phero__shade" aria-hidden="true"></div>
		</div>
		<div class="sl-phero__copy">
			<p class="sl-eyebrow"><a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'Services', 'sheerline-core' ); ?></a> / <?php echo esc_html( $s['title'] ); ?></p>
			<h1 class="sl-phero__title"><?php echo esc_html( $s['title'] ); ?></h1>
			<p class="sl-phero__text"><?php echo esc_html( $s['tagline'] ); ?></p>
		</div>
	</section>

	<div class="sl-sd__facts">
		<div><small><?php esc_html_e( 'From', 'sheerline-core' ); ?></small><strong><?php echo esc_html( sheerline_money( $s['from'] ) ); ?></strong></div>
		<div><small><?php esc_html_e( 'Priced by', 'sheerline-core' ); ?></small><strong><?php echo esc_html( sheerline_money( $s['rate'] ) . ' / ' . rtrim( $s['unit'], 's' ) ); ?></strong></div>
		<?php if ( $s['duration'] ) : ?><div><small><?php esc_html_e( 'Time on site', 'sheerline-core' ); ?></small><strong><?php echo esc_html( $s['duration'] ); ?></strong></div><?php endif; ?>
		<div class="sl-sd__cta"><a class="sl-btn sl-btn--solid" href="<?php echo esc_url( $quote ); ?>" data-magnetic><span><?php esc_html_e( 'Estimate this service', 'sheerline-core' ); ?></span></a></div>
	</div>

	<?php if ( $s['includes'] ) : ?>
		<section class="sl-sd__inc">
			<h2><?php esc_html_e( 'Every visit includes', 'sheerline-core' ); ?></h2>
			<ul class="sl-ticks sl-ticks--big"><?php foreach ( $s['includes'] as $inc ) : ?><li><?php echo esc_html( $inc ); ?></li><?php endforeach; ?></ul>
		</section>
	<?php endif; ?>
</div>
