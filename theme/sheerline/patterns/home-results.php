<?php
/**
 * Title: Home — before / after
 * Slug: sheerline/home-results
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--results","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--results" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/before-after {"align":"wide","count":4} /-->
</div>
<!-- /wp:group -->
