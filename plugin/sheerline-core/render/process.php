<?php
/**
 * How a visit works: four steps with a line that fills as you scroll.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$steps = array(
	array( __( 'Instant estimate', 'sheerline-core' ), __( 'Pick services and sizes online. You see a price range as you go — no call-backs to find out.', 'sheerline-core' ), 'house' ),
	array( __( 'Choose a window', 'sheerline-core' ), __( 'A two-hour arrival window on a day that suits you. We text when the van is twenty minutes out.', 'sheerline-core' ), 'drop' ),
	array( __( 'Walk-round & clean', 'sheerline-core' ), __( 'The crew lead confirms the price at your door, protects plants and furniture, then gets to work.', 'sheerline-core' ), 'jet' ),
	array( __( 'Inspect together', 'sheerline-core' ), __( 'We walk the job with you before we leave. Rain within 48 hours on fresh glass? We come back free.', 'sheerline-core' ), 'glass' ),
);
?>
<section <?php echo sheerline_wrapper( 'sl-process' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="sl-head">
		<p class="sl-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="sl-head__title" data-reveal><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
	</header>
	<ol class="sl-steps" data-sl-steps>
		<span class="sl-steps__line" aria-hidden="true"><i></i></span>
		<?php foreach ( $steps as $i => list( $t, $d, $ico ) ) : ?>
			<li class="sl-step">
				<span class="sl-step__ico"><?php echo sheerline_icon( $ico ); // phpcs:ignore ?></span>
				<span class="sl-step__n"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
				<h3><?php echo esc_html( $t ); ?></h3>
				<p><?php echo esc_html( $d ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
</section>
