<?php
/**
 * Title: Page — About
 * Slug: sheerline/about-page
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:sheerline/page-hero {"align": "full", "eyebrow": "About", "heading": "Small crews. Careful hands.", "text": "Sheerline started with one ladder, one squeegee and a lot of moss. (A fictional company — this is demo copy.)", "demo": "home-stone-dusk.webp"} /-->
<!-- wp:group {"align":"full","className":"sl-sec sl-about","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-about" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"align":"wide","className":"sl-about__cols"} -->
	<div class="wp-block-columns alignwide sl-about__cols">
		<!-- wp:column {"width":"55%"} -->
		<div class="wp-block-column" style="flex-basis:55%">
			<!-- wp:paragraph {"className":"is-style-eyebrow"} --><p class="is-style-eyebrow">Our story</p><!-- /wp:paragraph -->
			<!-- wp:heading {"className":"is-style-reveal"} --><h2 class="wp-block-heading is-style-reveal">Clean is a craft, <em>not a blast.</em></h2><!-- /wp:heading -->
			<!-- wp:paragraph --><p>Most damage we see on homes here was done by someone in a hurry with too much pressure: etched glass, furred cedar, shingles stripped of their grit. Sheerline was set up to do the opposite — the right tool for every surface, at the lowest pressure that works, by crews who are trained, insured and paid properly.</p><!-- /wp:paragraph -->
			<!-- wp:paragraph --><p>We use purified water on glass so it dries spot-free, biodegradable soft-wash solutions on siding and roofs, and we steer runoff away from lawns, ponds and storm drains. Every crew lead walks the job with you before and after.</p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"45%"} -->
		<div class="wp-block-column" style="flex-basis:45%">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-parallax sl-about__img"} -->
			<figure class="wp-block-image size-large is-style-parallax sl-about__img"><img src="<?php echo $img( 'window-rope.webp' ); ?>" alt="A rope-access window cleaner on a glass building"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
	<!-- wp:sheerline/stats {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--process","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"white","textColor":"ink","layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--process has-ink-color has-white-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/process {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:sheerline/testimonials {"align":"full"} /-->
