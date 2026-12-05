<?php
/**
 * Instant estimate & booking request: services → property → arrival window → details,
 * with a live estimate beside it (the server recomputes it on submit).
 * Deep links: /quote/?service=window-cleaning preselects a service.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a    = $attributes;
$svcs = sheerline_services();
$s    = sheerline_settings();
$pre  = isset( $_GET['service'] ) ? sanitize_title( wp_unslash( $_GET['service'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$data = array(
	'services' => array_map( static fn( $x ) => array_intersect_key( $x, array_flip( array( 'id', 'slug', 'title', 'tagline', 'icon', 'from', 'rate', 'unit', 'qty', 'min', 'max', 'step', 'story', 'image' ) ) ), $svcs ),
	'pre'      => $pre,
);
?>
<section <?php echo sheerline_wrapper( 'sl-quote' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-sl-quote="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
	<header class="sl-quote__head">
		<p class="sl-eyebrow"><?php esc_html_e( 'Instant estimate', 'sheerline-core' ); ?></p>
		<h2 class="sl-quote__title"><?php echo sheerline_split_heading( $a['heading'] ); // phpcs:ignore ?></h2>
		<p class="sl-quote__intro"><?php echo esc_html( $a['text'] ); ?></p>
	</header>

	<ol class="sl-quote__steps" aria-label="<?php esc_attr_e( 'Steps', 'sheerline-core' ); ?>">
		<li class="is-on" data-step-tab="1"><span>1</span><?php esc_html_e( 'Services', 'sheerline-core' ); ?></li>
		<li data-step-tab="2"><span>2</span><?php esc_html_e( 'Your home', 'sheerline-core' ); ?></li>
		<li data-step-tab="3"><span>3</span><?php esc_html_e( 'Arrival', 'sheerline-core' ); ?></li>
		<li data-step-tab="4"><span>4</span><?php esc_html_e( 'Details', 'sheerline-core' ); ?></li>
	</ol>

	<div class="sl-quote__body">
		<form class="sl-quote__form" novalidate>
			<input type="text" name="company_website" class="sl-hp" tabindex="-1" autocomplete="off" aria-hidden="true">

			<fieldset class="sl-qstep is-on" data-step="1">
				<legend><?php esc_html_e( 'What needs cleaning?', 'sheerline-core' ); ?></legend>
				<div class="sl-qsvcs">
					<?php foreach ( $svcs as $x ) : ?>
						<div class="sl-qsvc" data-svc="<?php echo (int) $x['id']; ?>">
							<label class="sl-qsvc__pick">
								<input type="checkbox" name="svc" value="<?php echo (int) $x['id']; ?>" <?php checked( $pre, $x['slug'] ); ?>>
								<span class="sl-qsvc__ico"><?php echo sheerline_icon( $x['icon'] ); // phpcs:ignore ?></span>
								<span class="sl-qsvc__txt"><strong><?php echo esc_html( $x['title'] ); ?></strong><small><?php echo esc_html( sprintf( __( 'from %s', 'sheerline-core' ), sheerline_money( $x['from'] ) ) ); ?></small></span>
								<span class="sl-qsvc__check" aria-hidden="true"></span>
							</label>
							<div class="sl-qsvc__qty">
								<label>
									<span><?php esc_html_e( 'About', 'sheerline-core' ); ?> <output><?php echo esc_html( number_format( $x['qty'] ) ); ?></output> <?php echo esc_html( $x['unit'] ); ?></span>
									<input type="range" min="<?php echo (int) $x['min']; ?>" max="<?php echo (int) $x['max']; ?>" step="<?php echo (int) max( 1, $x['step'] ); ?>" value="<?php echo (int) $x['qty']; ?>" aria-label="<?php echo esc_attr( sprintf( __( '%1$s: number of %2$s', 'sheerline-core' ), $x['title'], $x['unit'] ) ); ?>">
								</label>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="sl-err" data-err="services"></p>
			</fieldset>

			<fieldset class="sl-qstep" data-step="2" hidden>
				<legend><?php esc_html_e( 'Where, and how tall?', 'sheerline-core' ); ?></legend>
				<div class="sl-fgrid">
					<label class="sl-f sl-f--zip"><span><?php esc_html_e( 'ZIP code', 'sheerline-core' ); ?></span><input name="zip" inputmode="numeric" maxlength="5" autocomplete="postal-code" required><em class="sl-f__note" data-zip-note></em><b class="sl-err" data-err="zip"></b></label>
					<label class="sl-f sl-f--wide"><span><?php esc_html_e( 'Street address', 'sheerline-core' ); ?></span><input name="address" autocomplete="street-address" required><b class="sl-err" data-err="address"></b></label>
				</div>
				<div class="sl-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Storeys', 'sheerline-core' ); ?>">
					<span class="sl-seg__label"><?php esc_html_e( 'Storeys', 'sheerline-core' ); ?></span>
					<?php foreach ( array( 1, 2, 3 ) as $n ) : ?>
						<label><input type="radio" name="stories" value="<?php echo (int) $n; ?>" <?php checked( 1, $n ); ?>><span><?php echo (int) $n; ?></span></label>
					<?php endforeach; ?>
				</div>
				<div class="sl-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Property', 'sheerline-core' ); ?>">
					<span class="sl-seg__label"><?php esc_html_e( 'Property', 'sheerline-core' ); ?></span>
					<label><input type="radio" name="property" value="house" checked><span><?php esc_html_e( 'Home', 'sheerline-core' ); ?></span></label>
					<label><input type="radio" name="property" value="business"><span><?php esc_html_e( 'Business', 'sheerline-core' ); ?></span></label>
				</div>
			</fieldset>

			<fieldset class="sl-qstep" data-step="3" hidden>
				<legend><?php esc_html_e( 'Pick a day and an arrival window', 'sheerline-core' ); ?></legend>
				<div class="sl-cal" data-cal>
					<div class="sl-cal__nav"><button type="button" data-cal-prev aria-label="<?php esc_attr_e( 'Previous month', 'sheerline-core' ); ?>">←</button><strong data-cal-title></strong><button type="button" data-cal-next aria-label="<?php esc_attr_e( 'Next month', 'sheerline-core' ); ?>">→</button></div>
					<div class="sl-cal__dow" aria-hidden="true"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>
					<div class="sl-cal__grid" role="grid" data-cal-grid></div>
					<div class="sl-cal__key"><span class="k-open"><?php esc_html_e( 'Available', 'sheerline-core' ); ?></span><span class="k-few"><?php esc_html_e( 'Few windows left', 'sheerline-core' ); ?></span><span class="k-full"><?php esc_html_e( 'Fully booked', 'sheerline-core' ); ?></span></div>
				</div>
				<div class="sl-wins" data-wins role="radiogroup" aria-label="<?php esc_attr_e( 'Arrival window', 'sheerline-core' ); ?>"><p class="sl-wins__empty"><?php esc_html_e( 'Choose a day to see arrival windows.', 'sheerline-core' ); ?></p></div>
				<p class="sl-err" data-err="date"></p><p class="sl-err" data-err="window"></p>
			</fieldset>

			<fieldset class="sl-qstep" data-step="4" hidden>
				<legend><?php esc_html_e( 'Who should we confirm with?', 'sheerline-core' ); ?></legend>
				<div class="sl-fgrid">
					<label class="sl-f"><span><?php esc_html_e( 'Name', 'sheerline-core' ); ?></span><input name="name" autocomplete="name" required><b class="sl-err" data-err="name"></b></label>
					<label class="sl-f"><span><?php esc_html_e( 'Mobile', 'sheerline-core' ); ?></span><input name="phone" type="tel" autocomplete="tel" required><b class="sl-err" data-err="phone"></b></label>
					<label class="sl-f sl-f--wide"><span><?php esc_html_e( 'Email', 'sheerline-core' ); ?></span><input name="email" type="email" autocomplete="email" required><b class="sl-err" data-err="email"></b></label>
					<label class="sl-f sl-f--wide"><span><?php esc_html_e( 'Anything we should know?', 'sheerline-core' ); ?></span><textarea name="notes" rows="3" placeholder="<?php esc_attr_e( 'Gate code, dog in the yard, skylights, hard-water stains…', 'sheerline-core' ); ?>"></textarea></label>
				</div>
				<div class="sl-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Confirm by', 'sheerline-core' ); ?>">
					<span class="sl-seg__label"><?php esc_html_e( 'Confirm by', 'sheerline-core' ); ?></span>
					<label><input type="radio" name="contact" value="text" checked><span><?php esc_html_e( 'Text', 'sheerline-core' ); ?></span></label>
					<label><input type="radio" name="contact" value="call"><span><?php esc_html_e( 'Call', 'sheerline-core' ); ?></span></label>
					<label><input type="radio" name="contact" value="email"><span><?php esc_html_e( 'Email', 'sheerline-core' ); ?></span></label>
				</div>
			</fieldset>

			<p class="sl-err sl-err--form" data-err="form" role="alert"></p>
			<div class="sl-quote__nav">
				<button type="button" class="sl-btn sl-btn--ghost" data-back hidden><span><?php esc_html_e( 'Back', 'sheerline-core' ); ?></span></button>
				<button type="button" class="sl-btn sl-btn--solid" data-next><span><?php esc_html_e( 'Continue', 'sheerline-core' ); ?></span></button>
				<button type="submit" class="sl-btn sl-btn--solid" data-submit hidden><span><?php esc_html_e( 'Request this visit', 'sheerline-core' ); ?></span></button>
			</div>
		</form>

		<aside class="sl-est" aria-live="polite">
			<p class="sl-est__label"><?php esc_html_e( 'Your estimate', 'sheerline-core' ); ?></p>
			<p class="sl-est__range"><span data-est-low>$0</span><i>–</i><span data-est-high>$0</span></p>
			<ul class="sl-est__lines" data-est-lines><li class="is-empty"><?php esc_html_e( 'Choose a service to see a price.', 'sheerline-core' ); ?></li></ul>
			<dl class="sl-est__meta">
				<div data-est-discount hidden><dt><?php echo esc_html( sprintf( __( 'Bundle (%d+ services)', 'sheerline-core' ), (int) $s['bundle_min'] ) ); ?></dt><dd></dd></div>
				<div data-est-trip hidden><dt><?php esc_html_e( 'Extended-area trip fee', 'sheerline-core' ); ?></dt><dd></dd></div>
				<div data-est-when hidden><dt><?php esc_html_e( 'Arrival', 'sheerline-core' ); ?></dt><dd></dd></div>
			</dl>
			<p class="sl-est__fine"><?php echo esc_html( sprintf( __( 'Range is ±%d%%. The crew lead confirms the final price at your door before starting. Minimum visit %s.', 'sheerline-core' ), (int) $s['range_pct'], sheerline_money( $s['min_job'] ) ) ); ?></p>
		</aside>
	</div>

	<div class="sl-quote__done" hidden tabindex="-1">
		<div class="sl-quote__tick" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M15 27l7 7 15-16" fill="none" stroke="currentColor" stroke-width="2"/></svg></div>
		<p class="sl-eyebrow"><?php esc_html_e( 'Request received', 'sheerline-core' ); ?></p>
		<h3 class="sl-quote__done-title" data-done-title></h3>
		<p data-done-text></p>
		<p class="sl-quote__code"><?php esc_html_e( 'Reference', 'sheerline-core' ); ?> <strong data-done-code></strong></p>
		<p class="sl-quote__done-actions"><a class="sl-btn sl-btn--ghost" data-ics download="sheerline-visit.ics" href="#"><span><?php esc_html_e( 'Add to calendar', 'sheerline-core' ); ?></span></a> <a class="sl-btn sl-btn--ghost" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $s['phone'] ) ); ?>"><span><?php echo esc_html( $s['phone'] ); ?></span></a></p>
	</div>
</section>
