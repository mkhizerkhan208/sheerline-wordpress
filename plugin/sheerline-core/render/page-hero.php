<?php
/**
 * Page hero: a photograph behind a pane of glass with rain running down it (WebGL refraction).
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a   = $attributes;
$img = sheerline_img_attr( $a, 'image', $a['demo'] ?: 'home-lake-deck.webp' );
if ( $a['rain'] && function_exists( 'wp_enqueue_script_module' ) ) {
	wp_enqueue_script_module( 'sheerline-glass' );
}
$extra = $a['rain'] ? array( 'data-sl-glass' => 'rain', 'data-tex' => wp_json_encode( array( 'image' => $img ) ) ) : array();
?>
<section <?php echo sheerline_wrapper( 'sl-phero', $extra ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sl-phero__stage">
		<img class="sl-phero__poster" src="<?php echo $img; // phpcs:ignore ?>" alt="" decoding="async" fetchpriority="high">
		<canvas class="sl-phero__canvas" aria-hidden="true"></canvas>
		<div class="sl-phero__shade" aria-hidden="true"></div>
	</div>
	<div class="sl-phero__copy">
		<?php if ( $a['eyebrow'] ) : ?><p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
		<h1 class="sl-phero__title"><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h1>
		<?php if ( $a['text'] ) : ?><p class="sl-phero__text"><?php echo esc_html( $a['text'] ); ?></p><?php endif; ?>
	</div>
</section>
