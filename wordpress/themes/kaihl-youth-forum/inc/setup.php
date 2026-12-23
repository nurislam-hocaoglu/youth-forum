<?php
/**
 * Theme setup: menus, title, and removal of the WordPress front-end extras the original
 * static site never had (block styles, emoji script, feed links…), so the page stays identical.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	register_nav_menus( [
		'primary' => __( 'Ana menü (header ve mobil menü)', 'kaihl-yf' ),
		'footer'  => __( 'Footer bağlantıları', 'kaihl-yf' ),
	] );
} );

// The browser tab title comes from Forum Ayarları.
add_filter( 'pre_get_document_title', function ( $title ) {
	$custom = yf( 'doc_title' );
	return '' !== $custom ? $custom : $title;
} );

// Show the "Description" field in Appearance → Menus by default.
add_filter( 'default_hidden_columns', function ( $hidden, $screen ) {
	return 'nav-menus' === $screen->id ? array_diff( (array) $hidden, [ 'description' ] ) : $hidden;
}, 10, 2 );

// When the theme is switched on, let the plugin create the menus with the original links.
add_action( 'after_switch_theme', function () {
	do_action( 'kyf_theme_activated' );
} );

// Remind admins that the content plugin is needed.
add_action( 'admin_notices', function () {
	if ( ! yf_ready() && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'KAIHL Youth Forum teması, içerikler için "KAIHL Youth Forum — İçerik Yönetimi" eklentisine ihtiyaç duyar. Lütfen Eklentiler sayfasından etkinleştirin.', 'kaihl-yf' ) . '</p></div>';
	}
} );

/* ---------- keep the front end exactly like the static site ---------- */

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'wp_resource_hints', 2 );
remove_action( 'wp_head', 'rel_canonical' );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
add_filter( 'should_load_separate_core_block_assets', '__return_false' );
add_filter( 'show_recent_comments_widget_style', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	foreach ( [ 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports' ] as $handle ) {
		wp_dequeue_style( $handle );
	}
}, 100 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
add_action( 'init', function () {
	remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );
} );

// The site is one page: any other front-end address (old links, ?p=…) goes to the home page.
add_action( 'template_redirect', function () {
	if ( ! is_front_page() && ! is_home() && ! is_admin() && ! is_customize_preview() && ! is_robots() && ! is_favicon() ) {
		wp_safe_redirect( home_url( '/' ), 301 ); // permanent, so search engines keep only the home page
		exit;
	}
}, 20 );
