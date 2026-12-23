<?php
/**
 * Read helpers used by the templates.
 */

defined( 'ABSPATH' ) || exit;

/** Is the content plugin active? */
function yf_ready() {
	return function_exists( 'kyf_get' ) && function_exists( 'kyf_items' );
}

/** A text setting, with {count} and {date} filled in. */
function yf( $key ) {
	if ( ! yf_ready() ) {
		return '';
	}
	$value = (string) kyf_get( $key );
	if ( false !== strpos( $value, '{' ) ) {
		$value = strtr( $value, [ '{count}' => (string) yf_count(), '{date}' => yf_date_text() ] );
	}
	return $value;
}

/** A multi-line setting as a list of non-empty lines. */
function yf_lines( $key ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', yf( $key ) ) ), 'strlen' ) );
}

/** Items of a content type (see the plugin's kyf_items()). Cached per request. */
function yf_items( $type ) {
	static $cache = [];
	if ( ! yf_ready() ) {
		return [];
	}
	if ( ! isset( $cache[ $type ] ) ) {
		$cache[ $type ] = kyf_items( $type );
	}
	return $cache[ $type ];
}

function yf_count() {
	return count( yf_items( 'kyf_committee' ) );
}

/**
 * Image info for a setting or item value: an attachment ID, or a path to an original image
 * shipped with the theme (e.g. "assets/yf-emblem.png"). Returns [url, width, height] or null.
 */
function yf_img( $value ) {
	if ( is_numeric( $value ) && (int) $value > 0 ) {
		$src = wp_get_attachment_image_src( (int) $value, 'full' );
		return $src ? [ $src[0], (int) $src[1], (int) $src[2] ] : null;
	}
	if ( is_string( $value ) && '' !== $value ) {
		$path = get_theme_file_path( $value );
		if ( ! file_exists( $path ) ) {
			return null;
		}
		// Sizes written in the original index.html, so the markup stays identical.
		$original = [
			'assets/kartal-aihl-logo.png'          => [ 450, 335 ],
			'assets/kartal-egitim-vakfi-logo.png'  => [ 600, 321 ],
			'assets/ozkan-ozturk.jpg'              => [ 720, 900 ],
			'assets/ebru-izci.jpg'                 => [ 720, 900 ],
		];
		if ( preg_match( '#^assets/agenda-\d{2}\.webp$#', $value ) ) {
			$original[ $value ] = [ 760, 760 ]; // case illustrations are declared 760×760 in index.html
		}
		$size = isset( $original[ $value ] ) ? $original[ $value ] : @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- SVGs have no size
		// a lighter WebP copy of the same picture is served when the theme ships one
		$file = $value;
		$webp = preg_replace( '/\.(png|jpe?g)$/i', '.webp', $value );
		if ( $webp !== $value && file_exists( get_theme_file_path( $webp ) ) ) {
			$file = $webp;
		}
		return [ get_theme_file_uri( $file ), $size ? (int) $size[0] : 0, $size ? (int) $size[1] : 0, 'theme' ];
	}
	return null;
}

/**
 * Address of a lighter copy for small places (case logos): the theme's own -360 file, or for an
 * uploaded picture the smallest WordPress size that is still at least 360 px. Falls back to the
 * picture itself.
 */
function yf_img_small( $value, $img ) {
	if ( is_numeric( $value ) ) {
		$meta = wp_get_attachment_metadata( (int) $value );
		$best = null;
		$ratio = ! empty( $meta['height'] ) ? $meta['width'] / $meta['height'] : 0;
		foreach ( isset( $meta['sizes'] ) ? $meta['sizes'] : [] as $name => $size ) {
			$whole = $size['height'] && abs( $size['width'] / $size['height'] - $ratio ) < 0.02; // not a cropped size
			if ( $whole && max( $size['width'], $size['height'] ) >= 360 && ( ! $best || $size['width'] < $best[1] ) ) {
				$best = [ $name, $size['width'] ];
			}
		}
		$src = $best ? wp_get_attachment_image_src( (int) $value, $best[0] ) : null;
		return $src ? $src[0] : $img[0];
	}
	$small = preg_replace( '/\.webp$/', '-360.webp', (string) $value );
	return $small !== $value && file_exists( get_theme_file_path( $small ) ) ? get_theme_file_uri( $small ) : $img[0];
}

/** width/height attributes for an image, when known. */
function yf_img_size_attrs( $img, $fallback_w = 0, $fallback_h = 0 ) {
	// For an original image the template's own size wins (the emblem is 240×163 in the header, 240×162 in the footer).
	$original = isset( $img[3] ) && $fallback_w && $fallback_h;
	$w = $original ? $fallback_w : ( $img[1] ?: $fallback_w );
	$h = $original ? $fallback_h : ( $img[2] ?: $fallback_h );
	return $w && $h ? sprintf( ' width="%d" height="%d"', $w, $h ) : '';
}

/* ---------- event date ---------- */

function yf_event_dates() {
	$tz    = new DateTimeZone( preg_match( '/^[+-]\d{2}:\d{2}$/', yf( 'event_utc_offset' ) ) ? yf( 'event_utc_offset' ) : '+03:00' );
	$start = DateTime::createFromFormat( 'Y-m-d H:i', yf( 'event_start_date' ) . ' ' . yf( 'event_start_time' ), $tz );
	if ( ! $start ) {
		$start = DateTime::createFromFormat( 'Y-m-d H:i', yf( 'event_start_date' ) . ' 09:00', $tz );
	}
	$end = DateTime::createFromFormat( 'Y-m-d', yf( 'event_end_date' ), $tz );
	if ( $start && ( ! $end || $end < $start ) ) {
		$end = null;
	}
	return [ $start ?: null, $end ?: null ];
}

/** ISO date-time the countdown counts to, e.g. 2027-04-02T09:00:00+03:00. */
function yf_event_iso() {
	list( $start ) = yf_event_dates();
	return $start ? $start->format( 'c' ) : '';
}

/**
 * Date range in English, as on the original site: "2–4 April 2027".
 * With $html the two ends are wrapped in <time> elements.
 */
function yf_date_text( $html = false ) {
	static $busy = false;
	if ( $busy || ! yf_ready() ) {
		return '';
	}
	$busy     = true;
	$override = trim( (string) kyf_get( 'event_date_text' ) );
	list( $start, $end ) = yf_event_dates();
	$busy = false;

	if ( '' !== $override ) {
		return $html ? esc_html( $override ) : $override;
	}
	if ( ! $start ) {
		return '';
	}
	// PHP date names are always English, independent of the admin language.
	if ( ! $end || $end->format( 'Y-m-d' ) === $start->format( 'Y-m-d' ) ) {
		$parts = [ [ $start, 'j F Y' ] ];
	} elseif ( $start->format( 'Y-m' ) === $end->format( 'Y-m' ) ) {
		$parts = [ [ $start, 'j' ], [ $end, 'j F Y' ] ];
	} elseif ( $start->format( 'Y' ) === $end->format( 'Y' ) ) {
		$parts = [ [ $start, 'j F' ], [ $end, 'j F Y' ] ];
	} else {
		$parts = [ [ $start, 'j F Y' ], [ $end, 'j F Y' ] ];
	}
	$out = [];
	foreach ( $parts as $part ) {
		$text  = $part[0]->format( $part[1] );
		$out[] = $html ? '<time datetime="' . esc_attr( $part[0]->format( 'Y-m-d' ) ) . '">' . esc_html( $text ) . '</time>' : $text;
	}
	return implode( '–', $out );
}

/* ---------- menus ---------- */

/**
 * Menu items as [label, url, meta]. The Applications page (#apply) is left out until applications
 * open (Forum Ayarları → Başvuru); from that day on it shows by itself.
 */
function yf_menu( $location ) {
	$items = yf_menu_items( $location );
	if ( function_exists( 'kyf_apply_phase' ) && 'soon' === kyf_apply_phase() ) {
		$items = array_values( array_filter( $items, function ( $item ) {
			return '#apply' !== strstr( (string) $item[1], '#' );
		} ) );
	}
	return $items;
}

/** The menu as saved in the panel. Falls back to the original links when no menu is assigned. */
function yf_menu_items( $location ) {
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations[ $location ] ) ) {
		$items = wp_get_nav_menu_items( $locations[ $location ] );
		if ( $items ) {
			$out = [];
			foreach ( $items as $item ) {
				if ( (int) $item->menu_item_parent ) {
					continue; // the design has one level only
				}
				$out[] = [ $item->title, $item->url, $item->description ];
			}
			return $out;
		}
	}
	return function_exists( 'kyf_default_menu' ) ? kyf_default_menu( $location ) : [];
}

/** Icon of a page in the phone dial menu, chosen by the link's #section. */
function yf_dial_icon( $url ) {
	$icons = [
		'#top'      => '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>',
		'#forum'    => '<path d="M4 5.5h11a1 1 0 0 1 1 1V13a1 1 0 0 1-1 1H9l-3.5 3v-3H4a1 1 0 0 1-1-1V6.5a1 1 0 0 1 1-1z"/><path d="M19 9h1a1 1 0 0 1 1 1v6.5a1 1 0 0 1-1 1h-1.5v3L15 17.5h-4"/>',
		'#agenda'   => '<rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M8.5 8.5h7M8.5 12h7M8.5 15.5h4"/>',
		'#location' => '<path d="M12 21s7-6.6 7-12a7 7 0 0 0-14 0c0 5.4 7 12 7 12z"/><circle cx="12" cy="9" r="2.6"/>',
		'#contact'  => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m4 7.5 8 6 8-6"/>',
		'#faq'      => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.4 2.3c-.6.3-1 .8-1 1.5v.6"/><circle cx="12" cy="17" r=".6" fill="currentColor"/>',
		'#apply'    => '<path d="M7 3.5h7.5L19 8v12.5H7z"/><path d="M14.5 3.5V8H19M10 12h6M10 15.5h6"/>',
	];
	$hash = strstr( $url, '#' );
	return isset( $icons[ $hash ] ) ? $icons[ $hash ] : $icons['#agenda'];
}

/** SVG icons used on the contact cards. */
function yf_icon( $name ) {
	$icons = [
		'mail'      => '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7l8 6 8-6"/></svg>',
		'instagram' => '<svg class="ico ico-ig" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".9" fill="currentColor" stroke="none"/></svg>',
		'copy'      => '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>',
	];
	return isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['mail'];
}

/** "name@domain" with a line-break opportunity before the @, as on the original cards. */
function yf_email_html( $email ) {
	$parts = explode( '@', $email, 2 );
	return 2 === count( $parts ) ? esc_html( $parts[0] ) . '<wbr>@' . esc_html( $parts[1] ) : esc_html( $email );
}

/** Rich text from the editor (committee briefs, FAQ answers) as paragraphs. */
function yf_rich( $content ) {
	return wp_kses_post( wpautop( $content ) );
}
