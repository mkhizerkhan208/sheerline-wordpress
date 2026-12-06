<?php
/**
 * Title: Home — intro statement
 * Slug: sheerline/home-intro
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"sl-sec sl-intro","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-intro" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:paragraph {"align":"wide","className":"is-style-eyebrow"} -->
	<p class="alignwide is-style-eyebrow">Window · Pressure · Soft wash · Gutters · Roof moss</p>
	<!-- /wp:paragraph -->
	<!-- wp:paragraph {"align":"wide","className":"is-style-statement"} -->
	<p class="alignwide is-style-statement">Eight months of rain leaves its mark on every home here: green on the north wall, grey on the deck, a film on the glass you stop noticing until it is gone. We take it all off — gently, properly — and leave the house looking the way it did the day you fell for it.</p>
	<!-- /wp:paragraph -->
	<!-- wp:columns {"align":"wide","className":"sl-intro__cols"} -->
	<div class="wp-block-columns alignwide sl-intro__cols">
		<!-- wp:column {"width":"40%"} -->
		<div class="wp-block-column" style="flex-basis:40%">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-parallax sl-intro__img"} -->
			<figure class="wp-block-image size-large is-style-parallax sl-intro__img"><img src="<?php echo $img( 'window-squeegee.webp' ); ?>" alt="A window cleaner squeegeeing a storefront window"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"60%","verticalAlignment":"bottom"} -->
		<div class="wp-block-column is-vertically-aligned-bottom" style="flex-basis:60%">
			<!-- wp:sheerline/stats /-->
			<!-- wp:paragraph {"className":"sl-intro__link"} -->
			<p class="sl-intro__link"><a href="/about/">Who we are →</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
