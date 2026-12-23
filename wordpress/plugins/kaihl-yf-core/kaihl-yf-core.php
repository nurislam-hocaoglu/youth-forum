<?php
/**
 * Plugin Name:       KAIHL Youth Forum — İçerik Yönetimi
 * Description:       Youth Forum sitesindeki bütün metin ve görselleri yönetim panelinden düzenlenebilir yapar: Forum Ayarları, Komiteler, Liderler, İletişim Kartları, SSS ve Sponsorlar. Ekip hesapları yalnızca panelden açılır ve kişiye özel bağlantı + kodla giriş yapar.
 * Version:           1.10.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            KAIHL Youth Forum
 * Text Domain:       kaihl-yf
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'KYF_VERSION', '1.10.0' );
define( 'KYF_DIR', plugin_dir_path( __FILE__ ) );
define( 'KYF_URL', plugin_dir_url( __FILE__ ) );

require KYF_DIR . 'inc/settings-schema.php';
require KYF_DIR . 'inc/settings.php';
require KYF_DIR . 'inc/post-types.php';
require KYF_DIR . 'inc/meta-boxes.php';
require KYF_DIR . 'inc/seed.php';
require KYF_DIR . 'inc/access-login.php';
require KYF_DIR . 'inc/roles.php';
require KYF_DIR . 'inc/team.php';
require KYF_DIR . 'inc/hub.php';
require KYF_DIR . 'inc/hardening.php';
require KYF_DIR . 'inc/command.php';
require KYF_DIR . 'inc/applications.php';

add_action( 'init', function () {
	load_plugin_textdomain( 'kaihl-yf', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 1 );

// First activation: register the content types, then fill them with the original content.
register_activation_hook( __FILE__, function () {
	update_option( 'kyf_needs_seed', 1 );
} );
add_action( 'init', function () {
	if ( get_option( 'kyf_needs_seed' ) ) {
		delete_option( 'kyf_needs_seed' );
		kyf_seed_content();
		kyf_seed_menus();
	}
}, 20 );
