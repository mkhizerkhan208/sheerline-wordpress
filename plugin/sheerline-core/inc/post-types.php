<?php
/**
 * Post types: services (public), testimonials, service areas, quote/booking requests (private).
 * Everything is edited in wp-admin with plain meta boxes; all of it is also exposed in REST.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'sheerline_register_post_types' );

function sheerline_register_post_types(): void {
	$parent = 'edit.php?post_type=sl_request';

	register_post_type(
		'sl_request',
		array(
			'labels'          => array(
				'name'               => __( 'Requests', 'sheerline-core' ),
				'singular_name'      => __( 'Request', 'sheerline-core' ),
				'menu_name'          => __( 'Sheerline', 'sheerline-core' ),
				'all_items'          => __( 'Requests', 'sheerline-core' ),
				'add_new'            => __( 'Add phone request', 'sheerline-core' ),
				'add_new_item'       => __( 'Add phone request', 'sheerline-core' ),
				'edit_item'          => __( 'Request', 'sheerline-core' ),
				'search_items'       => __( 'Search requests', 'sheerline-core' ),
				'not_found'          => __( 'No requests yet.', 'sheerline-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 25,
			'menu_icon'       => 'dashicons-admin-home',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);

	register_post_type(
		'sl_service',
		array(
			'labels'        => array(
				'name'          => __( 'Services', 'sheerline-core' ),
				'singular_name' => __( 'Service', 'sheerline-core' ),
				'add_new_item'  => __( 'Add service', 'sheerline-core' ),
				'edit_item'     => __( 'Edit service', 'sheerline-core' ),
				'all_items'     => __( 'Services', 'sheerline-core' ),
			),
			'public'        => true,
			'show_in_menu'  => $parent,
			'show_in_rest'  => true,
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'services', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
			'menu_icon'     => 'dashicons-admin-tools',
		)
	);

	register_post_type(
		'sl_testimonial',
		array(
			'labels'       => array(
				'name'          => __( 'Testimonials', 'sheerline-core' ),
				'singular_name' => __( 'Testimonial', 'sheerline-core' ),
				'add_new_item'  => __( 'Add testimonial', 'sheerline-core' ),
				'edit_item'     => __( 'Edit testimonial', 'sheerline-core' ),
				'all_items'     => __( 'Testimonials', 'sheerline-core' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => $parent,
			'show_in_rest' => true,
			'supports'     => array( 'title', 'editor', 'page-attributes' ),
		)
	);

	register_post_type(
		'sl_area',
		array(
			'labels'       => array(
				'name'          => __( 'Service areas', 'sheerline-core' ),
				'singular_name' => __( 'Service area', 'sheerline-core' ),
				'add_new_item'  => __( 'Add service area', 'sheerline-core' ),
				'edit_item'     => __( 'Edit service area', 'sheerline-core' ),
				'all_items'     => __( 'Service areas', 'sheerline-core' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => $parent,
			'show_in_rest' => true,
			'supports'     => array( 'title', 'excerpt', 'page-attributes' ),
		)
	);

	foreach ( sheerline_meta_schema() as $type => $fields ) {
		foreach ( $fields as $key => $f ) {
			register_post_meta(
				$type,
				'_sl_' . $key,
				array(
					'type'          => 'number' === $f['type'] ? 'number' : ( 'bool' === $f['type'] ? 'boolean' : 'string' ),
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
}

/** Field definitions for the meta boxes (type, label, help). */
function sheerline_meta_schema(): array {
	return array(
		'sl_service'     => array(
			'tagline'     => array( 'type' => 'text', 'label' => 'Tagline', 'help' => 'One short line under the title.' ),
			'icon'        => array( 'type' => 'select', 'label' => 'Icon', 'options' => array( 'glass' => 'Window glass', 'jet' => 'Pressure jet', 'house' => 'House', 'gutter' => 'Gutter', 'roof' => 'Roof', 'deck' => 'Deck', 'store' => 'Storefront', 'drop' => 'Water drop' ) ),
			'price_from'  => array( 'type' => 'number', 'label' => 'Minimum price ($)', 'help' => 'The least this service costs.' ),
			'rate'        => array( 'type' => 'number', 'label' => 'Rate per unit ($)', 'step' => '0.01' ),
			'unit'        => array( 'type' => 'text', 'label' => 'Unit', 'help' => 'e.g. windows, sq ft, linear ft' ),
			'default_qty' => array( 'type' => 'number', 'label' => 'Typical quantity' ),
			'min_qty'     => array( 'type' => 'number', 'label' => 'Min quantity' ),
			'max_qty'     => array( 'type' => 'number', 'label' => 'Max quantity' ),
			'step'        => array( 'type' => 'number', 'label' => 'Slider step' ),
			'story'       => array( 'type' => 'bool', 'label' => 'Price rises with storeys', 'help' => 'For ladder work: windows, gutters, siding, roofs.' ),
			'duration'    => array( 'type' => 'text', 'label' => 'Typical time on site', 'help' => 'e.g. 2–3 hours' ),
			'includes'    => array( 'type' => 'textarea', 'label' => 'What’s included', 'help' => 'One item per line.' ),
		),
		'sl_testimonial' => array(
			'name'    => array( 'type' => 'text', 'label' => 'Customer name' ),
			'town'    => array( 'type' => 'text', 'label' => 'Town' ),
			'service' => array( 'type' => 'text', 'label' => 'Service' ),
			'rating'  => array( 'type' => 'number', 'label' => 'Rating (1–5)' ),
		),
		'sl_area'        => array(
			'zips'     => array( 'type' => 'text', 'label' => 'ZIP codes', 'help' => 'Comma separated.' ),
			'lat'      => array( 'type' => 'number', 'label' => 'Latitude', 'step' => '0.0001' ),
			'lng'      => array( 'type' => 'number', 'label' => 'Longitude', 'step' => '0.0001' ),
			'radius'   => array( 'type' => 'number', 'label' => 'Map radius (miles)', 'step' => '0.1' ),
			'eta'      => array( 'type' => 'text', 'label' => 'Typical lead time', 'help' => 'e.g. Next-day crews' ),
			'extended' => array( 'type' => 'bool', 'label' => 'Extended area (adds trip fee)' ),
		),
	);
}

add_action(
	'add_meta_boxes',
	static function () {
		$titles = array(
			'sl_service'     => __( 'Pricing & details', 'sheerline-core' ),
			'sl_testimonial' => __( 'Customer', 'sheerline-core' ),
			'sl_area'        => __( 'Coverage', 'sheerline-core' ),
		);
		foreach ( $titles as $type => $title ) {
			add_meta_box( 'sl_meta_' . $type, $title, 'sheerline_meta_box', $type, 'normal', 'high' );
		}
	}
);

function sheerline_meta_box( WP_Post $post ): void {
	$schema = sheerline_meta_schema()[ $post->post_type ] ?? array();
	wp_nonce_field( 'sl_meta', 'sl_meta_nonce' );
	echo '<div class="sl-fields">';
	foreach ( $schema as $key => $f ) {
		$val  = get_post_meta( $post->ID, '_sl_' . $key, true );
		$name = 'sl_meta[' . $key . ']';
		$id   = 'sl_' . $key;
		echo '<p class="sl-field sl-field--' . esc_attr( $f['type'] ) . '">';
		if ( 'bool' === $f['type'] ) {
			printf( '<label><input type="checkbox" name="%s" value="1" %s> %s</label>', esc_attr( $name ), checked( (bool) $val, true, false ), esc_html( $f['label'] ) );
		} else {
			printf( '<label for="%s"><strong>%s</strong></label><br>', esc_attr( $id ), esc_html( $f['label'] ) );
			if ( 'textarea' === $f['type'] ) {
				printf( '<textarea id="%s" name="%s" rows="6" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $val ) );
			} elseif ( 'select' === $f['type'] ) {
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $f['options'] as $ok => $ol ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $ok ), selected( $val, $ok, false ), esc_html( $ol ) );
				}
				echo '</select>';
			} else {
				printf(
					'<input type="%s" id="%s" name="%s" value="%s" class="%s" %s>',
					'number' === $f['type'] ? 'number' : 'text',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $val ),
					'number' === $f['type'] ? 'small-text' : 'regular-text',
					'number' === $f['type'] ? 'step="' . esc_attr( $f['step'] ?? '1' ) . '"' : ''
				);
			}
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<br><span class="description">' . esc_html( $f['help'] ) . '</span>';
		}
		echo '</p>';
	}
	echo '</div>';
}

add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ) {
		$schema = sheerline_meta_schema()[ $post->post_type ] ?? null;
		if ( ! $schema || ! isset( $_POST['sl_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sl_meta_nonce'] ), 'sl_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['sl_meta'] ) ? (array) wp_unslash( $_POST['sl_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $schema as $key => $f ) {
			$v = $in[ $key ] ?? '';
			switch ( $f['type'] ) {
				case 'bool':
					$v = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$v = '' === $v ? '' : (float) $v;
					break;
				case 'textarea':
					$v = sanitize_textarea_field( $v );
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			update_post_meta( $post_id, '_sl_' . $key, $v );
		}
	},
	10,
	2
);

/* List-table columns for services, testimonials and areas. */
add_filter(
	'manage_sl_service_posts_columns',
	static function ( array $c ): array {
		return array( 'cb' => $c['cb'], 'sl_thumb' => '', 'title' => $c['title'], 'sl_price' => __( 'Pricing', 'sheerline-core' ), 'sl_time' => __( 'On site', 'sheerline-core' ), 'menu_order' => __( 'Order', 'sheerline-core' ) );
	}
);
add_action(
	'manage_sl_service_posts_custom_column',
	static function ( string $col, int $id ) {
		if ( 'sl_thumb' === $col ) {
			echo get_the_post_thumbnail( $id, array( 56, 56 ), array( 'style' => 'width:56px;height:56px;object-fit:cover;border-radius:6px' ) );
		} elseif ( 'sl_price' === $col ) {
			$d = sheerline_service_data( get_post( $id ) );
			echo esc_html( sprintf( 'from %s · %s / %s', sheerline_money( $d['from'] ), sheerline_money( $d['rate'] ), rtrim( $d['unit'], 's' ) ) );
		} elseif ( 'sl_time' === $col ) {
			echo esc_html( (string) get_post_meta( $id, '_sl_duration', true ) );
		} elseif ( 'menu_order' === $col ) {
			echo (int) get_post_field( 'menu_order', $id );
		}
	},
	10,
	2
);
add_filter(
	'manage_sl_testimonial_posts_columns',
	static fn( array $c ) => array( 'cb' => $c['cb'], 'title' => $c['title'], 'sl_who' => __( 'Customer', 'sheerline-core' ), 'sl_rating' => __( 'Rating', 'sheerline-core' ) )
);
add_action(
	'manage_sl_testimonial_posts_custom_column',
	static function ( string $col, int $id ) {
		if ( 'sl_who' === $col ) {
			echo esc_html( get_post_meta( $id, '_sl_name', true ) . ' · ' . get_post_meta( $id, '_sl_town', true ) . ' · ' . get_post_meta( $id, '_sl_service', true ) );
		} elseif ( 'sl_rating' === $col ) {
			echo esc_html( str_repeat( '★', (int) get_post_meta( $id, '_sl_rating', true ) ) );
		}
	},
	10,
	2
);
add_filter(
	'manage_sl_area_posts_columns',
	static fn( array $c ) => array( 'cb' => $c['cb'], 'title' => $c['title'], 'sl_zips' => __( 'ZIP codes', 'sheerline-core' ), 'sl_type' => __( 'Coverage', 'sheerline-core' ) )
);
add_action(
	'manage_sl_area_posts_custom_column',
	static function ( string $col, int $id ) {
		if ( 'sl_zips' === $col ) {
			echo esc_html( (string) get_post_meta( $id, '_sl_zips', true ) );
		} elseif ( 'sl_type' === $col ) {
			echo get_post_meta( $id, '_sl_extended', true ) ? esc_html__( 'Extended (trip fee)', 'sheerline-core' ) : esc_html__( 'Core area', 'sheerline-core' );
			$eta = (string) get_post_meta( $id, '_sl_eta', true );
			echo $eta ? ' · ' . esc_html( $eta ) : '';
		}
	},
	10,
	2
);

/* Services list sorted by display order in admin. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() && $q->is_main_query() && in_array( $q->get( 'post_type' ), array( 'sl_service', 'sl_area', 'sl_testimonial' ), true ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		}
	}
);
