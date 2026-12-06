<?php
/**
 * Demo content importer (Playground blueprint and Sheerline → Settings).
 * Everything is fictional. Photographs are from Unsplash (Unsplash License) and ship with the theme.
 */

defined( 'ABSPATH' ) || exit;

/** Import a theme image into the media library once; returns the attachment ID. */
function sheerline_seed_image( string $file, string $alt ): int {
	$map = (array) get_option( 'sheerline_demo_media', array() );
	if ( isset( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$path = get_theme_file_path( 'assets/img/' . $file );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( 'sheerline-' . $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => wp_check_filetype( $upload['file'] )['type'] ?: 'image/jpeg',
			'post_title'     => $alt,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$map[ $file ] = $id;
	update_option( 'sheerline_demo_media', $map, false );
	return (int) $id;
}

function sheerline_seed_post( array $args ): int {
	$existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$id                  = wp_insert_post( $args );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_sheerline_demo', 1 );
	}
	return is_wp_error( $id ) ? 0 : (int) $id;
}

function sheerline_seed_term( string $name, string $tax ): int {
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax );
	}
	return is_wp_error( $t ) ? 0 : (int) ( is_array( $t ) ? $t['term_id'] : $t );
}

/** Only the sizes the theme uses, so the import is quick (WordPress Playground included). */
function sheerline_seed_sizes( array $sizes ): array {
	return array_intersect_key( $sizes, array_flip( array( 'medium', 'large' ) ) );
}

function sheerline_seed_demo(): void {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 900 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	update_option( 'timezone_string', 'America/Los_Angeles' );
	add_filter( 'intermediate_image_sizes_advanced', 'sheerline_seed_sizes' );

	$alts = array(
		'window-squeegee.webp'   => 'A window cleaner squeegeeing a storefront window',
		'wash-driveway.webp'     => 'A man pressure washing a driveway on a sunny day',
		'home-craftsman.webp'    => 'A grey two-storey house with dormer windows and a green lawn',
		'gutter-dirty.webp'      => 'Gutters full of debris along a roof edge against a blue sky',
		'roof-moss.webp'         => 'Weathered wooden roof shingles with moss',
		'deck-forest.webp'       => 'A cedar wrap-around deck beside tall evergreen trees',
		'window-lift.webp'       => 'Window cleaners on a lift washing a tall glass facade',
		'wash-street.webp'       => 'A worker in hi-vis cleaning paving with a pressure washer',
		'window-rope.webp'       => 'A rope-access window cleaner on a glass building',
		'home-porch.webp'        => 'A white house with a covered porch and black front door',
		'home-lake-deck.webp'    => 'A modern house with a wooden deck and glass railing above a lake',
		'home-pool.webp'         => 'A white house with a backyard swimming pool',
		'home-modern-white.webp' => 'A modern white house with glass garage doors',
		'home-stone-dusk.webp'   => 'A modern stone house glowing at dusk',
		'view-dark-room.webp'    => 'A dark living room with a large window onto trees',
		'home-courtyard.webp'    => 'A modern courtyard house with a pool and lawn',
	);
	$img = array();
	foreach ( $alts as $file => $alt ) {
		$img[ $file ] = sheerline_seed_image( $file, $alt );
	}

	// title, slug, tagline, icon, from, rate, unit, qty, min, max, step, story, duration, image, includes, excerpt, content
	$services = array(
		array( 'Window Cleaning', 'window-cleaning', 'Hand-squeegeed glass, inside and out — streak-free or we come back.', 'glass', 189, 9, 'windows', 22, 4, 120, 1, 1, '2–4 hours', 'window-squeegee.webp',
			"Every pane hand-squeegeed, inside and out\nScreens brushed and rinsed\nTracks, sills and frames detailed\nPure-water rinse on the frames, so no spotting\nDrop cloths and shoe covers indoors\n48-hour rain guarantee",
			'Hand-squeegeed glass inside and out, screens washed, tracks and sills detailed.' ),
		array( 'Pressure Washing', 'pressure-washing', 'Driveways, walks and patios lifted back to the colour they were poured.', 'jet', 219, 0.28, 'sq ft', 800, 200, 4000, 50, 0, '2–3 hours', 'wash-driveway.webp',
			"Pre-treatment for oil, rust and organic stains\nRotary surface cleaner — no striping\n3,000 PSI with a hot-water rinse\nEdges, steps and joints detailed by wand\nRunoff steered to the drain, not the lawn",
			'Rotary surface cleaning for driveways, walks and patios, with a hot-water rinse.' ),
		array( 'House Soft Wash', 'house-soft-wash', 'Low-pressure siding wash that kills algae at the root — safe for paint.', 'house', 349, 0.22, 'sq ft siding', 2200, 800, 6000, 100, 1, '3–5 hours', 'home-craftsman.webp',
			"Biodegradable soft-wash solution, mixed for your siding\nLow pressure — safe on paint, vinyl and cedar\nSoffits, fascia and trim included\nPlants pre-wet and rinsed after\nWindows rinsed down after the wash",
			'Low-pressure soft washing for vinyl, cedar and painted siding.' ),
		array( 'Gutter Cleaning', 'gutter-cleaning', 'Cleared by hand, flushed, and checked for leaks — debris bagged and gone.', 'gutter', 179, 1.6, 'linear ft', 160, 60, 600, 10, 1, '1–2 hours', 'gutter-dirty.webp',
			"Gutters cleared by hand and bagged\nDownspouts flushed and tested\nBefore and after photos sent to you\nLoose hangers re-secured\nRoof edge blown clean",
			'Gutters cleared by hand, downspouts flushed, before and after photos.' ),
		array( 'Roof Moss Treatment', 'roof-moss-treatment', 'Moss removed without pressure, then treated so it doesn’t come back.', 'roof', 399, 0.18, 'sq ft roof', 1800, 800, 5000, 100, 1, '3–4 hours', 'roof-moss.webp',
			"Hand and brush moss removal — never a pressure washer\nZinc-based treatment against regrowth\nGutters cleared of what comes down\nRoof condition notes and photos\nOne-year regrowth check",
			'Gentle moss removal and a zinc-based treatment for asphalt and cedar roofs.' ),
		array( 'Deck & Fence Restoration', 'deck-restoration', 'Grey, slippery boards brought back to bare cedar — and sealed if you like.', 'deck', 329, 1.1, 'sq ft', 400, 120, 1600, 20, 0, '4–6 hours', 'deck-forest.webp',
			"Low-pressure wash with the grain\nWood brightener to restore colour\nRailings, stairs and skirting included\nOptional penetrating sealer (quoted on site)\nFurniture moved and returned",
			'Deck and fence washing, brightening and optional sealing.' ),
		array( 'Storefront & Commercial', 'storefront', 'Recurring glass and entry cleaning for shops, offices and clinics.', 'store', 159, 6, 'panes', 30, 10, 300, 5, 0, 'Before opening', 'window-lift.webp',
			"Early-morning visits, before you open\nGlass, doors and frames\nEntry and sidewalk rinse\nWeekly, fortnightly or monthly schedules\nCertificate of insurance on request",
			'Recurring storefront glass and entry cleaning before opening hours.' ),
	);
	foreach ( $services as $order => $d ) {
		list( $title, $slug, $tag, $icon, $from, $rate, $unit, $qty, $min, $max, $step, $story, $dur, $image, $inc, $excerpt ) = $d;
		$id = sheerline_seed_post(
			array(
				'post_type'    => 'sl_service',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_excerpt' => $excerpt,
				'menu_order'   => $order,
				'post_content' => '<!-- wp:heading --><h2 class="wp-block-heading">How we do it</h2><!-- /wp:heading -->'
					. '<!-- wp:paragraph --><p>' . esc_html( $excerpt ) . ' Every visit starts with a walk-round with you, so the crew lead can confirm the price and agree anything fragile before a drop of water is used.</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>This is sample content for the Sheerline theme demo. Each service is a post in <strong>Sheerline → Services</strong>, with its own pricing fields that drive the instant estimate.</p><!-- /wp:paragraph -->'
					. '<!-- wp:details --><details class="wp-block-details"><summary>Do I need to be home?</summary><!-- wp:paragraph --><p>Only for interior work. For everything outside, leave a gate unlocked and we will text you photos when we finish.</p><!-- /wp:paragraph --></details><!-- /wp:details -->'
					. '<!-- wp:details --><details class="wp-block-details"><summary>What if it rains?</summary><!-- wp:paragraph --><p>Most exterior work is fine in light rain. If heavy weather is forecast we will offer the next open window, free of charge.</p><!-- /wp:paragraph --></details><!-- /wp:details -->',
			)
		);
		if ( ! $id ) {
			continue;
		}
		if ( ! empty( $img[ $image ] ) ) {
			set_post_thumbnail( $id, $img[ $image ] );
		}
		$meta = array( 'tagline' => $tag, 'icon' => $icon, 'price_from' => $from, 'rate' => $rate, 'unit' => $unit, 'default_qty' => $qty, 'min_qty' => $min, 'max_qty' => $max, 'step' => $step, 'story' => $story, 'duration' => $dur, 'includes' => $inc );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_sl_' . $k, $v );
		}
	}

	// Service areas (fictional towns on the West Sound).
	$areas = array(
		array( 'Cedar Reach', '98385, 98386', 47.6385, -122.5420, 3.2, 'Next-day crews', 0, 'Home base — crews leave the yard at 7:30.' ),
		array( 'Marrow Bay', '98387, 98388', 47.6820, -122.4980, 2.8, 'Next-day crews', 0, 'Waterfront homes and the marina.' ),
		array( 'Fernhollow', '98391', 47.5960, -122.6010, 3.0, 'Within 2 days', 0, 'Wooded lots — expect moss.' ),
		array( 'North Alder', '98392, 98393', 47.7230, -122.5850, 3.4, 'Within 2 days', 0, 'North of the highway.' ),
		array( 'Kettle Point', '98394', 47.6110, -122.4730, 2.4, 'Within 2 days', 0, 'The point and the old ferry road.' ),
		array( 'Lantern Hill', '98395, 98396', 47.5600, -122.5350, 3.0, 'Within 3 days', 0, 'Hillside homes, lots of glass.' ),
		array( 'Glass Harbor', '98397', 47.7600, -122.4900, 3.2, 'Within 3 days', 1, 'Extended area — trip fee applies.' ),
		array( 'Westmoor Island', '98398, 98399', 47.5200, -122.6500, 3.6, 'Weekly island run', 1, 'Thursday island run by ferry.' ),
	);
	foreach ( $areas as $order => list( $name, $zips, $lat, $lng, $radius, $eta, $ext, $note ) ) {
		$id = sheerline_seed_post( array( 'post_type' => 'sl_area', 'post_title' => $name, 'post_name' => sanitize_title( $name ), 'post_excerpt' => $note, 'menu_order' => $order ) );
		foreach ( array( 'zips' => $zips, 'lat' => $lat, 'lng' => $lng, 'radius' => $radius, 'eta' => $eta, 'extended' => $ext ) as $k => $v ) {
			update_post_meta( $id, '_sl_' . $k, $v );
		}
	}

	// Sample testimonials (clearly labelled as samples on the site).
	$quotes = array(
		array( 'Our windows face the water and I had forgotten what the view looked like. They even did the skylights.', 'Dana R.', 'Marrow Bay', 'Window cleaning' ),
		array( 'The driveway was green. Now it’s the colour it was in 2014. Crew was on time to the minute and left the street spotless.', 'Marcus T.', 'Cedar Reach', 'Pressure washing' ),
		array( 'Booked online in two minutes, got a price that matched the final bill exactly. That never happens.', 'Priya K.', 'Lantern Hill', 'Soft wash' ),
		array( 'Gutters cleared, before and after photos in my inbox before I got home from work.', 'Hal W.', 'North Alder', 'Gutter cleaning' ),
		array( 'They brushed the moss off by hand instead of blasting the roof. Exactly what our roofer told us to look for.', 'Elena S.', 'Fernhollow', 'Roof moss' ),
		array( 'Deck went from slippery grey to bare cedar. We ate outside the same evening.', 'Jordan M.', 'Kettle Point', 'Deck restoration' ),
		array( 'Weekly storefront clean before we open. The glass genuinely sells for us.', 'Noor A.', 'Cedar Reach', 'Storefront' ),
		array( 'It rained the next day and they came back without me even asking. Good people.', 'Theo B.', 'Glass Harbor', 'Window cleaning' ),
	);
	foreach ( $quotes as $order => list( $q, $name, $town, $svc ) ) {
		$id = sheerline_seed_post( array( 'post_type' => 'sl_testimonial', 'post_title' => $name . ' — ' . $svc, 'post_name' => sanitize_title( $name . '-' . $svc ), 'post_content' => $q, 'menu_order' => $order ) );
		foreach ( array( 'name' => $name, 'town' => $town, 'service' => $svc, 'rating' => 5 ) as $k => $v ) {
			update_post_meta( $id, '_sl_' . $k, $v );
		}
	}

	// Pages.
	$home    = sheerline_seed_post( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '' ) );
	$journal = sheerline_seed_post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_name' => 'journal', 'post_content' => '' ) );
	$pages   = array(
		'services'     => array( 'Services', 'sheerline/services-page' ),
		'results'      => array( 'Results', 'sheerline/results-page' ),
		'service-area' => array( 'Service Area', 'sheerline/area-page' ),
		'about'        => array( 'About', 'sheerline/about-page' ),
		'quote'        => array( 'Get a Quote', 'sheerline/quote-page' ),
	);
	foreach ( $pages as $slug => list( $title, $pattern ) ) {
		$pid = sheerline_seed_post( array( 'post_type' => 'page', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '<!-- wp:pattern {"slug":"' . $pattern . '"} /-->' ) );
		if ( $pid ) {
			update_post_meta( $pid, '_wp_page_template', 'page-wide' );
		}
	}

	// Journal.
	$posts = array(
		array( 'Why we never pressure-wash a roof', 'roof-moss.webp', 'Know-how', 'Blasting moss off shingles strips the granules that protect them. Here is what we do instead, and why roofers send customers to us.' ),
		array( 'The 48-hour rain guarantee, explained', 'window-squeegee.webp', 'Our promise', 'Clean glass and a wet forecast: what the guarantee covers, why we can offer it, and how to claim it in one text.' ),
		array( 'Spring checklist for Pacific Northwest homes', 'home-craftsman.webp', 'Seasonal', 'Moss, mildew and a winter of needles in the gutters — the five jobs worth doing before summer, in the right order.' ),
	);
	foreach ( $posts as $p ) {
		$pid = sheerline_seed_post(
			array(
				'post_type'    => 'post',
				'post_title'   => $p[0],
				'post_name'    => sanitize_title( $p[0] ),
				'post_excerpt' => $p[3],
				'post_content' => '<!-- wp:paragraph {"className":"sl-lede"} --><p class="sl-lede">' . esc_html( $p[3] ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>This is sample editorial content for the Sheerline theme demo. Journal posts use the standard WordPress editor, so the team can publish seasonal tips and company news without touching code.</p><!-- /wp:paragraph -->'
					. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">What we look for first</h3><!-- /wp:heading -->'
					. '<!-- wp:paragraph --><p>Every surface ages differently in a wet climate. North-facing siding greens first, cedar greys in a single winter, and gutters under firs fill twice as fast as anywhere else on the property.</p><!-- /wp:paragraph -->'
					. '<!-- wp:quote --><blockquote class="wp-block-quote"><p>Clean is not a look. It is maintenance you can see.</p><cite>Sample pull quote</cite></blockquote><!-- /wp:quote -->'
					. '<!-- wp:paragraph --><p>Every block here inherits the theme’s typography and colour system automatically, in the editor and on the site.</p><!-- /wp:paragraph -->',
			)
		);
		if ( $pid ) {
			if ( ! empty( $img[ $p[1] ] ) ) {
				set_post_thumbnail( $pid, $img[ $p[1] ] );
			}
			wp_set_post_categories( $pid, array( sheerline_seed_term( $p[2], 'category' ) ) );
		}
	}

	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}

	update_option( 'blogname', 'Sheerline' );
	update_option( 'blogdescription', 'Exterior cleaning · Cedar Reach & the West Sound' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $journal );
	update_option( 'posts_per_page', 9 );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	if ( ! get_option( 'sheerline_settings' ) ) {
		update_option( 'sheerline_settings', sheerline_defaults() );
	}

	sheerline_seed_requests();
	update_option( 'sheerline_demo_seeded', time() );

	foreach ( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $uid ) {
		update_user_meta( $uid, 'show_welcome_panel', 0 );
		$prefs                   = (array) get_user_meta( $uid, 'wp_persisted_preferences', true );
		$prefs['core/edit-post'] = array_merge( (array) ( $prefs['core/edit-post'] ?? array() ), array( 'welcomeGuide' => false ) );
		$prefs['core/edit-site'] = array_merge( (array) ( $prefs['core/edit-site'] ?? array() ), array( 'welcomeGuide' => false, 'welcomeGuideStyles' => false, 'welcomeGuidePage' => false, 'welcomeGuideTemplate' => false ) );
		$prefs['_modified']      = gmdate( 'c' );
		update_user_meta( $uid, 'wp_persisted_preferences', $prefs );
	}
	remove_filter( 'intermediate_image_sizes_advanced', 'sheerline_seed_sizes' );
	flush_rewrite_rules();
}

/** Three weeks of believable requests around "today", so the inbox and jobs board have life. */
function sheerline_seed_requests(): void {
	if ( get_posts( array( 'post_type' => 'sl_request', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any' ) ) ) {
		return;
	}
	mt_srand( 7 );
	$first = array( 'Avery', 'Jordan', 'Priya', 'Mateo', 'Hannah', 'Theo', 'Naomi', 'Elliot', 'Grace', 'Samuel', 'Iris', 'Owen', 'Lena', 'Marcus', 'Clara', 'Felix', 'Ruth', 'Daniel', 'Maya', 'Julian', 'Rafael', 'Nora', 'Caleb', 'Wes' );
	$last  = array( 'Whitaker', 'Okafor', 'Lindqvist', 'Moreau', 'Calloway', 'Brennan', 'Sato', 'Hale', 'Ferreira', 'Pike', 'Ashby', 'Nakamura', 'Holt', 'Varga', 'Quinn', 'Castillo', 'Rowe', 'Eriksen' );
	$streets = array( 'Alder Lane', 'Harbor View Dr', 'Fern Court', 'Kettle Rd', 'Madrona Way', 'Spruce St', 'Lantern Hill Rd', 'Tidewater Pl', 'Cove Rd', 'Orchard Ave' );
	$notes = array( '', '', '', 'Dog in the back yard — friendly.', 'Gate code 4417', 'Skylights too please', 'Hard-water stains on the sliding door', 'Please text when on the way', 'Moss mostly on the north side', '' );
	$svcs  = sheerline_services();
	$areas = sheerline_areas();
	$wins  = sheerline_windows();
	if ( ! $svcs || ! $areas || ! $wins ) {
		return;
	}
	$today = sheerline_now()->setTime( 0, 0 );
	for ( $off = -6; $off <= 16; $off++ ) {
		$day  = $today->modify( "$off day" );
		$date = $day->format( 'Y-m-d' );
		if ( ! in_array( (int) $day->format( 'w' ), array_map( 'intval', (array) sheerline_opt( 'open_days' ) ), true ) ) {
			continue;
		}
		$n = $off > 10 ? mt_rand( 1, 3 ) : mt_rand( 4, 9 );
		// Make one day in the coming week completely full, to show the calendar's "fully booked" state.
		if ( 4 === $off || 5 === $off ) {
			$n = count( $wins ) * (int) sheerline_opt( 'crews' );
		}
		$counts = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$w = $wins[ ( 4 === $off || 5 === $off ) ? $i % count( $wins ) : mt_rand( 0, count( $wins ) - 1 ) ];
			if ( ( $counts[ $w['id'] ] ?? 0 ) >= (int) sheerline_opt( 'crews' ) ) {
				continue;
			}
			$counts[ $w['id'] ] = ( $counts[ $w['id'] ] ?? 0 ) + 1;
			$pick  = array();
			$k     = mt_rand( 1, 3 );
			$keys  = array_rand( $svcs, $k );
			foreach ( (array) $keys as $ki ) {
				$s      = $svcs[ $ki ];
				$pick[] = array( 'id' => $s['id'], 'qty' => (int) round( $s['qty'] * ( 0.6 + mt_rand( 0, 90 ) / 100 ) / max( 1, $s['step'] ) ) * max( 1, $s['step'] ) );
			}
			$area    = $areas[ mt_rand( 0, count( $areas ) - 1 ) ];
			$stories = array( 1, 2, 2, 1, 3 )[ mt_rand( 0, 4 ) ];
			$est     = sheerline_estimate( $pick, $stories, $area['extended'] );
			$fn      = $first[ mt_rand( 0, count( $first ) - 1 ) ];
			$ln      = $last[ mt_rand( 0, count( $last ) - 1 ) ];
			if ( $off < 0 ) {
				$status = mt_rand( 0, 10 ) ? 'completed' : 'cancelled';
			} elseif ( $off <= 3 ) {
				$status = mt_rand( 0, 4 ) ? 'scheduled' : 'quoted';
			} else {
				$status = array( 'new', 'quoted', 'scheduled', 'scheduled' )[ mt_rand( 0, 3 ) ];
			}
			$recv = $today->modify( ( min( $off, 0 ) - mt_rand( 1, 9 ) ) . ' day' )->setTime( mt_rand( 7, 21 ), mt_rand( 0, 59 ) );
			if ( 'new' === $status ) {
				$recv = sheerline_now()->modify( '-' . mt_rand( 15, 60 * 30 ) . ' minutes' );
			}
			$id = wp_insert_post(
				array(
					'post_type'   => 'sl_request',
					'post_status' => 'publish',
					'post_title'  => "$fn $ln · " . implode( ', ', wp_list_pluck( $est['items'], 'title' ) ),
					'post_date'   => $recv->format( 'Y-m-d H:i:s' ),
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			$meta = array(
				'stories'  => $stories,
				'property' => mt_rand( 0, 9 ) ? 'house' : 'business',
				'address'  => mt_rand( 100, 9800 ) . ' ' . $streets[ mt_rand( 0, count( $streets ) - 1 ) ],
				'zip'      => $area['zips'][0],
				'area'     => $area['name'],
				'date'     => $date,
				'window'   => $w['id'],
				'name'     => "$fn $ln",
				'email'    => strtolower( "$fn.$ln" ) . '@example.com',
				'phone'    => sprintf( '+1 (360) 555-%04d', mt_rand( 100, 9999 ) ),
				'notes'    => $notes[ mt_rand( 0, count( $notes ) - 1 ) ],
				'contact'  => array( 'text', 'call', 'email' )[ mt_rand( 0, 2 ) ],
				'items'    => wp_json_encode( $est['items'] ),
				'low'      => $est['low'],
				'high'     => $est['high'],
				'total'    => $est['total'],
				'status'   => $status,
				'code'     => sheerline_request_code(),
				'source'   => mt_rand( 0, 4 ) ? 'web' : 'phone',
				'seen'     => 'new' === $status ? 0 : 1,
			);
			foreach ( $meta as $mk => $mv ) {
				update_post_meta( $id, '_sl_' . $mk, $mv );
			}
		}
	}
	mt_srand();
}
