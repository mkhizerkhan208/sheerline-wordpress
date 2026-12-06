<?php
/**
 * The pressure-washer moment. A pinned, scroll-driven WebGL scene: a stainless lance and a 25° fan tip
 * sweep the surface in overlapping lanes; the jet (a translucent fan sheet, thousands of droplets,
 * splash-back and drifting mist) strips the grime exactly where it lands, leaving a wet, glossy, clean
 * path that slowly dries. Choose deck, concrete or stone. No WebGL or reduced motion → a drag slider.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a = $attributes;
if ( function_exists( 'wp_enqueue_script_module' ) ) {
	wp_enqueue_script_module( 'sheerline-washer' );
}
$surfaces = array(
	array( 'key' => 'deck', 'label' => __( 'Cedar deck', 'sheerline-core' ), 'img' => sheerline_theme_img( 'surface-deck.webp' ), 'psi' => '1,200', 'tip' => '40°', 'note' => __( 'Low pressure, with the grain', 'sheerline-core' ) ),
	array( 'key' => 'concrete', 'label' => __( 'Concrete drive', 'sheerline-core' ), 'img' => sheerline_theme_img( 'surface-concrete.webp' ), 'psi' => '3,000', 'tip' => '25°', 'note' => __( 'Rotary surface cleaner + hot rinse', 'sheerline-core' ) ),
	array( 'key' => 'stone', 'label' => __( 'Stone patio', 'sheerline-core' ), 'img' => sheerline_theme_img( 'surface-stone.webp' ), 'psi' => '2,200', 'tip' => '25°', 'note' => __( 'Joint-safe, then re-sanded', 'sheerline-core' ) ),
);
$tex = array(
	'lichen' => sheerline_theme_img( 'tex-lichen.webp' ),
	'stains' => sheerline_theme_img( 'tex-stains.webp' ),
	'grime'  => sheerline_theme_img( 'tex-grime.webp' ),
);
?>
<section <?php echo sheerline_wrapper( 'sl-wash', array( 'data-sl-wash' => wp_json_encode( array( 'surfaces' => $surfaces, 'tex' => $tex ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sl-wash__sticky">
		<div class="sl-wash__stage">
			<div class="sl-wash__fallback" data-sl-ba>
				<img class="sl-wash__clean" src="<?php echo esc_url( $surfaces[0]['img'] ); ?>" alt="<?php esc_attr_e( 'Cedar deck boards after cleaning', 'sheerline-core' ); ?>" loading="lazy" decoding="async">
				<div class="sl-ba__before sl-wash__before" aria-hidden="true">
					<img src="<?php echo esc_url( $surfaces[0]['img'] ); ?>" alt="" loading="lazy" decoding="async">
					<span class="sl-grime" style="background-image:url(<?php echo esc_url( $tex['lichen'] ); ?>)"></span>
				</div>
				<input class="sl-ba__range" type="range" min="0" max="100" value="50" aria-label="<?php esc_attr_e( 'Before and after: drag to compare', 'sheerline-core' ); ?>">
				<span class="sl-ba__handle" aria-hidden="true"></span>
			</div>
			<canvas class="sl-wash__canvas" aria-hidden="true"></canvas>
			<div class="sl-wash__vignette" aria-hidden="true"></div>
		</div>
		<div class="sl-wash__copy">
			<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
			<h2 class="sl-wash__title"><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
			<p class="sl-wash__text"><?php echo esc_html( $a['text'] ); ?></p>
			<div class="sl-wash__surfaces" role="group" aria-label="<?php esc_attr_e( 'Surface', 'sheerline-core' ); ?>">
				<?php foreach ( $surfaces as $i => $s ) : ?>
					<button type="button" class="sl-chip<?php echo 0 === $i ? ' is-on' : ''; ?>" data-surface="<?php echo esc_attr( $s['key'] ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $s['label'] ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
		<dl class="sl-wash__hud" aria-live="polite">
			<div><dt><?php esc_html_e( 'Pressure', 'sheerline-core' ); ?></dt><dd><span data-hud="psi"><?php echo esc_html( $surfaces[0]['psi'] ); ?></span> <small>PSI</small></dd></div>
			<div><dt><?php esc_html_e( 'Tip', 'sheerline-core' ); ?></dt><dd data-hud="tip"><?php echo esc_html( $surfaces[0]['tip'] ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Method', 'sheerline-core' ); ?></dt><dd data-hud="note"><?php echo esc_html( $surfaces[0]['note'] ); ?></dd></div>
			<div class="sl-wash__meter"><dt><?php esc_html_e( 'Clean', 'sheerline-core' ); ?></dt><dd><span data-hud="pct">0</span>%</dd><i><b data-hud="bar"></b></i></div>
		</dl>
		<p class="sl-wash__hint" aria-hidden="true"><span class="sl-dot"></span><?php esc_html_e( 'Real-time WebGL · keep scrolling to wash', 'sheerline-core' ); ?></p>
	</div>
</section>
