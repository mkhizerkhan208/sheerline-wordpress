<?php
/**
 * REST API: sheerline/v1.
 *   GET  services                     – services with pricing
 *   GET  areas                        – service areas (map)
 *   GET  area?zip=98110               – ZIP coverage check
 *   GET  calendar?from=Y-m-d&days=42  – day states
 *   GET  slots?date=Y-m-d             – arrival windows with crews left
 *   POST estimate                     – server-side estimate (same engine as the request)
 *   POST requests                     – create a quote/booking request
 *   POST admin/requests/{id}          – staff: change status / date / window
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		$ns  = 'sheerline/v1';
		$pub = '__return_true';

		register_rest_route( $ns, '/services', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => static fn() => rest_ensure_response( sheerline_services() ) ) );
		register_rest_route( $ns, '/areas', array( 'methods' => 'GET', 'permission_callback' => $pub, 'callback' => static fn() => rest_ensure_response( sheerline_areas() ) ) );

		register_rest_route(
			$ns,
			'/area',
			array(
				'methods'             => 'GET',
				'permission_callback' => $pub,
				'args'                => array( 'zip' => array( 'required' => true ) ),
				'callback'            => static function ( WP_REST_Request $r ) {
					$a = sheerline_area_for_zip( (string) $r['zip'] );
					return rest_ensure_response(
						array(
							'covered'  => (bool) $a,
							'area'     => $a ? $a['name'] : '',
							'extended' => $a ? $a['extended'] : false,
							'eta'      => $a ? $a['eta'] : '',
							'tripFee'  => $a && $a['extended'] ? (float) sheerline_opt( 'trip_fee' ) : 0,
						)
					);
				},
			)
		);

		register_rest_route(
			$ns,
			'/calendar',
			array(
				'methods'             => 'GET',
				'permission_callback' => $pub,
				'callback'            => static function ( WP_REST_Request $r ) {
					$from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['from'] ) ? (string) $r['from'] : sheerline_now()->format( 'Y-m-d' );
					$days = max( 7, min( 62, (int) ( $r['days'] ?: 42 ) ) );
					return rest_ensure_response( sheerline_calendar( $from, $days ) );
				},
			)
		);

		register_rest_route(
			$ns,
			'/slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => $pub,
				'args'                => array( 'date' => array( 'required' => true ) ),
				'callback'            => static function ( WP_REST_Request $r ) {
					$date = (string) $r['date'];
					if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
						return new WP_Error( 'sl_date', 'Bad date', array( 'status' => 400 ) );
					}
					$counts = sheerline_counts_between( $date, $date );
					return rest_ensure_response(
						array(
							'date'    => $date,
							'reason'  => sheerline_date_reason( $date ),
							'windows' => sheerline_day_windows( $date, $counts[ $date ] ?? array() ),
						)
					);
				},
			)
		);

		register_rest_route(
			$ns,
			'/estimate',
			array(
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => static function ( WP_REST_Request $r ) {
					$a = sheerline_area_for_zip( (string) $r['zip'] );
					return rest_ensure_response( sheerline_estimate( (array) $r['services'], (int) $r['stories'], $a ? $a['extended'] : false ) );
				},
			)
		);

		register_rest_route(
			$ns,
			'/requests',
			array(
				'methods'             => 'POST',
				'permission_callback' => $pub,
				'callback'            => static function ( WP_REST_Request $r ) {
					if ( '' !== (string) $r['company_website'] ) { // honeypot
						return rest_ensure_response( array( 'id' => 0, 'code' => 'SL-THANKS' ) );
					}
					if ( ! sheerline_rate_ok( 'req', 6, HOUR_IN_SECONDS ) ) {
						return new WP_Error( 'sl_rate', __( 'Too many requests from this connection. Please call us instead.', 'sheerline-core' ), array( 'status' => 429 ) );
					}
					$res = sheerline_create_request( (array) $r->get_json_params(), 'web' );
					return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
				},
			)
		);

		register_rest_route(
			$ns,
			'/admin/requests/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
				'callback'            => static function ( WP_REST_Request $r ) {
					$id = (int) $r['id'];
					if ( 'sl_request' !== get_post_type( $id ) ) {
						return new WP_Error( 'sl_404', 'Not found', array( 'status' => 404 ) );
					}
					$status = (string) $r['status'];
					if ( $status && isset( sheerline_statuses()[ $status ] ) ) {
						update_post_meta( $id, '_sl_status', $status );
					}
					update_post_meta( $id, '_sl_seen', 1 );
					return rest_ensure_response( array( 'id' => $id, 'status' => get_post_meta( $id, '_sl_status', true ) ) );
				},
			)
		);
	}
);
