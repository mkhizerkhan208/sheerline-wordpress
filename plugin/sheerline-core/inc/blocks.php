<?php
/**
 * Dynamic (server-rendered) blocks. All are editable in the Site Editor;
 * the editor preview uses ServerSideRender, so what you see is exactly what ships.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'sheerline_register_blocks' );

function sheerline_register_blocks(): void {
	$v = SHEERLINE_CORE_VERSION;
	wp_register_style( 'sheerline-leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'sheerline-leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
	wp_register_style( 'sheerline-blocks', SHEERLINE_CORE_URL . 'assets/blocks.css', array(), $v );
	wp_register_script( 'sheerline-blocks-view', SHEERLINE_CORE_URL . 'assets/blocks-view.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$s = sheerline_settings();
	wp_localize_script(
		'sheerline-blocks-view',
		'SheerlineData',
		array(
			'api'       => esc_url_raw( rest_url( 'sheerline/v1/' ) ),
			'tiles'     => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'attrib'    => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
			'today'     => sheerline_now()->format( 'Y-m-d' ),
			'site'      => get_bloginfo( 'name' ),
			'phone'     => $s['phone'],
			'base'      => array( (float) $s['lat'], (float) $s['lng'] ),
			'windowDays'=> (int) $s['window_days'],
			'rules'     => array(
				'story2'    => (float) $s['story_2'],
				'story3'    => (float) $s['story_3'],
				'bundleMin' => (int) $s['bundle_min'],
				'bundlePct' => (float) $s['bundle_pct'],
				'minJob'    => (float) $s['min_job'],
				'rangePct'  => (float) $s['range_pct'],
				'tripFee'   => (float) $s['trip_fee'],
			),
			'img'       => get_theme_file_uri( 'assets/img/' ),
		)
	);
	wp_register_script(
		'sheerline-blocks-editor',
		SHEERLINE_CORE_URL . 'assets/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		$v,
		true
	);

	// ES modules (WP 6.5+ Script Modules API): Three.js from a CDN, mapped through WordPress's import map.
	if ( function_exists( 'wp_register_script_module' ) ) {
		$three = 'https://cdn.jsdelivr.net/npm/three@0.169.0/';
		wp_register_script_module( 'three', $three . 'build/three.module.js', array(), '0.169.0' );
		wp_register_script_module( 'three/addons/environments/RoomEnvironment.js', $three . 'examples/jsm/environments/RoomEnvironment.js', array( 'three' ), '0.169.0' );
		wp_register_script_module( 'sheerline-glass', SHEERLINE_CORE_URL . 'assets/glass.js', array( 'three', 'three/addons/environments/RoomEnvironment.js' ), $v );
		wp_register_script_module( 'sheerline-washer', SHEERLINE_CORE_URL . 'assets/washer.js', array( 'three', 'three/addons/environments/RoomEnvironment.js' ), $v );
	}

	$common = array(
		'category'              => 'sheerline',
		'editor_script_handles' => array( 'sheerline-blocks-editor' ),
		'style_handles'         => array( 'sheerline-blocks' ),
		'view_script_handles'   => array( 'sheerline-blocks-view' ),
		'uses_context'          => array( 'postId', 'postType' ),
		'supports'            => array( 'align' => array( 'wide', 'full' ), 'anchor' => true, 'html' => false ),
	);
	$str = static fn( $d ) => array( 'type' => 'string', 'default' => $d );

	$blocks = array(
		'hero-glass'     => array(
			'title'      => 'Hero — dirty glass, squeegee wipe (WebGL)',
			'attributes' => array(
				'eyebrow'   => $str( 'Window · Pressure · Gutter · Roof — Cedar Reach & the West Sound' ),
				'heading'   => $str( 'See your home. Clearly.' ),
				'text'      => $str( 'Hand-squeegeed glass, low-pressure soft washing and gutters cleared by uniformed, insured crews — with a price before we arrive and a 48-hour rain guarantee.' ),
				'image'     => $str( '' ),
				'ctaText'   => $str( 'Get an instant estimate' ),
				'ctaUrl'    => $str( '/quote/' ),
				'cta2Text'  => $str( 'See the work' ),
				'cta2Url'   => $str( '/results/' ),
				'align'     => $str( 'full' ),
			),
		),
		'page-hero'      => array(
			'title'      => 'Page hero (rain on glass)',
			'attributes' => array(
				'eyebrow' => $str( '' ),
				'heading' => $str( 'Page title' ),
				'text'    => $str( '' ),
				'image'   => $str( '' ),
				'demo'    => $str( 'home-lake-deck.jpg' ),
				'rain'    => array( 'type' => 'boolean', 'default' => true ),
				'align'   => $str( 'full' ),
			),
		),
		'services'       => array(
			'title'      => 'Services',
			'attributes' => array(
				'eyebrow' => $str( 'What we clean' ),
				'heading' => $str( 'Every surface the weather gets to.' ),
				'layout'  => $str( 'grid' ),
				'count'   => array( 'type' => 'number', 'default' => 12 ),
				'align'   => $str( 'wide' ),
			),
		),
		'service-detail' => array(
			'title'      => 'Service detail (current service)',
			'attributes' => array( 'align' => $str( 'wide' ) ),
		),
		'pressure-wash'  => array(
			'title'      => 'Pressure-wash reveal (WebGL, scroll-driven)',
			'attributes' => array(
				'eyebrow' => $str( 'Surface cleaning · scroll to wash' ),
				'heading' => $str( 'Four years of moss, gone in one pass.' ),
				'text'    => $str( 'A rotary surface cleaner and a 25° fan tip at 3,000 PSI lift algae, tyre marks and black lichen out of the grain — then a hot-water rinse sends it all to the drain, not the lawn.' ),
				'align'   => $str( 'full' ),
			),
		),
		'before-after'   => array(
			'title'      => 'Before / after sliders',
			'attributes' => array(
				'eyebrow' => $str( 'Results' ),
				'heading' => $str( 'Drag the line.' ),
				'count'   => array( 'type' => 'number', 'default' => 4 ),
				'align'   => $str( 'wide' ),
			),
		),
		'process'        => array(
			'title'      => 'Process steps',
			'attributes' => array(
				'eyebrow' => $str( 'How a visit works' ),
				'heading' => $str( 'Booked in a minute. Spotless by lunch.' ),
				'align'   => $str( 'wide' ),
			),
		),
		'stats'          => array(
			'title'      => 'Animated numbers',
			'attributes' => array(
				'items' => array(
					'type'    => 'array',
					'default' => array(
						array( 'value' => 14000, 'suffix' => '+', 'label' => 'Windows hand-squeegeed a year' ),
						array( 'value' => 48, 'suffix' => 'hr', 'label' => 'Rain guarantee on glass' ),
						array( 'value' => 3, 'suffix' => '', 'label' => 'Uniformed, insured crews' ),
						array( 'value' => 0, 'suffix' => '', 'label' => 'Harsh chemicals on your lawn' ),
					),
				),
				'align' => $str( 'wide' ),
			),
		),
		'testimonials'   => array(
			'title'      => 'Testimonials',
			'attributes' => array(
				'eyebrow' => $str( 'Neighbours' ),
				'heading' => $str( 'The glass talks for us.' ),
				'count'   => array( 'type' => 'number', 'default' => 8 ),
				'align'   => $str( 'full' ),
			),
		),
		'service-area'   => array(
			'title'      => 'Service area (map + ZIP check)',
			'view'       => array( 'sheerline-leaflet', 'sheerline-blocks-view' ),
			'styles'     => array( 'sheerline-leaflet', 'sheerline-blocks' ),
			'attributes' => array(
				'eyebrow' => $str( 'Where we work' ),
				'heading' => $str( 'Across the West Sound, five days out of six.' ),
				'text'    => $str( 'Crews are based in Cedar Reach and cover the peninsula and the islands. Check your ZIP — extended areas add a small trip fee, shown in your estimate.' ),
				'zoom'    => array( 'type' => 'number', 'default' => 11 ),
				'align'   => $str( 'wide' ),
			),
		),
		'quote'          => array(
			'title'      => 'Instant estimate & booking request',
			'attributes' => array(
				'heading' => $str( 'Your price, before we arrive.' ),
				'text'    => $str( 'Pick the services, tell us roughly how big, choose an arrival window. You will see a live estimate as you go — the final price is confirmed on site before any work starts.' ),
				'align'   => $str( 'wide' ),
			),
		),
		'plans'          => array(
			'title'      => 'Maintenance plans',
			'attributes' => array(
				'eyebrow' => $str( 'Stay clean' ),
				'heading' => $str( 'Plans that run themselves.' ),
				'items'   => array(
					'type'    => 'array',
					'default' => array(
						array( 'name' => 'Clear', 'price' => '$39', 'per' => '/ month', 'note' => 'Billed after each visit', 'features' => "Exterior windows, twice a year\nGutter flush every autumn\nPriority rain-check rebooking", 'featured' => false ),
						array( 'name' => 'Sheer', 'price' => '$69', 'per' => '/ month', 'note' => 'Most homes choose this', 'features' => "Inside & out windows, twice a year\nGutters spring and autumn\nDriveway & walks once a year\n10% off anything extra", 'featured' => true ),
						array( 'name' => 'Estate', 'price' => '$129', 'per' => '/ month', 'note' => 'Large & waterfront homes', 'features' => "Windows quarterly, inside & out\nGutters, roof moss and soft wash\nDeck & patio every summer\nNamed crew lead", 'featured' => false ),
					),
				),
				'align'   => $str( 'wide' ),
			),
		),
	);

	foreach ( $blocks as $slug => $def ) {
		$args                    = $common;
		$args['title']           = $def['title'];
		$args['attributes']      = $def['attributes'];
		$args['render_callback'] = static function ( array $attributes, string $content, WP_Block $block ) use ( $slug ) {
			$file = SHEERLINE_CORE_DIR . 'render/' . $slug . '.php';
			if ( ! file_exists( $file ) ) {
				return '';
			}
			ob_start();
			include $file;
			return (string) ob_get_clean();
		};
		if ( isset( $def['view'] ) ) {
			$args['view_script_handles'] = $def['view'];
		}
		if ( isset( $def['styles'] ) ) {
			$args['style_handles'] = $def['styles'];
		}
		register_block_type( 'sheerline/' . $slug, $args );
	}
}

add_filter(
	'block_categories_all',
	static function ( array $cats ): array {
		array_unshift( $cats, array( 'slug' => 'sheerline', 'title' => __( 'Sheerline', 'sheerline-core' ), 'icon' => null ) );
		return $cats;
	}
);

/** Wrapper attributes with our base class. */
function sheerline_wrapper( string $class, array $extra = array() ): string {
	return get_block_wrapper_attributes( array_merge( array( 'class' => $class ), $extra ) );
}

/** Image URL for an attribute, falling back to a theme demo photograph. */
function sheerline_img_attr( array $a, string $key, string $fallback ): string {
	return ! empty( $a[ $key ] ) ? esc_url( $a[ $key ] ) : esc_url( sheerline_theme_img( $fallback ) );
}

/** Media-library photo by its demo filename (so seeded images get srcset); falls back to the theme file. */
function sheerline_demo_img( string $file, string $size, string $alt, array $attr = array() ): string {
	$map = (array) get_option( 'sheerline_demo_media', array() );
	if ( ! empty( $map[ $file ] ) && wp_get_attachment_image_url( (int) $map[ $file ], $size ) ) {
		return wp_get_attachment_image( (int) $map[ $file ], $size, false, array_merge( array( 'alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async' ), $attr ) );
	}
	$attrs = '';
	foreach ( array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attr ) as $k => $val ) {
		$attrs .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( (string) $val ) );
	}
	return sprintf( '<img src="%s" alt="%s"%s>', esc_url( sheerline_theme_img( $file ) ), esc_attr( $alt ), $attrs );
}

/** Headline helper: a full stop splits the line; the second part is set in italic serif. */
function sheerline_split_heading( string $h ): string {
	$parts = preg_split( '/(?<=\.)\s+/', trim( $h ), 2 );
	if ( count( $parts ) < 2 ) {
		return esc_html( $h );
	}
	return esc_html( $parts[0] ) . ' <em>' . esc_html( $parts[1] ) . '</em>';
}
