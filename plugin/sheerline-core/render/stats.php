<?php
/**
 * Animated numbers.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo sheerline_wrapper( 'sl-stats' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php foreach ( (array) $attributes['items'] as $it ) : ?>
		<div class="sl-stat">
			<span class="sl-stat__num"><span data-count="<?php echo esc_attr( (string) (float) $it['value'] ); ?>"><?php echo esc_html( number_format( (float) $it['value'] ) ); ?></span><small><?php echo esc_html( $it['suffix'] ); ?></small></span>
			<span class="sl-stat__label"><?php echo esc_html( $it['label'] ); ?></span>
		</div>
	<?php endforeach; ?>
</div>
