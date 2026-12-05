<?php
/**
 * Request engine: crew capacity per arrival window, calendar states, validation,
 * request creation (web + phone), confirmation codes and emails.
 */

defined( 'ABSPATH' ) || exit;

/** Active request counts: [ 'Y-m-d' => [ '08:00-10:00' => 2, … ], … ]. */
function sheerline_counts_between( string $from, string $to, int $exclude = 0 ): array {
	$ids = get_posts(
		array(
			'post_type'      => 'sl_request',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'post__not_in'   => $exclude ? array( $exclude ) : array(),
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => '_sl_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
				array( 'key' => '_sl_status', 'value' => sheerline_active_statuses(), 'compare' => 'IN' ),
			),
		)
	);
	$out = array();
	foreach ( $ids as $id ) {
		$d = (string) get_post_meta( $id, '_sl_date', true );
		$w = (string) get_post_meta( $id, '_sl_window', true );
		$out[ $d ][ $w ] = ( $out[ $d ][ $w ] ?? 0 ) + 1;
	}
	return $out;
}

/** Why a date cannot be requested ('' when it can). */
function sheerline_date_reason( string $date ): string {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	if ( ! $d ) {
		return 'invalid';
	}
	$s     = sheerline_settings();
	$today = sheerline_now()->setTime( 0, 0 );
	if ( $d < $today ) {
		return 'past';
	}
	if ( $d < $today->modify( '+' . (int) $s['lead_days'] . ' day' ) ) {
		return 'lead';
	}
	if ( $d > $today->modify( '+' . (int) $s['window_days'] . ' day' ) ) {
		return 'beyond';
	}
	$closed = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) $s['closed_dates'] ) ) );
	if ( in_array( $date, $closed, true ) || ! in_array( (int) $d->format( 'w' ), array_map( 'intval', (array) $s['open_days'] ), true ) ) {
		return 'closed';
	}
	return '';
}

/** Arrival windows for a date with remaining crews. */
function sheerline_day_windows( string $date, array $counts ): array {
	$crews = max( 1, (int) sheerline_opt( 'crews' ) );
	$open  = '' === sheerline_date_reason( $date );
	$out   = array();
	foreach ( sheerline_windows() as $w ) {
		$left  = $open ? max( 0, $crews - (int) ( $counts[ $w['id'] ] ?? 0 ) ) : 0;
		$out[] = array(
			'id'        => $w['id'],
			'label'     => $w['label'],
			'left'      => $left,
			'available' => $left > 0,
		);
	}
	return $out;
}

/** Month/strip calendar: [ [ 'date', 'state' => open|few|full|closed ], … ]. */
function sheerline_calendar( string $from, int $days ): array {
	$start  = DateTimeImmutable::createFromFormat( '!Y-m-d', $from, wp_timezone() ) ?: sheerline_now()->setTime( 0, 0 );
	$end    = $start->modify( '+' . ( $days - 1 ) . ' day' );
	$counts = sheerline_counts_between( $start->format( 'Y-m-d' ), $end->format( 'Y-m-d' ) );
	$total  = max( 1, (int) sheerline_opt( 'crews' ) ) * max( 1, count( sheerline_windows() ) );
	$out    = array();
	for ( $d = $start; $d <= $end; $d = $d->modify( '+1 day' ) ) {
		$date   = $d->format( 'Y-m-d' );
		$reason = sheerline_date_reason( $date );
		if ( $reason ) {
			$state = 'closed';
			$left  = 0;
		} else {
			$left  = 0;
			foreach ( sheerline_day_windows( $date, $counts[ $date ] ?? array() ) as $w ) {
				$left += $w['left'];
			}
			$state = 0 === $left ? 'full' : ( $left <= max( 2, (int) ( $total * 0.25 ) ) ? 'few' : 'open' );
		}
		$out[] = array( 'date' => $date, 'state' => $state, 'left' => $left, 'reason' => $reason );
	}
	return $out;
}

/** Short, unambiguous request code, e.g. SL-7K4QM. */
function sheerline_request_code(): string {
	$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$c     = '';
	for ( $i = 0; $i < 5; $i++ ) {
		$c .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
	}
	return 'SL-' . $c;
}

/** Per-date lock so two customers can never take the last crew in a window at once. */
function sheerline_lock( string $date ): bool {
	$key = 'sheerline_lock_' . $date;
	for ( $i = 0; $i < 25; $i++ ) {
		if ( add_option( $key, time(), '', 'no' ) ) {
			return true;
		}
		if ( (int) get_option( $key ) < time() - 15 ) {
			delete_option( $key );
			continue;
		}
		usleep( 120000 );
	}
	return false;
}

function sheerline_unlock( string $date ): void {
	delete_option( 'sheerline_lock_' . $date );
}

/**
 * Validate and store a request. $in keys: services[ {id,qty} ], stories, address, zip, date, window,
 * name, email, phone, notes, contact (call|text|email), property (house|business).
 *
 * @return array|WP_Error
 */
function sheerline_create_request( array $in, string $source = 'web' ) {
	$lines = array();
	foreach ( (array) ( $in['services'] ?? array() ) as $l ) {
		if ( is_array( $l ) && ! empty( $l['id'] ) ) {
			$lines[] = array( 'id' => absint( $l['id'] ), 'qty' => absint( $l['qty'] ?? 0 ) );
		}
	}
	$f = array(
		'stories'  => max( 1, min( 3, absint( $in['stories'] ?? 1 ) ) ),
		'property' => in_array( $in['property'] ?? '', array( 'house', 'business' ), true ) ? $in['property'] : 'house',
		'address'  => sanitize_text_field( $in['address'] ?? '' ),
		'zip'      => preg_replace( '/[^0-9]/', '', (string) ( $in['zip'] ?? '' ) ),
		'date'     => sanitize_text_field( $in['date'] ?? '' ),
		'window'   => sanitize_text_field( $in['window'] ?? '' ),
		'name'     => sanitize_text_field( $in['name'] ?? '' ),
		'email'    => sanitize_email( $in['email'] ?? '' ),
		'phone'    => sanitize_text_field( $in['phone'] ?? '' ),
		'notes'    => sanitize_textarea_field( $in['notes'] ?? '' ),
		'contact'  => in_array( $in['contact'] ?? '', array( 'call', 'text', 'email' ), true ) ? $in['contact'] : 'text',
	);

	$errors = array();
	if ( ! $lines ) {
		$errors['services'] = __( 'Choose at least one service.', 'sheerline-core' );
	}
	if ( strlen( $f['zip'] ) !== 5 ) {
		$errors['zip'] = __( 'Enter a 5-digit ZIP code.', 'sheerline-core' );
	}
	$area = sheerline_area_for_zip( $f['zip'] );
	if ( strlen( $f['zip'] ) === 5 && ! $area && 'web' === $source ) {
		$errors['zip'] = __( 'That ZIP is outside our service area — call us and we will see what we can do.', 'sheerline-core' );
	}
	if ( strlen( $f['address'] ) < 4 ) {
		$errors['address'] = __( 'Enter the property address.', 'sheerline-core' );
	}
	if ( strlen( $f['name'] ) < 2 ) {
		$errors['name'] = __( 'Enter your name.', 'sheerline-core' );
	}
	if ( ! is_email( $f['email'] ) ) {
		$errors['email'] = __( 'Enter a valid email.', 'sheerline-core' );
	}
	if ( strlen( preg_replace( '/\D/', '', $f['phone'] ) ) < 7 ) {
		$errors['phone'] = __( 'Enter a phone number.', 'sheerline-core' );
	}
	$reason = sheerline_date_reason( $f['date'] );
	if ( $reason && ! ( 'phone' === $source && in_array( $reason, array( 'lead', 'closed' ), true ) ) ) {
		$errors['date'] = __( 'Choose an available date.', 'sheerline-core' );
	}
	if ( ! sheerline_window_by_id( $f['window'] ) ) {
		$errors['window'] = __( 'Choose an arrival window.', 'sheerline-core' );
	}
	if ( $errors ) {
		return new WP_Error( 'sl_invalid', __( 'Please check the highlighted fields.', 'sheerline-core' ), array( 'status' => 422, 'fields' => $errors ) );
	}

	if ( ! sheerline_lock( $f['date'] ) ) {
		return new WP_Error( 'sl_busy', __( 'We are busy confirming another request — please try again in a moment.', 'sheerline-core' ), array( 'status' => 503 ) );
	}
	try {
		$counts = sheerline_counts_between( $f['date'], $f['date'] );
		$slot   = current( array_filter( sheerline_day_windows( $f['date'], $counts[ $f['date'] ] ?? array() ), static fn( $w ) => $w['id'] === $f['window'] ) );
		if ( 'web' === $source && ( ! $slot || ! $slot['available'] ) ) {
			return new WP_Error( 'sl_full', __( 'That arrival window was just taken. Please pick another.', 'sheerline-core' ), array( 'status' => 409, 'fields' => array( 'window' => __( 'Just taken — pick another window.', 'sheerline-core' ) ) ) );
		}
		$est = sheerline_estimate( $lines, $f['stories'], $area ? $area['extended'] : false );
		$id  = wp_insert_post(
			array(
				'post_type'   => 'sl_request',
				'post_status' => 'publish',
				'post_title'  => $f['name'] . ' · ' . implode( ', ', wp_list_pluck( $est['items'], 'title' ) ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$code = sheerline_request_code();
		$meta = array_merge(
			$f,
			array(
				'items'  => wp_json_encode( $est['items'] ),
				'low'    => $est['low'],
				'high'   => $est['high'],
				'total'  => $est['total'],
				'area'   => $area ? $area['name'] : '',
				'status' => 'web' === $source ? 'new' : 'scheduled',
				'code'   => $code,
				'source' => $source,
				'seen'   => 'web' === $source ? 0 : 1,
			)
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_sl_' . $k, $v );
		}
	} finally {
		sheerline_unlock( $f['date'] );
	}

	if ( 'web' === $source ) {
		sheerline_send_emails( $id );
	}
	$w = sheerline_window_by_id( $f['window'] );
	return array(
		'id'       => $id,
		'code'     => $code,
		'date'     => $f['date'],
		'dateText' => wp_date( 'l, F j', strtotime( $f['date'] . ' 12:00' ) ),
		'window'   => $w ? $w['label'] : $f['window'],
		'estimate' => $est,
		'area'     => $area ? $area['name'] : '',
	);
}

function sheerline_send_emails( int $id ): void {
	$m     = static fn( $k ) => get_post_meta( $id, '_sl_' . $k, true );
	$site  = get_bloginfo( 'name' );
	$w     = sheerline_window_by_id( (string) $m( 'window' ) );
	$items = json_decode( (string) $m( 'items' ), true ) ?: array();
	$list  = implode( "\n", array_map( static fn( $i ) => sprintf( '  • %s (%d %s) — %s', $i['title'], $i['qty'], $i['unit'], sheerline_money( $i['amount'] ) ), $items ) );
	$when  = wp_date( 'l, F j', strtotime( $m( 'date' ) . ' 12:00' ) ) . ', arrival ' . ( $w ? $w['label'] : '' );
	$body  = sprintf(
		"Hi %s,\n\nThanks for requesting a visit from %s. Your reference is %s.\n\nRequested: %s\nAddress: %s %s\n\n%s\n\nEstimate: %s – %s (final price confirmed on site, before we start).\n\nWe will %s you within one business hour to confirm the crew.\n\n— %s\n%s",
		$m( 'name' ),
		$site,
		$m( 'code' ),
		$when,
		$m( 'address' ),
		$m( 'zip' ),
		$list,
		sheerline_money( $m( 'low' ) ),
		sheerline_money( $m( 'high' ) ),
		array( 'call' => 'call', 'text' => 'text', 'email' => 'email' )[ $m( 'contact' ) ] ?? 'contact',
		$site,
		sheerline_opt( 'phone' )
	);
	wp_mail( (string) $m( 'email' ), sprintf( '[%s] Request received · %s', $site, $m( 'code' ) ), $body );
	$to = sheerline_opt( 'notify_email' ) ?: get_option( 'admin_email' );
	wp_mail( (string) $to, sprintf( 'New request %s — %s, %s', $m( 'code' ), $m( 'name' ), $when ), $body . "\n\nPhone: " . $m( 'phone' ) . "\nNotes: " . $m( 'notes' ) . "\n\n" . admin_url( 'post.php?post=' . $id . '&action=edit' ) );
}
