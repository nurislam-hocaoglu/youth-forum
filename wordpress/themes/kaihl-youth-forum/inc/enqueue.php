<?php
/**
 * Styles and scripts, in the same order and with the same loading behaviour as index.html:
 * fonts → (theme switch script) → styles.css → chamber.css; at the end of the body
 * chamber.js (defer), agenda-sheet.js (defer), apply.js (defer), app.js.
 */

defined( 'ABSPATH' ) || exit;

function yf_ver( $file ) {
	$path = get_theme_file_path( $file );
	return file_exists( $path ) ? (string) filemtime( $path ) : '1';
}

// Font preconnects, the stored dark/light choice (must run before the CSS) and the settings for the scripts.
add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<script>try{var t=localStorage.getItem("yf-theme");document.documentElement.dataset.theme=t==="light"?"light":"dark"}catch(e){document.documentElement.dataset.theme="dark"}</script>' . "\n";
	$data = [
		'eventDate' => yf_event_iso(),
		'assets'    => trailingslashit( get_theme_file_uri( 'assets' ) ),
		'hint'      => yf( 'agenda_hint' ),
		'caseLabel' => yf( 'agenda_case_label' ),
	];
	echo '<script>window.YF=' . wp_json_encode( $data ) . ';</script>' . "\n";
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'yf-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap&subset=latin-ext', [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'yf-styles', get_theme_file_uri( 'styles.css' ), [ 'yf-fonts' ], yf_ver( 'styles.css' ) );
	wp_enqueue_style( 'yf-chamber', get_theme_file_uri( 'chamber.css' ), [ 'yf-styles' ], yf_ver( 'chamber.css' ) );
	if ( is_admin_bar_showing() ) {
		// Only for logged-in editors: keeps the fixed header below the WordPress toolbar.
		wp_enqueue_style( 'yf-wp-compat', get_theme_file_uri( 'wp-compat.css' ), [ 'yf-chamber' ], yf_ver( 'wp-compat.css' ) );
	}

	$footer_defer = [ 'in_footer' => true, 'strategy' => 'defer' ];
	wp_enqueue_script( 'yf-chamber', get_theme_file_uri( 'chamber.js' ), [], yf_ver( 'chamber.js' ), $footer_defer );
	wp_enqueue_script( 'yf-agenda-sheet', get_theme_file_uri( 'agenda-sheet.js' ), [], yf_ver( 'agenda-sheet.js' ), $footer_defer );
	wp_enqueue_script( 'yf-apply', get_theme_file_uri( 'apply.js' ), [], yf_ver( 'apply.js' ), $footer_defer );
	wp_enqueue_script( 'yf-app', get_theme_file_uri( 'app.js' ), [], yf_ver( 'app.js' ), [ 'in_footer' => true ] );
} );

// Leader photos are preloaded, as on the original page.
add_action( 'wp_head', function () {
	foreach ( yf_items( 'kyf_leader' ) as $leader ) {
		$img = yf_img( $leader['image'] );
		if ( $img ) {
			echo '<link rel="preload" as="image" href="' . esc_url( $img[0] ) . '">' . "\n";
		}
	}
}, 9 );
