<?php
/**
 * Hero: the page opens behind a dirty window (real grime, dust and mineral water spots, rain running down),
 * then a squeegee sweeps across in pro "fanning" passes and reveals the crisp photograph behind,
 * with a glint where the glass turns clean. WebGL (Three.js shaders) — the clean photo is the poster,
 * the no-WebGL fallback and the reduced-motion view.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a   = $attributes;
$img = sheerline_img_attr( $a, 'image', 'hero-villa.webp' );
if ( function_exists( 'wp_enqueue_script_module' ) ) {
	wp_enqueue_script_module( 'sheerline-glass' );
}
$tex = array(
	'image' => $img,
	'grime' => esc_url( sheerline_theme_img( 'tex-grime.webp' ) ),
	'dust'  => esc_url( sheerline_theme_img( 'tex-dust.webp' ) ),
);
?>
<section <?php echo sheerline_wrapper( 'sl-hero', array( 'data-sl-glass' => 'hero', 'data-tex' => wp_json_encode( $tex ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sl-hero__stage">
		<img class="sl-hero__poster" src="<?php echo $img; // phpcs:ignore ?>" alt="<?php esc_attr_e( 'A bright white modern home with floor-to-ceiling glass beside a turquoise pool', 'sheerline-core' ); ?>" fetchpriority="high" decoding="async">
		<canvas class="sl-hero__canvas" aria-hidden="true"></canvas>
		<div class="sl-hero__shade" aria-hidden="true"></div>
	</div>
	<div class="sl-hero__copy">
		<p class="sl-eyebrow sl-hero__eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h1 class="sl-hero__title"><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h1>
		<div class="sl-hero__row">
			<p class="sl-hero__text"><?php echo esc_html( $a['text'] ); ?></p>
			<div class="sl-hero__ctas">
				<a class="sl-btn sl-btn--solid" href="<?php echo esc_url( $a['ctaUrl'] ); ?>" data-magnetic><span><?php echo esc_html( $a['ctaText'] ); ?></span><svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M4 10h11M11 5l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></a>
				<?php if ( $a['cta2Text'] ) : ?>
					<a class="sl-btn sl-btn--glass" href="<?php echo esc_url( $a['cta2Url'] ); ?>"><span><?php echo esc_html( $a['cta2Text'] ); ?></span></a>
				<?php endif; ?>
			</div>
		</div>
		<ul class="sl-hero__trust">
			<li><?php esc_html_e( 'Licensed · bonded · insured', 'sheerline-core' ); ?></li>
			<li><?php esc_html_e( 'Price before we arrive', 'sheerline-core' ); ?></li>
			<li><?php echo esc_html( sheerline_opt( 'guarantee' ) ); ?></li>
		</ul>
	</div>
	<button type="button" class="sl-hero__replay" data-sl-replay hidden><svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true"><path d="M4 10a6 6 0 1 0 2-4.5M4 3v3h3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg><span><?php esc_html_e( 'Clean it again', 'sheerline-core' ); ?></span></button>
	<p class="sl-hero__hint" aria-hidden="true"><span class="sl-dot"></span><?php esc_html_e( 'Real-time WebGL glass · drag across it to wipe', 'sheerline-core' ); ?></p>
	<div class="sl-hero__scroll" aria-hidden="true"><span></span></div>
</section>
