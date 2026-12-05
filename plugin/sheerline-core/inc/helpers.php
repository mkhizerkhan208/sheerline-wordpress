<?php
/**
 * Shared helpers: settings, money, estimates, statuses, rate limiting.
 */

defined( 'ABSPATH' ) || exit;

/** Default business settings (Sheerline → Settings overrides these). */
function sheerline_defaults(): array {
	return array(
		'windows'         => "08:00-10:00\n10:00-12:00\n13:00-15:00\n15:00-17:00", // arrival windows, one per line
		'crews'           => 3,          // jobs a window can take (one per crew)
		'open_days'       => array( 1, 2, 3, 4, 5, 6 ), // 0 = Sunday … 6 = Saturday
		'window_days'     => 45,         // how far ahead customers can request
		'lead_days'       => 2,          // minimum notice in days
		'closed_dates'    => '',
		'story_2'         => 1.18,       // price multiplier for 2-storey homes (vertical work)
		'story_3'         => 1.35,
		'bundle_min'      => 3,          // services needed for the bundle discount
		'bundle_pct'      => 10,
		'min_job'         => 179,
		'range_pct'       => 12,         // ± shown around the estimate
		'trip_fee'        => 35,         // extended-area trip fee
		'phone'           => '+1 (360) 555-0172',
		'email'           => 'hello@sheerline.example',
		'address'         => '2210 Harbor Mill Road',
		'city'            => 'Cedar Reach, Washington',
		'lat'             => 47.6385,
		'lng'             => -122.5420,
		'hours'           => 'Mon – Sat · 7:30 am – 6 pm',
		'notify_email'    => '',
		'guarantee'       => '48-hour rain guarantee on every window clean.',
	);
}

function sheerline_settings(): array {
	$saved = get_option( 'sheerline_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), sheerline_defaults() );
}

function sheerline_opt( string $key ) {
	$s = sheerline_settings();
	return $s[ $key ] ?? null;
}

/** "$1,240" (no cents for whole numbers). */
function sheerline_money( $n ): string {
	$n = (float) $n;
	return '$' . ( floor( $n ) == $n ? number_format( $n ) : number_format( $n, 2 ) );
}

/** Business "now" in its own timezone. */
function sheerline_now(): DateTimeImmutable {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/** Arrival windows: [ ['id'=>'08:00-10:00','label'=>'8 – 10 am'], … ]. */
function sheerline_windows(): array {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) sheerline_opt( 'windows' ) ) as $line ) {
		$line = trim( $line );
		if ( ! preg_match( '/^(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})$/', $line, $m ) ) {
			continue;
		}
		$out[] = array(
			'id'    => $m[1] . '-' . $m[2],
			'label' => sheerline_window_label( $m[1], $m[2] ),
		);
	}
	return $out;
}

function sheerline_time_short( string $hm ): array {
	$t = DateTime::createFromFormat( 'H:i', strlen( $hm ) === 4 ? '0' . $hm : $hm );
	if ( ! $t ) {
		return array( $hm, '' );
	}
	$h = (int) $t->format( 'g' );
	$m = $t->format( 'i' );
	return array( '00' === $m ? (string) $h : $h . ':' . $m, $t->format( 'a' ) );
}

/** "8 – 10 am", "11 am – 1 pm". */
function sheerline_window_label( string $a, string $b ): string {
	list( $ta, $pa ) = sheerline_time_short( $a );
	list( $tb, $pb ) = sheerline_time_short( $b );
	return $pa === $pb ? "$ta – $tb $pb" : "$ta $pa – $tb $pb";
}

function sheerline_window_by_id( string $id ): ?array {
	foreach ( sheerline_windows() as $w ) {
		if ( $w['id'] === $id ) {
			return $w;
		}
	}
	return null;
}

/** Request pipeline statuses. */
function sheerline_statuses(): array {
	return array(
		'new'       => __( 'New', 'sheerline-core' ),
		'quoted'    => __( 'Quoted', 'sheerline-core' ),
		'scheduled' => __( 'Scheduled', 'sheerline-core' ),
		'completed' => __( 'Completed', 'sheerline-core' ),
		'lost'      => __( 'Lost', 'sheerline-core' ),
		'cancelled' => __( 'Cancelled', 'sheerline-core' ),
	);
}

/** Statuses that hold a crew slot. */
function sheerline_active_statuses(): array {
	return array( 'new', 'quoted', 'scheduled' );
}

/** Icons for services (inline SVG, stroke = currentColor). */
function sheerline_icon( string $key ): string {
	$p = array(
		'glass'  => '<rect x="5" y="4" width="22" height="24" rx="1.5"/><path d="M16 4v24M5 16h22"/><path d="M9 9l4-3M19 21l5-4" opacity=".6"/>',
		'jet'    => '<path d="M4 9h11l3 2h3"/><path d="M8 9v5"/><path d="M21 11l7-5M21 11l7 0M21 11l7 5" opacity=".7"/><path d="M6 26h20" /><path d="M10 22l1 4M16 21v5M22 22l-1 4" opacity=".5"/>',
		'house'  => '<path d="M4 15 16 5l12 10"/><path d="M7 13v14h18V13"/><path d="M13 27v-7h6v7"/>',
		'gutter' => '<path d="M3 9h26"/><path d="M5 9v4a3 3 0 0 0 3 3h16a3 3 0 0 0 3-3V9"/><path d="M24 16v11"/><path d="M11 21c0 2-1 3-1 4M16 20c0 2-1 3-1 5" opacity=".6"/>',
		'roof'   => '<path d="M3 18 16 6l13 12"/><path d="M8 14h16M6 18h20M11 10h10" opacity=".55"/><path d="M7 18v9h18v-9"/>',
		'deck'   => '<path d="M3 12h26M3 18h26M3 24h26"/><path d="M9 12v12M17 12v12M25 12v12" opacity=".5"/><path d="M5 12V7h22v5"/>',
		'store'  => '<path d="M4 11h24l-2-6H6z"/><path d="M5 11v16h22V11"/><path d="M9 27v-9h6v9"/><path d="M18 15h6v6h-6z"/>',
		'drop'   => '<path d="M16 4c5 7 8 11 8 15a8 8 0 0 1-16 0c0-4 3-8 8-15z"/>',
	);
	$path = $p[ $key ] ?? $p['drop'];
	return '<svg class="sl-ico" viewBox="0 0 32 32" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** All published services with their pricing meta, in display order. */
function sheerline_services(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'sl_service',
			'posts_per_page' => 50,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'post_status'    => 'publish',
		)
	);
	$out = array();
	foreach ( $posts as $p ) {
		$out[] = sheerline_service_data( $p );
	}
	return $out;
}

function sheerline_service_data( WP_Post $p ): array {
	$m   = static fn( $k, $d = '' ) => ( '' !== ( $v = get_post_meta( $p->ID, '_sl_' . $k, true ) ) ) ? $v : $d;
	$img = get_the_post_thumbnail_url( $p, 'large' );
	return array(
		'id'       => $p->ID,
		'slug'     => $p->post_name,
		'title'    => get_the_title( $p ),
		'tagline'  => (string) $m( 'tagline' ),
		'excerpt'  => get_the_excerpt( $p ),
		'url'      => get_permalink( $p ),
		'image'    => $img ? $img : '',
		'icon'     => (string) $m( 'icon', 'drop' ),
		'from'     => (float) $m( 'price_from', 0 ),
		'rate'     => (float) $m( 'rate', 0 ),
		'unit'     => (string) $m( 'unit', 'job' ),
		'qty'      => (int) $m( 'default_qty', 1 ),
		'min'      => (int) $m( 'min_qty', 1 ),
		'max'      => (int) $m( 'max_qty', 5000 ),
		'step'     => (int) $m( 'step', 1 ),
		'story'    => (bool) $m( 'story', 0 ),
		'duration' => (string) $m( 'duration' ),
		'includes' => array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $m( 'includes' ) ) ) ) ),
	);
}

/**
 * The estimate engine (shared by the quote form preview and the server, which always recomputes).
 *
 * @param array $lines  [ [ 'id' => service ID, 'qty' => n ], … ]
 * @param int   $stories 1–3
 * @param bool  $extended Address is in an extended (trip-fee) area.
 */
function sheerline_estimate( array $lines, int $stories = 1, bool $extended = false ): array {
	$s     = sheerline_settings();
	$mult  = array( 1 => 1.0, 2 => (float) $s['story_2'], 3 => (float) $s['story_3'] )[ max( 1, min( 3, $stories ) ) ];
	$items = array();
	$sub   = 0.0;
	foreach ( $lines as $line ) {
		$p = get_post( (int) ( $line['id'] ?? 0 ) );
		if ( ! $p || 'sl_service' !== $p->post_type || 'publish' !== $p->post_status ) {
			continue;
		}
		$d   = sheerline_service_data( $p );
		$qty = max( $d['min'], min( $d['max'], (int) ( $line['qty'] ?? $d['qty'] ) ) );
		$amt = max( $d['from'], $d['rate'] * $qty ) * ( $d['story'] ? $mult : 1 );
		$amt = round( $amt );
		$sub += $amt;
		$items[] = array(
			'id'     => $d['id'],
			'title'  => $d['title'],
			'qty'    => $qty,
			'unit'   => $d['unit'],
			'amount' => $amt,
		);
	}
	$discount = count( $items ) >= (int) $s['bundle_min'] ? round( $sub * (float) $s['bundle_pct'] / 100 ) : 0;
	$trip     = $extended && $items ? (float) $s['trip_fee'] : 0;
	$total    = max( $items ? (float) $s['min_job'] : 0, $sub - $discount + $trip );
	$r        = (float) $s['range_pct'] / 100;
	return array(
		'items'    => $items,
		'subtotal' => $sub,
		'discount' => $discount,
		'trip'     => $trip,
		'total'    => $total,
		'low'      => (int) ( floor( $total * ( 1 - $r ) / 5 ) * 5 ),
		'high'     => (int) ( ceil( $total * ( 1 + $r ) / 5 ) * 5 ),
	);
}

/** Look up a ZIP against the service areas. Returns area data or null. */
function sheerline_area_for_zip( string $zip ): ?array {
	$zip = preg_replace( '/[^0-9]/', '', $zip );
	if ( strlen( $zip ) !== 5 ) {
		return null;
	}
	foreach ( sheerline_areas() as $a ) {
		if ( in_array( $zip, $a['zips'], true ) ) {
			return $a;
		}
	}
	return null;
}

function sheerline_areas(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'sl_area',
			'posts_per_page' => 100,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'post_status'    => 'publish',
		)
	);
	$out = array();
	foreach ( $posts as $p ) {
		$out[] = array(
			'id'       => $p->ID,
			'name'     => get_the_title( $p ),
			'zips'     => array_values( array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $p->ID, '_sl_zips', true ) ) ) ) ),
			'lat'      => (float) get_post_meta( $p->ID, '_sl_lat', true ),
			'lng'      => (float) get_post_meta( $p->ID, '_sl_lng', true ),
			'radius'   => (float) get_post_meta( $p->ID, '_sl_radius', true ) ?: 3.5,
			'extended' => (bool) get_post_meta( $p->ID, '_sl_extended', true ),
			'eta'      => (string) get_post_meta( $p->ID, '_sl_eta', true ),
			'note'     => (string) get_post_field( 'post_excerpt', $p ),
		);
	}
	return $out;
}

/** Simple per-IP rate limit. Returns true when the action is allowed. */
function sheerline_rate_ok( string $bucket, int $max, int $seconds ): bool {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'na';
	$key = 'sheerline_rl_' . $bucket . '_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $key, $n + 1, $seconds );
	return true;
}

/** Theme image URL, for demo defaults. */
function sheerline_theme_img( string $file ): string {
	return get_theme_file_uri( 'assets/img/' . $file );
}

/** Day names. */
function sheerline_day_names(): array {
	return array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
}
