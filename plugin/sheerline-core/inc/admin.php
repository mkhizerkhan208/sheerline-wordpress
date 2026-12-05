<?php
/**
 * wp-admin: request inbox (columns, status views, bulk actions, unread badge),
 * request detail screen, phone-request form, dashboard widget, assets.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Assets ---------- */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( in_array( $screen->post_type, array( 'sl_request', 'sl_service', 'sl_area', 'sl_testimonial' ), true ) || false !== strpos( (string) $hook, 'sl-' ) || 'dashboard' === $screen->id );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'sheerline-admin', SHEERLINE_CORE_URL . 'assets/admin.css', array(), SHEERLINE_CORE_VERSION );
		wp_enqueue_script( 'sheerline-admin', SHEERLINE_CORE_URL . 'assets/admin.js', array(), SHEERLINE_CORE_VERSION, true );
		wp_localize_script(
			'sheerline-admin',
			'SheerlineAdmin',
			array(
				'api'      => esc_url_raw( rest_url( 'sheerline/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'statuses' => sheerline_statuses(),
			)
		);
	}
);

/* ---------- Menu: unread badge, extra pages ---------- */
function sheerline_unread_count(): int {
	$q = new WP_Query(
		array(
			'post_type'      => 'sl_request',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => '_sl_seen', 'value' => '0' ) ),
		)
	);
	return (int) $q->found_posts;
}

add_action(
	'admin_menu',
	static function () {
		global $menu;
		$n = sheerline_unread_count();
		if ( $n ) {
			foreach ( (array) $menu as $k => $item ) {
				if ( isset( $item[2] ) && 'edit.php?post_type=sl_request' === $item[2] ) {
					$menu[ $k ][0] .= ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
		add_submenu_page( 'edit.php?post_type=sl_request', __( 'New phone request', 'sheerline-core' ), __( 'New phone request', 'sheerline-core' ), 'edit_posts', 'sl-phone', 'sheerline_phone_page', 1 );
	},
	20
);

/* Requests are created through the site form or the phone form (which run the capacity check), not the bare editor. */
add_filter(
	'register_post_type_args',
	static function ( array $args, string $type ): array {
		if ( 'sl_request' === $type ) {
			$args['capabilities'] = array( 'create_posts' => 'do_not_allow' );
		}
		return $args;
	},
	10,
	2
);

/* ---------- List table ---------- */
add_filter(
	'manage_sl_request_posts_columns',
	static function ( array $c ): array {
		return array(
			'cb'        => $c['cb'],
			'sl_code'   => __( 'Ref', 'sheerline-core' ),
			'title'     => __( 'Customer · services', 'sheerline-core' ),
			'sl_when'   => __( 'Requested visit', 'sheerline-core' ),
			'sl_where'  => __( 'Property', 'sheerline-core' ),
			'sl_est'    => __( 'Estimate', 'sheerline-core' ),
			'sl_status' => __( 'Status', 'sheerline-core' ),
			'date'      => __( 'Received', 'sheerline-core' ),
		);
	}
);

add_action(
	'manage_sl_request_posts_custom_column',
	static function ( string $col, int $id ) {
		$m = static fn( $k ) => get_post_meta( $id, '_sl_' . $k, true );
		switch ( $col ) {
			case 'sl_code':
				echo '<code>' . esc_html( $m( 'code' ) ) . '</code>';
				if ( ! $m( 'seen' ) ) {
					echo ' <span class="sl-new">' . esc_html__( 'New', 'sheerline-core' ) . '</span>';
				}
				if ( 'phone' === $m( 'source' ) ) {
					echo '<br><span class="sl-src">' . esc_html__( 'Phone', 'sheerline-core' ) . '</span>';
				}
				break;
			case 'sl_when':
				$w = sheerline_window_by_id( (string) $m( 'window' ) );
				echo '<strong>' . esc_html( wp_date( 'D, M j', strtotime( $m( 'date' ) . ' 12:00' ) ) ) . '</strong><br>' . esc_html( $w ? $w['label'] : $m( 'window' ) );
				break;
			case 'sl_where':
				echo esc_html( $m( 'address' ) ) . '<br><span class="description">' . esc_html( trim( $m( 'zip' ) . ' · ' . $m( 'area' ), ' ·' ) ) . ' · ' . esc_html( sprintf( _n( '%d storey', '%d storeys', (int) $m( 'stories' ), 'sheerline-core' ), (int) $m( 'stories' ) ) ) . '</span>';
				break;
			case 'sl_est':
				echo esc_html( sheerline_money( $m( 'low' ) ) . ' – ' . sheerline_money( $m( 'high' ) ) );
				break;
			case 'sl_status':
				$s = (string) $m( 'status' );
				printf( '<span class="sl-pill sl-pill--%1$s" data-sl-status="%2$d">%3$s</span>', esc_attr( $s ), (int) $id, esc_html( sheerline_statuses()[ $s ] ?? $s ) );
				break;
		}
	},
	10,
	2
);

add_filter(
	'manage_edit-sl_request_sortable_columns',
	static fn( array $c ) => array_merge( $c, array( 'sl_when' => 'sl_when' ) )
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'sl_request' !== $q->get( 'post_type' ) ) {
			return;
		}
		$status = isset( $_GET['sl_status'] ) ? sanitize_key( $_GET['sl_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$mq     = array();
		if ( 'upcoming' === $status ) {
			$mq[] = array( 'key' => '_sl_date', 'value' => sheerline_now()->format( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' );
			$mq[] = array( 'key' => '_sl_status', 'value' => sheerline_active_statuses(), 'compare' => 'IN' );
			$q->set( 'meta_key', '_sl_date' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
		} elseif ( 'unread' === $status ) {
			$mq[] = array( 'key' => '_sl_seen', 'value' => '0' );
		} elseif ( $status && isset( sheerline_statuses()[ $status ] ) ) {
			$mq[] = array( 'key' => '_sl_status', 'value' => $status );
		}
		if ( $mq ) {
			$q->set( 'meta_query', $mq );
		}
		if ( 'sl_when' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', '_sl_date' );
			$q->set( 'orderby', 'meta_value' );
		}
	}
);

/* Status views above the table. */
add_filter(
	'views_edit-sl_request',
	static function ( array $views ): array {
		$cur   = isset( $_GET['sl_status'] ) ? sanitize_key( $_GET['sl_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$base  = admin_url( 'edit.php?post_type=sl_request' );
		$count = static function ( array $mq ): int {
			$q = new WP_Query( array( 'post_type' => 'sl_request', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => $mq ) );
			return (int) $q->found_posts;
		};
		$out          = array( 'all' => $views['all'] ?? '' );
		$out['unread'] = sprintf( '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>', esc_url( add_query_arg( 'sl_status', 'unread', $base ) ), 'unread' === $cur ? 'current' : '', esc_html__( 'Unread', 'sheerline-core' ), $count( array( array( 'key' => '_sl_seen', 'value' => '0' ) ) ) );
		$out['upcoming'] = sprintf(
			'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( 'sl_status', 'upcoming', $base ) ),
			'upcoming' === $cur ? 'current' : '',
			esc_html__( 'Upcoming', 'sheerline-core' ),
			$count(
				array(
					array( 'key' => '_sl_date', 'value' => sheerline_now()->format( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' ),
					array( 'key' => '_sl_status', 'value' => sheerline_active_statuses(), 'compare' => 'IN' ),
				)
			)
		);
		foreach ( sheerline_statuses() as $k => $label ) {
			$out[ $k ] = sprintf( '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>', esc_url( add_query_arg( 'sl_status', $k, $base ) ), $k === $cur ? 'current' : '', esc_html( $label ), $count( array( array( 'key' => '_sl_status', 'value' => $k ) ) ) );
		}
		if ( isset( $views['trash'] ) ) {
			$out['trash'] = $views['trash'];
		}
		return $out;
	}
);

/* Bulk actions. */
add_filter(
	'bulk_actions-edit-sl_request',
	static function ( array $a ): array {
		unset( $a['edit'] );
		return array_merge(
			array(
				'sl_quoted'    => __( 'Mark quoted', 'sheerline-core' ),
				'sl_scheduled' => __( 'Mark scheduled', 'sheerline-core' ),
				'sl_completed' => __( 'Mark completed', 'sheerline-core' ),
				'sl_lost'      => __( 'Mark lost', 'sheerline-core' ),
				'sl_read'      => __( 'Mark as read', 'sheerline-core' ),
			),
			$a
		);
	}
);

add_filter(
	'handle_bulk_actions-edit-sl_request',
	static function ( string $redirect, string $action, array $ids ): string {
		if ( 0 !== strpos( $action, 'sl_' ) ) {
			return $redirect;
		}
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( 'sl_read' === $action ) {
				update_post_meta( $id, '_sl_seen', 1 );
			} else {
				update_post_meta( $id, '_sl_status', substr( $action, 3 ) );
				update_post_meta( $id, '_sl_seen', 1 );
			}
		}
		return add_query_arg( 'sl_done', count( $ids ), $redirect );
	},
	10,
	3
);

add_action(
	'admin_notices',
	static function () {
		if ( isset( $_GET['sl_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( _n( '%d request updated.', '%d requests updated.', absint( $_GET['sl_done'] ), 'sheerline-core' ), absint( $_GET['sl_done'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_GET['sl_created'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Phone request booked into the schedule.', 'sheerline-core' ) );
		}
	}
);

/* ---------- Request detail screen ---------- */
add_action(
	'add_meta_boxes_sl_request',
	static function ( WP_Post $post ) {
		update_post_meta( $post->ID, '_sl_seen', 1 );
		add_meta_box( 'sl_request_detail', __( 'Request', 'sheerline-core' ), 'sheerline_request_box', 'sl_request', 'normal', 'high' );
		add_meta_box( 'sl_request_status', __( 'Status & schedule', 'sheerline-core' ), 'sheerline_request_status_box', 'sl_request', 'side', 'high' );
	}
);

function sheerline_request_box( WP_Post $post ): void {
	$m     = static fn( $k ) => get_post_meta( $post->ID, '_sl_' . $k, true );
	$items = json_decode( (string) $m( 'items' ), true ) ?: array();
	$w     = sheerline_window_by_id( (string) $m( 'window' ) );
	?>
	<div class="sl-detail">
		<div class="sl-detail__head">
			<div><span class="sl-detail__code"><?php echo esc_html( $m( 'code' ) ); ?></span> <span class="sl-pill sl-pill--<?php echo esc_attr( $m( 'status' ) ); ?>"><?php echo esc_html( sheerline_statuses()[ $m( 'status' ) ] ?? '' ); ?></span></div>
			<div class="sl-detail__when"><strong><?php echo esc_html( wp_date( 'l, F j, Y', strtotime( $m( 'date' ) . ' 12:00' ) ) ); ?></strong> · <?php echo esc_html( $w ? 'arrival ' . $w['label'] : '' ); ?></div>
		</div>
		<div class="sl-detail__grid">
			<dl>
				<dt><?php esc_html_e( 'Customer', 'sheerline-core' ); ?></dt><dd><?php echo esc_html( $m( 'name' ) ); ?></dd>
				<dt><?php esc_html_e( 'Phone', 'sheerline-core' ); ?></dt><dd><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $m( 'phone' ) ) ); ?>"><?php echo esc_html( $m( 'phone' ) ); ?></a></dd>
				<dt><?php esc_html_e( 'Email', 'sheerline-core' ); ?></dt><dd><a href="mailto:<?php echo esc_attr( $m( 'email' ) ); ?>"><?php echo esc_html( $m( 'email' ) ); ?></a></dd>
				<dt><?php esc_html_e( 'Prefers', 'sheerline-core' ); ?></dt><dd><?php echo esc_html( ucfirst( (string) $m( 'contact' ) ) ); ?></dd>
			</dl>
			<dl>
				<dt><?php esc_html_e( 'Property', 'sheerline-core' ); ?></dt><dd><?php echo esc_html( $m( 'address' ) ); ?><br><?php echo esc_html( $m( 'zip' ) . ( $m( 'area' ) ? ' · ' . $m( 'area' ) : '' ) ); ?></dd>
				<dt><?php esc_html_e( 'Type', 'sheerline-core' ); ?></dt><dd><?php echo esc_html( ucfirst( (string) $m( 'property' ) ) . ' · ' . sprintf( _n( '%d storey', '%d storeys', (int) $m( 'stories' ), 'sheerline-core' ), (int) $m( 'stories' ) ) ); ?></dd>
				<dt><?php esc_html_e( 'Source', 'sheerline-core' ); ?></dt><dd><?php echo esc_html( 'phone' === $m( 'source' ) ? __( 'Phone', 'sheerline-core' ) : __( 'Website', 'sheerline-core' ) ); ?></dd>
			</dl>
		</div>
		<table class="widefat sl-items">
			<thead><tr><th><?php esc_html_e( 'Service', 'sheerline-core' ); ?></th><th><?php esc_html_e( 'Size', 'sheerline-core' ); ?></th><th class="num"><?php esc_html_e( 'Estimate', 'sheerline-core' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $items as $i ) : ?>
				<tr><td><?php echo esc_html( $i['title'] ); ?></td><td><?php echo esc_html( number_format( (int) $i['qty'] ) . ' ' . $i['unit'] ); ?></td><td class="num"><?php echo esc_html( sheerline_money( $i['amount'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
			<tfoot><tr><th colspan="2"><?php esc_html_e( 'Range shown to customer', 'sheerline-core' ); ?></th><th class="num"><?php echo esc_html( sheerline_money( $m( 'low' ) ) . ' – ' . sheerline_money( $m( 'high' ) ) ); ?></th></tr></tfoot>
		</table>
		<?php if ( $m( 'notes' ) ) : ?>
			<h4><?php esc_html_e( 'Customer notes', 'sheerline-core' ); ?></h4>
			<blockquote class="sl-notes"><?php echo nl2br( esc_html( $m( 'notes' ) ) ); ?></blockquote>
		<?php endif; ?>
	</div>
	<?php
}

function sheerline_request_status_box( WP_Post $post ): void {
	$m = static fn( $k ) => get_post_meta( $post->ID, '_sl_' . $k, true );
	wp_nonce_field( 'sl_request', 'sl_request_nonce' );
	?>
	<p><label for="sl_status"><strong><?php esc_html_e( 'Status', 'sheerline-core' ); ?></strong></label><br>
	<select id="sl_status" name="sl_req[status]" class="widefat">
		<?php foreach ( sheerline_statuses() as $k => $l ) : ?>
			<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'status' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
		<?php endforeach; ?>
	</select></p>
	<p><label for="sl_date"><strong><?php esc_html_e( 'Visit date', 'sheerline-core' ); ?></strong></label><br>
	<input type="date" id="sl_date" name="sl_req[date]" value="<?php echo esc_attr( $m( 'date' ) ); ?>" class="widefat"></p>
	<p><label for="sl_window"><strong><?php esc_html_e( 'Arrival window', 'sheerline-core' ); ?></strong></label><br>
	<select id="sl_window" name="sl_req[window]" class="widefat">
		<?php foreach ( sheerline_windows() as $w ) : ?>
			<option value="<?php echo esc_attr( $w['id'] ); ?>" <?php selected( $m( 'window' ), $w['id'] ); ?>><?php echo esc_html( $w['label'] ); ?></option>
		<?php endforeach; ?>
	</select></p>
	<p><label for="sl_quote"><strong><?php esc_html_e( 'Final quote ($)', 'sheerline-core' ); ?></strong></label><br>
	<input type="number" id="sl_quote" name="sl_req[quote]" value="<?php echo esc_attr( $m( 'quote' ) ); ?>" class="widefat" step="1" placeholder="<?php echo esc_attr( (string) $m( 'total' ) ); ?>"></p>
	<p><label for="sl_internal"><strong><?php esc_html_e( 'Internal note', 'sheerline-core' ); ?></strong></label><br>
	<textarea id="sl_internal" name="sl_req[internal]" rows="4" class="widefat" placeholder="<?php esc_attr_e( 'Crew, gate code, ladder notes…', 'sheerline-core' ); ?>"><?php echo esc_textarea( (string) $m( 'internal' ) ); ?></textarea></p>
	<?php
}

add_action(
	'save_post_sl_request',
	static function ( int $id ) {
		if ( ! isset( $_POST['sl_request_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sl_request_nonce'] ), 'sl_request' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$in = isset( $_POST['sl_req'] ) ? (array) wp_unslash( $_POST['sl_req'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( isset( $in['status'] ) && isset( sheerline_statuses()[ $in['status'] ] ) ) {
			update_post_meta( $id, '_sl_status', $in['status'] );
		}
		if ( ! empty( $in['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['date'] ) ) {
			update_post_meta( $id, '_sl_date', $in['date'] );
		}
		if ( ! empty( $in['window'] ) && sheerline_window_by_id( $in['window'] ) ) {
			update_post_meta( $id, '_sl_window', $in['window'] );
		}
		update_post_meta( $id, '_sl_quote', '' === ( $in['quote'] ?? '' ) ? '' : (float) $in['quote'] );
		update_post_meta( $id, '_sl_internal', sanitize_textarea_field( $in['internal'] ?? '' ) );
	}
);

/* ---------- Phone request form ---------- */
function sheerline_phone_page(): void {
	$err = get_transient( 'sl_phone_err_' . get_current_user_id() );
	delete_transient( 'sl_phone_err_' . get_current_user_id() );
	$old = is_array( $err ) ? (array) ( $err['old'] ?? array() ) : array();
	$v   = static fn( $k, $d = '' ) => esc_attr( (string) ( $old[ $k ] ?? $d ) );
	?>
	<div class="wrap sl-wrap">
		<h1><?php esc_html_e( 'New phone request', 'sheerline-core' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Book a customer who called in. It runs the same estimate engine as the website and is added to the jobs board as Scheduled.', 'sheerline-core' ); ?></p>
		<?php if ( is_array( $err ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $err['message'] ); ?></p><?php if ( ! empty( $err['fields'] ) ) : ?><ul><?php foreach ( $err['fields'] as $f ) : ?><li><?php echo esc_html( $f ); ?></li><?php endforeach; ?></ul><?php endif; ?></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sl-card sl-phone">
			<input type="hidden" name="action" value="sl_phone_request">
			<?php wp_nonce_field( 'sl_phone' ); ?>
			<h2><?php esc_html_e( 'Services', 'sheerline-core' ); ?></h2>
			<div class="sl-phone__services">
				<?php foreach ( sheerline_services() as $s ) : ?>
					<label class="sl-phone__svc"><input type="checkbox" name="svc[<?php echo (int) $s['id']; ?>][on]" value="1" <?php checked( ! empty( $old['svc'][ $s['id'] ]['on'] ) ); ?>> <span><?php echo esc_html( $s['title'] ); ?></span>
					<input type="number" name="svc[<?php echo (int) $s['id']; ?>][qty]" value="<?php echo esc_attr( (string) ( $old['svc'][ $s['id'] ]['qty'] ?? $s['qty'] ) ); ?>" min="<?php echo (int) $s['min']; ?>" max="<?php echo (int) $s['max']; ?>" class="small-text"> <em><?php echo esc_html( $s['unit'] ); ?></em></label>
				<?php endforeach; ?>
			</div>
			<h2><?php esc_html_e( 'Visit', 'sheerline-core' ); ?></h2>
			<div class="sl-grid2">
				<p><label><?php esc_html_e( 'Date', 'sheerline-core' ); ?><br><input type="date" name="date" value="<?php echo $v( 'date', sheerline_now()->modify( '+2 day' )->format( 'Y-m-d' ) ); // phpcs:ignore ?>" required></label></p>
				<p><label><?php esc_html_e( 'Arrival window', 'sheerline-core' ); ?><br><select name="window"><?php foreach ( sheerline_windows() as $w ) : ?><option value="<?php echo esc_attr( $w['id'] ); ?>" <?php selected( $old['window'] ?? '', $w['id'] ); ?>><?php echo esc_html( $w['label'] ); ?></option><?php endforeach; ?></select></label></p>
				<p><label><?php esc_html_e( 'Storeys', 'sheerline-core' ); ?><br><select name="stories"><option value="1">1</option><option value="2" <?php selected( $old['stories'] ?? '', '2' ); ?>>2</option><option value="3" <?php selected( $old['stories'] ?? '', '3' ); ?>>3</option></select></label></p>
				<p><label><?php esc_html_e( 'Property', 'sheerline-core' ); ?><br><select name="property"><option value="house"><?php esc_html_e( 'House', 'sheerline-core' ); ?></option><option value="business" <?php selected( $old['property'] ?? '', 'business' ); ?>><?php esc_html_e( 'Business', 'sheerline-core' ); ?></option></select></label></p>
			</div>
			<h2><?php esc_html_e( 'Customer', 'sheerline-core' ); ?></h2>
			<div class="sl-grid2">
				<p><label><?php esc_html_e( 'Name', 'sheerline-core' ); ?><br><input type="text" name="name" value="<?php echo $v( 'name' ); // phpcs:ignore ?>" class="regular-text" required></label></p>
				<p><label><?php esc_html_e( 'Phone', 'sheerline-core' ); ?><br><input type="tel" name="phone" value="<?php echo $v( 'phone' ); // phpcs:ignore ?>" class="regular-text" required></label></p>
				<p><label><?php esc_html_e( 'Email', 'sheerline-core' ); ?><br><input type="email" name="email" value="<?php echo $v( 'email' ); // phpcs:ignore ?>" class="regular-text" required></label></p>
				<p><label><?php esc_html_e( 'Address', 'sheerline-core' ); ?><br><input type="text" name="address" value="<?php echo $v( 'address' ); // phpcs:ignore ?>" class="regular-text" required></label></p>
				<p><label><?php esc_html_e( 'ZIP', 'sheerline-core' ); ?><br><input type="text" name="zip" value="<?php echo $v( 'zip' ); // phpcs:ignore ?>" class="small-text" maxlength="5" required></label></p>
			</div>
			<p><label><?php esc_html_e( 'Notes', 'sheerline-core' ); ?><br><textarea name="notes" rows="3" class="large-text"><?php echo esc_textarea( (string) ( $old['notes'] ?? '' ) ); ?></textarea></label></p>
			<?php submit_button( __( 'Book request', 'sheerline-core' ) ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_sl_phone_request',
	static function () {
		check_admin_referer( 'sl_phone' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'sheerline-core' ) );
		}
		$post  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$lines = array();
		foreach ( (array) ( $post['svc'] ?? array() ) as $id => $row ) {
			if ( ! empty( $row['on'] ) ) {
				$lines[] = array( 'id' => (int) $id, 'qty' => (int) ( $row['qty'] ?? 0 ) );
			}
		}
		$res = sheerline_create_request(
			array(
				'services' => $lines,
				'stories'  => $post['stories'] ?? 1,
				'property' => $post['property'] ?? 'house',
				'address'  => $post['address'] ?? '',
				'zip'      => $post['zip'] ?? '',
				'date'     => $post['date'] ?? '',
				'window'   => $post['window'] ?? '',
				'name'     => $post['name'] ?? '',
				'email'    => $post['email'] ?? '',
				'phone'    => $post['phone'] ?? '',
				'notes'    => $post['notes'] ?? '',
				'contact'  => 'call',
			),
			'phone'
		);
		if ( is_wp_error( $res ) ) {
			$data = (array) $res->get_error_data();
			set_transient( 'sl_phone_err_' . get_current_user_id(), array( 'message' => $res->get_error_message(), 'fields' => $data['fields'] ?? array(), 'old' => $post ), 300 );
			wp_safe_redirect( admin_url( 'edit.php?post_type=sl_request&page=sl-phone' ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $res['id'] . '&action=edit&sl_created=1' ) );
		exit;
	}
);

/* ---------- Dashboard widget ---------- */
add_action(
	'wp_dashboard_setup',
	static function () {
		wp_add_dashboard_widget( 'sl_dashboard', __( 'Sheerline · this week', 'sheerline-core' ), 'sheerline_dashboard_widget' );
	}
);

function sheerline_dashboard_widget(): void {
	$today  = sheerline_now()->format( 'Y-m-d' );
	$end    = sheerline_now()->modify( '+6 day' )->format( 'Y-m-d' );
	$ids    = get_posts(
		array(
			'post_type'      => 'sl_request',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => '_sl_date', 'value' => array( $today, $end ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
				array( 'key' => '_sl_status', 'value' => sheerline_active_statuses(), 'compare' => 'IN' ),
			),
		)
	);
	$value  = 0;
	$jobs   = 0;
	foreach ( $ids as $id ) {
		$value += (float) ( get_post_meta( $id, '_sl_quote', true ) ?: get_post_meta( $id, '_sl_total', true ) );
		$jobs++;
	}
	$unread = sheerline_unread_count();
	?>
	<div class="sl-kpis">
		<div><span><?php echo (int) $jobs; ?></span><?php esc_html_e( 'Jobs in the next 7 days', 'sheerline-core' ); ?></div>
		<div><span><?php echo esc_html( sheerline_money( $value ) ); ?></span><?php esc_html_e( 'Booked value', 'sheerline-core' ); ?></div>
		<div><span><?php echo (int) $unread; ?></span><?php esc_html_e( 'Unread requests', 'sheerline-core' ); ?></div>
	</div>
	<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=sl_request&page=sl-board' ) ); ?>"><?php esc_html_e( 'Open jobs board', 'sheerline-core' ); ?></a> <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=sl_request&sl_status=unread' ) ); ?>"><?php esc_html_e( 'Unread requests', 'sheerline-core' ); ?></a></p>
	<?php
}
