<?php
/**
 * Sheerline theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'SHEERLINE_THEME_VERSION', '1.0.0' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/css/fonts.css', 'assets/css/main.css' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'post-thumbnails' );
		remove_theme_support( 'core-block-patterns' );
	}
);

// Fonts are self-hosted (assets/fonts), so the first paint does not wait on another server.
function sheerline_fonts_url(): string {
	return get_theme_file_uri( 'assets/css/fonts.css' );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$v = SHEERLINE_THEME_VERSION;
		wp_enqueue_style( 'sheerline-fonts', sheerline_fonts_url(), array(), $v );
		wp_enqueue_style( 'sheerline', get_theme_file_uri( 'assets/css/main.css' ), array(), $v );
		wp_register_script( 'gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', array(), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'gsap-scrolltrigger', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'lenis', 'https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js', array(), '1.1.13', array( 'in_footer' => true ) );
		wp_enqueue_script( 'sheerline', get_theme_file_uri( 'assets/js/main.js' ), array( 'gsap', 'gsap-scrolltrigger', 'lenis' ), $v, array( 'in_footer' => true ) );
	}
);

add_action(
	'wp_head',
	static function () {
		foreach ( array( 'inter-tight-normal-latin', 'instrument-serif-normal-latin' ) as $font ) {
			echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( "assets/fonts/$font.woff2" ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
		echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>' . "\n";
		echo '<meta name="theme-color" content="#0b1418">' . "\n";
		echo '<link rel="icon" href="' . esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) ) . '" type="image/svg+xml">' . "\n";
		// Decide before first paint whether the preloader runs (first visit of the session only).
		echo "<script>(function(){var h=document.documentElement;h.classList.add('js');try{if(sessionStorage.getItem('sheerline-seen')==='1'||matchMedia('(prefers-reduced-motion: reduce)').matches){h.classList.add('sl-seen','is-loaded');}if(sessionStorage.getItem('sheerline-leaving')==='1'){sessionStorage.removeItem('sheerline-leaving');h.classList.add('sl-arriving');}}catch(e){h.classList.add('sl-seen','is-loaded');}})();</script>\n";
	},
	1
);

/* Preloader (a fogged wordmark wiped clear), page-transition blade and cursor live outside the block tree. */
add_action(
	'wp_body_open',
	static function () {
		?>
		<div class="sl-preloader" aria-hidden="true">
			<div class="sl-preloader__inner">
				<span class="sl-preloader__word">Sheerline<span class="sl-preloader__clear">Sheerline</span></span>
				<span class="sl-preloader__blade"></span>
				<span class="sl-preloader__count"><span data-sl-count-load>0</span>%</span>
			</div>
		</div>
		<div class="sl-curtain" aria-hidden="true"><span class="sl-curtain__blade"></span><span class="sl-curtain__word">Sheerline</span></div>
		<div class="sl-cursor" aria-hidden="true"><span class="sl-cursor__label"></span></div>
		<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'sheerline' ); ?></a>
		<?php
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'sheerline', array( 'label' => __( 'Sheerline', 'sheerline' ) ) );
		register_block_style( 'core/heading', array( 'name' => 'reveal', 'label' => __( 'Reveal on scroll', 'sheerline' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'eyebrow', 'label' => __( 'Eyebrow', 'sheerline' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'statement', 'label' => __( 'Statement (word reveal)', 'sheerline' ) ) );
		register_block_style( 'core/image', array( 'name' => 'parallax', 'label' => __( 'Parallax', 'sheerline' ) ) );
		register_block_style( 'core/button', array( 'name' => 'ghost', 'label' => __( 'Ghost', 'sheerline' ) ) );
	}
);

add_filter( 'excerpt_length', static fn() => 24 );
add_filter( 'excerpt_more', static fn() => '…' );

/* Header over a dark hero on these pages. */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( is_front_page() || is_singular( 'sl_service' ) || is_page_template( 'page-wide' ) ) {
			$classes[] = 'sl-over-hero';
		}
		return $classes;
	}
);
