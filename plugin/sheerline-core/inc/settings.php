<?php
/**
 * Sheerline → Settings: scheduling, pricing rules, business details, demo importer.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=sl_request', __( 'Settings', 'sheerline-core' ), __( 'Settings', 'sheerline-core' ), 'manage_options', 'sl-settings', 'sheerline_settings_page', 50 );
	},
	30
);

function sheerline_settings_fields(): array {
	return array(
		__( 'Scheduling', 'sheerline-core' )       => array(
			'windows'      => array( 'textarea', __( 'Arrival windows', 'sheerline-core' ), __( 'One per line, 24-hour, e.g. 08:00-10:00.', 'sheerline-core' ) ),
			'crews'        => array( 'number', __( 'Crews (jobs per window)', 'sheerline-core' ), '' ),
			'open_days'    => array( 'days', __( 'Working days', 'sheerline-core' ), '' ),
			'lead_days'    => array( 'number', __( 'Minimum notice (days)', 'sheerline-core' ), '' ),
			'window_days'  => array( 'number', __( 'Booking window (days ahead)', 'sheerline-core' ), '' ),
			'closed_dates' => array( 'text', __( 'Closed dates', 'sheerline-core' ), __( 'YYYY-MM-DD, comma separated (holidays, crew training).', 'sheerline-core' ) ),
		),
		__( 'Estimate rules', 'sheerline-core' )   => array(
			'story_2'    => array( 'decimal', __( '2-storey multiplier', 'sheerline-core' ), __( 'Applied to services marked “price rises with storeys”.', 'sheerline-core' ) ),
			'story_3'    => array( 'decimal', __( '3-storey multiplier', 'sheerline-core' ), '' ),
			'bundle_min' => array( 'number', __( 'Services for bundle discount', 'sheerline-core' ), '' ),
			'bundle_pct' => array( 'number', __( 'Bundle discount (%)', 'sheerline-core' ), '' ),
			'min_job'    => array( 'number', __( 'Minimum job ($)', 'sheerline-core' ), '' ),
			'range_pct'  => array( 'number', __( 'Estimate range (± %)', 'sheerline-core' ), '' ),
			'trip_fee'   => array( 'number', __( 'Extended-area trip fee ($)', 'sheerline-core' ), '' ),
		),
		__( 'Business details', 'sheerline-core' ) => array(
			'phone'        => array( 'text', __( 'Phone', 'sheerline-core' ), '' ),
			'email'        => array( 'text', __( 'Public email', 'sheerline-core' ), '' ),
			'address'      => array( 'text', __( 'Street address', 'sheerline-core' ), '' ),
			'city'         => array( 'text', __( 'City, state', 'sheerline-core' ), '' ),
			'lat'          => array( 'decimal', __( 'Base latitude', 'sheerline-core' ), '' ),
			'lng'          => array( 'decimal', __( 'Base longitude', 'sheerline-core' ), '' ),
			'hours'        => array( 'text', __( 'Office hours', 'sheerline-core' ), '' ),
			'guarantee'    => array( 'text', __( 'Guarantee line', 'sheerline-core' ), '' ),
			'notify_email' => array( 'text', __( 'Send new requests to', 'sheerline-core' ), __( 'Defaults to the site admin email.', 'sheerline-core' ) ),
		),
	);
}

function sheerline_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = sheerline_settings();
	?>
	<div class="wrap sl-wrap">
		<h1><?php esc_html_e( 'Sheerline settings', 'sheerline-core' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'sheerline-core' ); ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['seeded'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Demo content imported.', 'sheerline-core' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sl_save_settings">
			<?php wp_nonce_field( 'sl_settings' ); ?>
			<?php foreach ( sheerline_settings_fields() as $section => $fields ) : ?>
				<div class="sl-card">
					<h2><?php echo esc_html( $section ); ?></h2>
					<table class="form-table" role="presentation">
						<?php foreach ( $fields as $key => list( $type, $label, $help ) ) : ?>
							<tr>
								<th scope="row"><label for="sl_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
								<td>
									<?php
									$val = $s[ $key ];
									if ( 'textarea' === $type ) {
										printf( '<textarea id="sl_%1$s" name="sl[%1$s]" rows="5" class="regular-text code">%2$s</textarea>', esc_attr( $key ), esc_textarea( (string) $val ) );
									} elseif ( 'days' === $type ) {
										foreach ( array( 1, 2, 3, 4, 5, 6, 0 ) as $d ) {
											printf( '<label class="sl-day"><input type="checkbox" name="sl[open_days][]" value="%d" %s> %s</label> ', (int) $d, checked( in_array( $d, array_map( 'intval', (array) $val ), true ), true, false ), esc_html( substr( sheerline_day_names()[ $d ], 0, 3 ) ) );
										}
									} else {
										printf(
											'<input type="%1$s" id="sl_%2$s" name="sl[%2$s]" value="%3$s" class="%4$s" %5$s>',
											in_array( $type, array( 'number', 'decimal' ), true ) ? 'number' : 'text',
											esc_attr( $key ),
											esc_attr( (string) $val ),
											in_array( $type, array( 'number', 'decimal' ), true ) ? 'small-text' : 'regular-text',
											'decimal' === $type ? 'step="0.0001"' : ''
										);
									}
									if ( $help ) {
										echo '<p class="description">' . esc_html( $help ) . '</p>';
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
		<div class="sl-card">
			<h2><?php esc_html_e( 'Demo content', 'sheerline-core' ); ?></h2>
			<p><?php esc_html_e( 'Imports the services, service areas, sample testimonials, pages, journal posts and three weeks of sample requests. Safe to run twice: existing items are skipped.', 'sheerline-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sl_seed">
				<?php wp_nonce_field( 'sl_seed' ); ?>
				<?php submit_button( __( 'Import demo content', 'sheerline-core' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
	</div>
	<?php
}

add_action(
	'admin_post_sl_save_settings',
	static function () {
		check_admin_referer( 'sl_settings' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'sheerline-core' ) );
		}
		$in  = isset( $_POST['sl'] ) ? (array) wp_unslash( $_POST['sl'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$out = sheerline_settings();
		foreach ( sheerline_settings_fields() as $fields ) {
			foreach ( $fields as $key => list( $type ) ) {
				switch ( $type ) {
					case 'days':
						$out[ $key ] = array_values( array_unique( array_map( 'intval', (array) ( $in[ $key ] ?? array() ) ) ) );
						break;
					case 'number':
						$out[ $key ] = max( 0, (int) ( $in[ $key ] ?? 0 ) );
						break;
					case 'decimal':
						$out[ $key ] = (float) ( $in[ $key ] ?? 0 );
						break;
					case 'textarea':
						$out[ $key ] = sanitize_textarea_field( $in[ $key ] ?? '' );
						break;
					default:
						$out[ $key ] = sanitize_text_field( $in[ $key ] ?? '' );
				}
			}
		}
		$out['crews'] = max( 1, $out['crews'] );
		update_option( 'sheerline_settings', $out );
		wp_safe_redirect( admin_url( 'edit.php?post_type=sl_request&page=sl-settings&saved=1' ) );
		exit;
	}
);

add_action(
	'admin_post_sl_seed',
	static function () {
		check_admin_referer( 'sl_seed' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'sheerline-core' ) );
		}
		sheerline_seed_demo();
		wp_safe_redirect( admin_url( 'edit.php?post_type=sl_request&page=sl-settings&seeded=1' ) );
		exit;
	}
);
