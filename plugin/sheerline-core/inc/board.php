<?php
/**
 * Jobs board: a 14-day strip and a day view with every arrival window as a column,
 * crew load per window and inline status changes.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=sl_request', __( 'Jobs board', 'sheerline-core' ), __( 'Jobs board', 'sheerline-core' ), 'edit_posts', 'sl-board', 'sheerline_board_page', 0 );
	},
	15
);

function sheerline_board_page(): void {
	$tz    = wp_timezone();
	$today = sheerline_now()->setTime( 0, 0 );
	$day   = isset( $_GET['day'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['day'] ) ) ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', sanitize_text_field( wp_unslash( $_GET['day'] ) ), $tz ) : $today; // phpcs:ignore WordPress.Security.NonceVerification
	$start = $today->modify( '-1 day' );
	$end   = $start->modify( '+13 day' );
	$crews = max( 1, (int) sheerline_opt( 'crews' ) );
	$wins  = sheerline_windows();
	$cap   = $crews * max( 1, count( $wins ) );
	$all   = sheerline_counts_between( $start->format( 'Y-m-d' ), $end->format( 'Y-m-d' ) );
	$date  = $day->format( 'Y-m-d' );
	$base  = admin_url( 'edit.php?post_type=sl_request&page=sl-board' );

	$ids  = get_posts(
		array(
			'post_type'      => 'sl_request',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array( array( 'key' => '_sl_date', 'value' => $date ) ),
			'orderby'        => 'date',
			'order'          => 'ASC',
			'fields'         => 'ids',
		)
	);
	$jobs = array();
	$val  = 0;
	foreach ( $ids as $id ) {
		$w            = (string) get_post_meta( $id, '_sl_window', true );
		$jobs[ $w ][] = $id;
		if ( in_array( get_post_meta( $id, '_sl_status', true ), sheerline_active_statuses(), true ) || 'completed' === get_post_meta( $id, '_sl_status', true ) ) {
			$val += (float) ( get_post_meta( $id, '_sl_quote', true ) ?: get_post_meta( $id, '_sl_total', true ) );
		}
	}
	$booked = array_sum( $all[ $date ] ?? array() );
	?>
	<div class="wrap sl-wrap sl-board">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Jobs board', 'sheerline-core' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( admin_url( 'edit.php?post_type=sl_request&page=sl-phone' ) ); ?>"><?php esc_html_e( 'New phone request', 'sheerline-core' ); ?></a>
		<hr class="wp-header-end">

		<div class="sl-strip" role="list">
			<?php
			for ( $d = $start; $d <= $end; $d = $d->modify( '+1 day' ) ) :
				$k      = $d->format( 'Y-m-d' );
				$n      = array_sum( $all[ $k ] ?? array() );
				$closed = 'closed' === sheerline_date_reason( $k ) && ! $n;
				$pct    = $closed ? 0 : min( 100, round( $n / $cap * 100 ) );
				?>
				<a role="listitem" class="sl-strip__day<?php echo $k === $date ? ' is-current' : ''; ?><?php echo $closed ? ' is-closed' : ''; ?><?php echo $k === $today->format( 'Y-m-d' ) ? ' is-today' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'day', $k, $base ) ); ?>">
					<span class="sl-strip__dow"><?php echo esc_html( wp_date( 'D', $d->getTimestamp() ) ); ?></span>
					<span class="sl-strip__num"><?php echo esc_html( $d->format( 'j' ) ); ?></span>
					<span class="sl-strip__bar"><i style="width:<?php echo (int) $pct; ?>%"></i></span>
					<span class="sl-strip__n"><?php echo $closed ? esc_html__( 'Closed', 'sheerline-core' ) : esc_html( sprintf( '%d/%d', $n, $cap ) ); ?></span>
				</a>
			<?php endfor; ?>
		</div>

		<div class="sl-kpis sl-kpis--board">
			<div><span><?php echo esc_html( wp_date( 'l, F j', $day->getTimestamp() ) ); ?></span><?php esc_html_e( 'Day', 'sheerline-core' ); ?></div>
			<div><span><?php echo (int) $booked; ?> / <?php echo (int) $cap; ?></span><?php esc_html_e( 'Crew slots taken', 'sheerline-core' ); ?></div>
			<div><span><?php echo esc_html( sheerline_money( $val ) ); ?></span><?php esc_html_e( 'Day value', 'sheerline-core' ); ?></div>
			<div><span><?php echo (int) $crews; ?></span><?php esc_html_e( 'Crews on shift', 'sheerline-core' ); ?></div>
		</div>

		<div class="sl-cols" style="--cols:<?php echo count( $wins ); ?>">
			<?php foreach ( $wins as $w ) : ?>
				<?php $list = $jobs[ $w['id'] ] ?? array(); $used = (int) ( $all[ $date ][ $w['id'] ] ?? 0 ); ?>
				<section class="sl-col">
					<header><strong><?php echo esc_html( $w['label'] ); ?></strong><span class="sl-load"><?php for ( $i = 0; $i < $crews; $i++ ) : ?><i class="<?php echo $i < $used ? 'on' : ''; ?>"></i><?php endfor; ?></span></header>
					<?php if ( ! $list ) : ?>
						<p class="sl-empty"><?php esc_html_e( 'No jobs', 'sheerline-core' ); ?></p>
					<?php endif; ?>
					<?php
					foreach ( $list as $id ) :
						$m     = static fn( $k ) => get_post_meta( $id, '_sl_' . $k, true );
						$items = json_decode( (string) $m( 'items' ), true ) ?: array();
						?>
						<article class="sl-job sl-job--<?php echo esc_attr( $m( 'status' ) ); ?>">
							<a class="sl-job__name" href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( $m( 'name' ) ); ?></a>
							<?php if ( ! $m( 'seen' ) ) : ?><span class="sl-new"><?php esc_html_e( 'New', 'sheerline-core' ); ?></span><?php endif; ?>
							<div class="sl-job__addr"><?php echo esc_html( $m( 'address' ) . ' · ' . $m( 'area' ) ); ?></div>
							<ul class="sl-job__svc"><?php foreach ( $items as $i ) : ?><li><?php echo esc_html( $i['title'] ); ?></li><?php endforeach; ?></ul>
							<div class="sl-job__foot">
								<span><?php echo esc_html( sheerline_money( $m( 'quote' ) ?: $m( 'total' ) ) ); ?></span>
								<select data-sl-job="<?php echo (int) $id; ?>" aria-label="<?php esc_attr_e( 'Status', 'sheerline-core' ); ?>">
									<?php foreach ( sheerline_statuses() as $k => $l ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'status' ), $k ); ?>><?php echo esc_html( $l ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</article>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
