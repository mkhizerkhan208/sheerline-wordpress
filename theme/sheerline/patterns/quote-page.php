<?php
/**
 * Title: Page — Instant quote
 * Slug: sheerline/quote-page
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:sheerline/page-hero {"align": "full", "eyebrow": "Instant quote", "heading": "Your price, before we arrive.", "text": "Four quick steps. A live estimate the whole way. We confirm by text within one business hour.", "demo": "view-dark-room.webp"} /-->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--quote","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--quote" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/quote {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"sl-sec sl-faq","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"white","textColor":"ink","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-faq has-ink-color has-white-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:heading {"className":"is-style-reveal"} --><h2 class="wp-block-heading is-style-reveal">Good to <em>know</em></h2><!-- /wp:heading -->
<!-- wp:details --><details class="wp-block-details"><summary>How do you price a job?</summary><!-- wp:paragraph --><p>By size, not by the hour: windows by the pane, flatwork by the square foot, gutters by the linear foot, with a small uplift for two- and three-storey homes. The instant estimate uses exactly those numbers, and the crew lead confirms the final price at your door before starting.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>Do I need to be home?</summary><!-- wp:paragraph --><p>Only for interior window cleaning. For everything outside, leave a gate unlocked and we will text before and after photos.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>What if it rains after a window clean?</summary><!-- wp:paragraph --><p>Rain within 48 hours that leaves spots on fresh glass? Text us and we come back to re-do the exterior glass, free.</p><!-- /wp:paragraph --></details><!-- /wp:details -->

</div>
<!-- /wp:group -->
