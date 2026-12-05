<?php
/**
 * Testimonials from the Testimonials post type: two counter-scrolling rows (pause on hover / focus).
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$posts = get_posts(
	array(
		'post_type'      => 'sl_testimonial',
		'posts_per_page' => max( 2, (int) $a['count'] ),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
$card = static function ( WP_Post $p ): string {
	$r = max( 1, min( 5, (int) get_post_meta( $p->ID, '_sl_rating', true ) ?: 5 ) );
	ob_start();
	?>
	<figure class="sl-tq">
		<span class="sl-tq__stars" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5', 'sheerline-core' ), $r ) ); ?>"><?php echo esc_html( str_repeat( '★', $r ) ); ?></span>
		<blockquote><?php echo esc_html( wp_strip_all_tags( $p->post_content ) ); ?></blockquote>
		<figcaption><strong><?php echo esc_html( get_post_meta( $p->ID, '_sl_name', true ) ); ?></strong><span><?php echo esc_html( get_post_meta( $p->ID, '_sl_town', true ) . ' · ' . get_post_meta( $p->ID, '_sl_service', true ) ); ?></span></figcaption>
	</figure>
	<?php
	return (string) ob_get_clean();
};
$half = (int) ceil( count( $posts ) / 2 );
$rows = array( array_slice( $posts, 0, $half ), array_slice( $posts, $half ) );
?>
<section <?php echo sheerline_wrapper( 'sl-testi' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="sl-head sl-head--center">
		<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
	</header>
	<?php if ( ! $posts ) : ?>
		<p class="sl-head--center"><?php esc_html_e( 'Add testimonials under Sheerline → Testimonials.', 'sheerline-core' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $rows as $i => $row ) : if ( ! $row ) { continue; } ?>
		<div class="sl-testi__row<?php echo $i ? ' sl-testi__row--rev' : ''; ?>" tabindex="0">
			<div class="sl-testi__track">
				<?php foreach ( array( 0, 1 ) as $dup ) : ?>
					<div class="sl-testi__set"<?php echo $dup ? ' aria-hidden="true"' : ''; ?>><?php foreach ( $row as $p ) { echo $card( $p ); } // phpcs:ignore ?></div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
	<p class="sl-testi__note"><?php esc_html_e( 'Sample testimonials — demo content for a fictional company.', 'sheerline-core' ); ?></p>
</section>
