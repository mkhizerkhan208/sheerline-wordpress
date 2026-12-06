<?php
/**
 * Structured data: HomeAndConstructionBusiness with service areas and an offer catalogue.
 * (No review markup: the demo testimonials are sample content.)
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	static function () {
		if ( ! is_front_page() && ! is_singular( 'sl_service' ) ) {
			return;
		}
		$s    = sheerline_settings();
		$data = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'HomeAndConstructionBusiness',
			'name'      => get_bloginfo( 'name' ),
			'url'       => home_url( '/' ),
			'telephone' => $s['phone'],
			'email'     => $s['email'],
			'image'     => sheerline_theme_img( 'hero-villa.webp' ),
			'priceRange'=> '$$',
			'address'   => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $s['address'],
				'addressLocality' => trim( explode( ',', $s['city'] )[0] ),
				'addressRegion'   => 'WA',
				'addressCountry'  => 'US',
			),
			'geo'       => array( '@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lng'] ),
			'areaServed'=> array_map( static fn( $a ) => array( '@type' => 'City', 'name' => $a['name'] ), sheerline_areas() ),
			'openingHoursSpecification' => array(
				array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => array_map( static fn( $d ) => sheerline_day_names()[ (int) $d ], (array) $s['open_days'] ),
					'opens'     => '07:30',
					'closes'    => '18:00',
				),
			),
			'hasOfferCatalog' => array(
				'@type'           => 'OfferCatalog',
				'name'            => 'Exterior cleaning services',
				'itemListElement' => array_map(
					static fn( $svc ) => array(
						'@type'         => 'Offer',
						'itemOffered'   => array( '@type' => 'Service', 'name' => $svc['title'], 'url' => $svc['url'] ),
						'priceSpecification' => array( '@type' => 'PriceSpecification', 'minPrice' => $svc['from'], 'priceCurrency' => 'USD' ),
					),
					sheerline_services()
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
);
