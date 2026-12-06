<?php
/**
 * Title: Page — Services
 * Slug: sheerline/services-page
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:sheerline/page-hero {"align": "full", "eyebrow": "Services", "heading": "Everything outside. Done properly.", "text": "Seven services, priced by size, all bookable online with an instant estimate. Bundle three or more and save ten percent.", "demo": "home-modern-white.webp"} /-->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--services","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--services" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/services {"align":"wide","layout":"list","eyebrow":"Pick what you need","heading":"Priced by size. Not by the hour."} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--plans","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"ink","textColor":"glass","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--plans has-glass-color has-ink-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/plans {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"sl-sec sl-faq","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"white","textColor":"ink","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-faq has-ink-color has-white-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:heading {"className":"is-style-reveal"} --><h2 class="wp-block-heading is-style-reveal">Good to <em>know</em></h2><!-- /wp:heading -->
<!-- wp:details --><details class="wp-block-details"><summary>How do you price a job?</summary><!-- wp:paragraph --><p>By size, not by the hour: windows by the pane, flatwork by the square foot, gutters by the linear foot, with a small uplift for two- and three-storey homes. The instant estimate uses exactly those numbers, and the crew lead confirms the final price at your door before starting.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>Do I need to be home?</summary><!-- wp:paragraph --><p>Only for interior window cleaning. For everything outside, leave a gate unlocked and we will text before and after photos.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>What if it rains after a window clean?</summary><!-- wp:paragraph --><p>Rain within 48 hours that leaves spots on fresh glass? Text us and we come back to re-do the exterior glass, free.</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>Are you insured?</summary><!-- wp:paragraph --><p>Yes — general liability and workers’ compensation, with certificates on request. (Sheerline is a fictional company; this is demo copy.)</p><!-- /wp:paragraph --></details><!-- /wp:details -->
<!-- wp:details --><details class="wp-block-details"><summary>Will pressure washing damage my siding or roof?</summary><!-- wp:paragraph --><p>We never pressure-wash roofs or painted siding. Those get a low-pressure soft wash or hand removal, which cleans deeper and is safe for the surface.</p><!-- /wp:paragraph --></details><!-- /wp:details -->

</div>
<!-- /wp:group -->
