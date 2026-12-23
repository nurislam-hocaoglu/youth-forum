<?php
/**
 * KAIHL Youth Forum theme.
 *
 * The theme only renders the original one-page site. Every text and image comes from the
 * "KAIHL Youth Forum — İçerik Yönetimi" plugin (kyf_* functions); the yf_* helpers below
 * read from it and escape nothing themselves — templates escape at output.
 */

defined( 'ABSPATH' ) || exit;

require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/enqueue.php';
require get_template_directory() . '/inc/seo.php';
