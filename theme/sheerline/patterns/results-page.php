<?php
/**
 * Title: Page — Results
 * Slug: sheerline/results-page
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:sheerline/page-hero {"align": "full", "eyebrow": "Results", "heading": "Before. After. Drag the line.", "text": "A few recent jobs from around the West Sound. Drag each line to compare.", "demo": "home-pool.webp"} /-->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--results","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--results" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/before-after {"align":"wide","count":6,"eyebrow":"Recent work","heading":"Six homes. Six Saturdays."} /-->
</div>
<!-- /wp:group -->
<!-- wp:sheerline/pressure-wash {"align":"full","eyebrow":"Try it yourself · scroll to wash","heading":"Watch a deck come back."} /-->
<!-- wp:sheerline/testimonials {"align":"full"} /-->
