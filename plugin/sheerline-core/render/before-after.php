<?php
/**
 * Before / after comparison sliders (keyboard accessible range input under a draggable handle).
 * The "before" side is simulated from the same photograph (grime, moss and haze layers) — labelled as such.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$pairs = array(
	array( 'home-craftsman.webp', 'tex-stains.webp', __( 'Siding soft wash', 'sheerline-core' ), __( 'Two-storey craftsman · Fernhollow', 'sheerline-core' ), 'siding' ),
	array( 'deck-forest.webp', 'tex-lichen.webp', __( 'Deck restoration', 'sheerline-core' ), __( 'Cedar wrap-around deck · Kettle Point', 'sheerline-core' ), 'moss' ),
	array( 'home-stone-drive.webp', 'tex-stains.webp', __( 'Driveway & walks', 'sheerline-core' ), __( 'Stamped concrete · Lantern Hill', 'sheerline-core' ), 'stain' ),
	array( 'view-lake.webp', 'tex-grime.webp', __( 'Window cleaning', 'sheerline-core' ), __( 'Lakeside picture window · Marrow Bay', 'sheerline-core' ), 'glass' ),
	array( 'home-porch-wood.webp', 'tex-lichen.webp', __( 'Porch & entry', 'sheerline-core' ), __( 'Covered porch · North Alder', 'sheerline-core' ), 'moss' ),
	array( 'home-blue-deck.webp', 'tex-stains.webp', __( 'Whole-house wash', 'sheerline-core' ), __( 'Lap siding & deck · Glass Harbor', 'sheerline-core' ), 'siding' ),
);
$pairs = array_slice( $pairs, 0, max( 1, min( 6, (int) $a['count'] ) ) );
?>
<section <?php echo sheerline_wrapper( 'sl-results' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="sl-head sl-head--split">
		<div>
			<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
			<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
		</div>
		<p class="sl-head__note"><?php esc_html_e( 'Photos are stock imagery; the “before” side of each is a simulation for this demo.', 'sheerline-core' ); ?></p>
	</header>
	<div class="sl-ba-grid">
		<?php foreach ( $pairs as $i => list( $img, $tex, $title, $where, $kind ) ) : ?>
			<figure class="sl-ba sl-ba--<?php echo esc_attr( $kind ); ?>" data-sl-ba>
				<?php echo sheerline_demo_img( $img, 'large', $title . ' — after', array( 'class' => 'sl-ba__after' ) ); // phpcs:ignore ?>
				<div class="sl-ba__before" aria-hidden="true">
					<img src="<?php echo esc_url( sheerline_theme_img( $img ) ); ?>" alt="" loading="lazy" decoding="async">
					<span class="sl-grime" style="background-image:url(<?php echo esc_url( sheerline_theme_img( $tex ) ); ?>)"></span>
				</div>
				<span class="sl-ba__tag sl-ba__tag--b"><?php esc_html_e( 'Before', 'sheerline-core' ); ?></span>
				<span class="sl-ba__tag sl-ba__tag--a"><?php esc_html_e( 'After', 'sheerline-core' ); ?></span>
				<input class="sl-ba__range" type="range" min="0" max="100" value="50" aria-label="<?php echo esc_attr( sprintf( __( '%s: drag to compare before and after', 'sheerline-core' ), $title ) ); ?>">
				<span class="sl-ba__handle" aria-hidden="true"></span>
				<figcaption><strong><?php echo esc_html( $title ); ?></strong><span><?php echo esc_html( $where ); ?></span></figcaption>
			</figure>
		<?php endforeach; ?>
	</div>
</section>
