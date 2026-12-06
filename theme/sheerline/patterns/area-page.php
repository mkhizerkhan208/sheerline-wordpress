<?php
/**
 * Title: Page — Service area
 * Slug: sheerline/area-page
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:sheerline/page-hero {"align": "full", "eyebrow": "Service area", "heading": "Across the West Sound.", "text": "Eight towns, three crews, one yard in Cedar Reach. Check your ZIP below.", "demo": "home-lake-deck.webp"} /-->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--area","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--area" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/service-area {"align":"wide","zoom":11} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"sl-sec sl-faq","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"white","textColor":"ink","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-faq has-ink-color has-white-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:heading {"className":"is-style-reveal"} --><h2 class="wp-block-heading is-style-reveal">Coverage <em>questions</em></h2><!-- /wp:heading -->
<!-- wp:details --><details class="wp-block-details"><summary>What is an extended area?</summary><!-- wp:paragraph --><p>Towns further from our yard. The work and the prices are the same; a small trip fee is added, and it is always shown in your estimate.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>Do you serve the islands?</summary><!-- wp:paragraph --><p>Yes — Westmoor Island has a weekly Thursday run by ferry. Book any Thursday window.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>My ZIP is not listed. Can you still come?</summary><!-- wp:paragraph --><p>Often, for larger jobs. Call the office and we will see what we can do.</p><!-- /wp:paragraph --></details><!-- /wp:details -->

</div>
<!-- /wp:group -->
