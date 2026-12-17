<?php
/**
 * The one-page site, sections in the original order. Each <section> directly inside <main>
 * is a "page" for the in-page router in app.js, so the order and ids must stay as they are.
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! yf_ready() ) {
	echo '<section class="intro-section" id="forum"><div class="page-width"><p>' . esc_html__( 'Content plugin is not active.', 'kaihl-yf' ) . '</p></div></section>';
} else {
	foreach ( [ 'home', 'forum', 'agenda', 'location', 'contact', 'faq', 'apply' ] as $yf_section ) {
		get_template_part( 'template-parts/sections/' . $yf_section );
	}
}

get_footer();
