<?php
/**
 * Title: Home — services
 * Slug: sheerline/home-services
 * Categories: sheerline
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"sl-sec sl-sec--services","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1440px"}} -->
<div class="wp-block-group alignfull sl-sec sl-sec--services" style="padding-top:0;padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:sheerline/services {"align":"wide"} /-->
</div>
<!-- /wp:group -->
