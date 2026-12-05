<?php
/**
 * Service area: Leaflet map of every area (core vs extended), a live ZIP checker and the town list.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$areas = sheerline_areas();
$s     = sheerline_settings();
$zid   = wp_unique_id( 'sl-zip-' );
$map   = array(
	'areas' => array_map( static fn( $x ) => array( 'name' => $x['name'], 'lat' => $x['lat'], 'lng' => $x['lng'], 'radius' => $x['radius'], 'extended' => $x['extended'], 'eta' => $x['eta'], 'zips' => $x['zips'] ), $areas ),
	'base'  => array( 'lat' => (float) $s['lat'], 'lng' => (float) $s['lng'], 'label' => get_bloginfo( 'name' ) . ' · ' . $s['address'] ),
	'zoom'  => (int) $a['zoom'],
);
?>
<section <?php echo sheerline_wrapper( 'sl-area' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="sl-area__copy">
		<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
		<p class="sl-area__text"><?php echo esc_html( $a['text'] ); ?></p>
		<form class="sl-zip" data-sl-zip novalidate>
			<label for="<?php echo esc_attr( $zid ); ?>" class="screen-reader-text"><?php esc_html_e( 'ZIP code', 'sheerline-core' ); ?></label>
			<input id="<?php echo esc_attr( $zid ); ?>" name="zip" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" placeholder="<?php esc_attr_e( 'Your ZIP code', 'sheerline-core' ); ?>" autocomplete="postal-code">
			<button type="submit" class="sl-btn sl-btn--solid"><span><?php esc_html_e( 'Check', 'sheerline-core' ); ?></span></button>
			<p class="sl-zip__out" role="status" aria-live="polite"></p>
		</form>
		<ul class="sl-towns">
			<?php foreach ( $areas as $x ) : ?>
				<li class="<?php echo $x['extended'] ? 'is-ext' : ''; ?>" data-town="<?php echo esc_attr( $x['name'] ); ?>">
					<strong><?php echo esc_html( $x['name'] ); ?></strong>
					<span><?php echo esc_html( implode( ', ', $x['zips'] ) ); ?></span>
					<em><?php echo esc_html( $x['extended'] ? __( 'Extended', 'sheerline-core' ) : ( $x['eta'] ?: __( 'Core area', 'sheerline-core' ) ) ); ?></em>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="sl-area__map">
		<div class="sl-map" data-sl-map="<?php echo esc_attr( wp_json_encode( $map ) ); ?>" role="img" aria-label="<?php esc_attr_e( 'Map of the Sheerline service area', 'sheerline-core' ); ?>"></div>
		<div class="sl-area__legend"><span class="is-core"><?php esc_html_e( 'Core area', 'sheerline-core' ); ?></span><span class="is-ext"><?php echo esc_html( sprintf( __( 'Extended · %s trip fee', 'sheerline-core' ), sheerline_money( $s['trip_fee'] ) ) ); ?></span></div>
	</div>
</section>
