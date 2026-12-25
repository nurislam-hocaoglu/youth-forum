<?php
/**
 * Search engines and link previews. Nothing here shows on the page: it only adds to <head>
 * (canonical address, Open Graph / X card, icons, structured data) and tidies the sitemap.
 * Every value comes from Forum Ayarları, so the tags follow when the texts or dates change there.
 */

defined( 'ABSPATH' ) || exit;

/** Absolute URL of the link-preview picture (Forum Ayarları → Genel → Paylaşım görseli). */
function yf_share_image() {
	$img = yf_ready() ? yf_img( yf( 'share_image' ) ) : null;
	return $img ? $img : [ get_theme_file_uri( 'assets/share.jpg' ), 1200, 630 ];
}

/** "Esentepe, Pamuk Sk. No:3\n34870 Kartal / İstanbul" → schema.org PostalAddress. */
function yf_seo_address() {
	$lines   = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) yf( 'location_address' ) ) ) ) );
	$address = [ '@type' => 'PostalAddress', 'addressCountry' => 'TR' ];
	if ( isset( $lines[0] ) ) {
		$address['streetAddress'] = $lines[0];
	}
	if ( isset( $lines[1] ) && preg_match( '/^(\d{5})\s+(.+?)\s*\/\s*(.+)$/u', $lines[1], $m ) ) {
		$address['postalCode']      = $m[1];
		$address['addressLocality'] = $m[2];
		$address['addressRegion']   = $m[3];
	} elseif ( isset( $lines[1] ) ) {
		$address['addressLocality'] = $lines[1];
	}
	return $address;
}

/** ISO 8601 date-time of the start, from the event settings. */
function yf_seo_start() {
	$day    = yf( 'event_start_date' );
	$time   = yf( 'event_start_time' );
	$offset = yf( 'event_utc_offset' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
		return '';
	}
	return $day . ( preg_match( '/^\d{2}:\d{2}$/', $time ) ? 'T' . $time . ':00' . ( preg_match( '/^[+-]\d{2}:\d{2}$/', $offset ) ? $offset : '+03:00' ) : '' );
}

add_action( 'wp_head', function () {
	if ( ! is_front_page() || ! yf_ready() ) {
		return;
	}
	$url   = home_url( '/' );
	$name  = get_bloginfo( 'name' );
	$title = wp_get_document_title();
	$desc  = yf( 'meta_description' );
	$img   = yf_share_image();
	$icon  = get_theme_file_uri( 'assets/icon-512.png' );

	echo "\n" . '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	// Google Search Console: proves the site is ours; the ownership lapses if this tag is removed
	echo '<meta name="google-site-verification" content="po6rU5oEo9-DsfUm61QXWXrXy2mtKzUrZqzGezmZy3k">' . "\n";
	$meta = [
		'og:type'             => 'website',
		'og:site_name'        => $name,
		'og:locale'           => 'en_US',
		'og:url'              => $url,
		'og:title'            => $title,
		'og:description'      => $desc,
		'og:image'            => $img[0],
		'og:image:width'      => $img[1],
		'og:image:height'     => $img[2],
		'og:image:alt'        => $name,
		'twitter:card'        => 'summary_large_image',
		'twitter:title'       => $title,
		'twitter:description' => $desc,
		'twitter:image'       => $img[0],
	];
	foreach ( $meta as $key => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$attr = 0 === strpos( $key, 'twitter:' ) ? 'name' : 'property';
		printf( '<meta %s="%s" content="%s">' . "\n", $attr, esc_attr( $key ), esc_attr( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr is one of two fixed words
	}

	$org = [
		'@type' => 'Organization',
		'@id'   => $url . '#organization',
		'name'  => $name,
		'url'   => $url,
		'logo'  => $icon,
	];
	if ( is_email( yf( 'nav_email' ) ) ) {
		$org['email'] = yf( 'nav_email' );
	}
	if ( yf( 'instagram_url' ) ) {
		$org['sameAs'] = [ yf( 'instagram_url' ) ];
	}
	$graph = [
		$org,
		[
			'@type'      => 'WebSite',
			'@id'        => $url . '#website',
			'name'       => $name,
			'url'        => $url,
			'inLanguage' => 'en',
			'publisher'  => [ '@id' => $url . '#organization' ],
		],
	];
	$start = yf_seo_start();
	if ( $start ) {
		$event = [
			'@type'               => 'Event',
			'name'                => yf( 'doc_title' ) ? yf( 'doc_title' ) : $name,
			'description'         => $desc,
			'url'                 => $url,
			'image'               => [ $img[0] ],
			'startDate'           => $start,
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'organizer'           => [ '@id' => $url . '#organization' ],
			'location'            => [
				'@type'   => 'Place',
				'name'    => yf( 'location_name' ),
				'address' => yf_seo_address(),
			],
		];
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', yf( 'event_end_date' ) ) ) {
			$event['endDate'] = yf( 'event_end_date' );
		}
		$graph[] = $event;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( [ '@context' => 'https://schema.org', '@graph' => $graph ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
}, 5 );

/* ---------- icons ---------- */

// Unless a Site Icon is chosen in WordPress, the emblem in its own colours on white is the icon (32 px: the eagle alone): WordPress
// then prints the icon tags itself (32, 192, 180 for Apple) and /favicon.ico leads to it, not to the WordPress logo.
add_filter( 'get_site_icon_url', function ( $url, $size ) {
	if ( (int) get_option( 'site_icon' ) ) {
		return $url;
	}
	// ?v= changes with the picture, so browsers do not keep showing an older icon
	return get_theme_file_uri( $size <= 32 ? 'assets/icon-32.png' : ( $size <= 192 ? 'assets/icon-192.png' : 'assets/icon-512.png' ) ) . '?v=2';
}, 10, 2 );

/* ---------- sitemap: the site is one page, so the sitemap lists only the home page ---------- */

add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'posts' === $name ? $provider : false; // no user or category lists (they would also reveal user names)
}, 10, 2 );

// WordPress lists the home page in the pages sitemap (also when the front page shows latest posts).
add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	return array_intersect_key( $types, [ 'page' => 1 ] );
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args ) {
	$front            = (int) get_option( 'page_on_front' );
	$args['post__in'] = ( 'page' === get_option( 'show_on_front' ) && $front ) ? [ $front ] : [ 0 ]; // other addresses only lead back home
	return $args;
} );

add_filter( 'wp_sitemaps_posts_pre_max_num_pages', function ( $max, $type ) {
	return 'page' === $type ? 1 : $max;
}, 10, 2 );
