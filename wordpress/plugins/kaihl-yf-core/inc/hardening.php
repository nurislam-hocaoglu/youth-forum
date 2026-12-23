<?php
/**
 * Güvenlik sıkılaştırmaları (siteyi yayına alırken).
 *
 * - Kullanıcı adları dışarıya verilmez: REST API'deki kullanıcı listesi yalnızca kullanıcıları
 *   yönetebilenlere açıktır, ?author=1 gibi adresler ana sayfaya döner.
 * - XML-RPC kapalı (şifre denemelerini topluca yapmanın eski yolu).
 * - Şifreyle girişte (Administrator) deneme sınırı: bir IP adresinden 15 dakikada 8 hatalı deneme
 *   olursa o adres 15 dakika bekler. Hata mesajı, kullanıcı adının var olup olmadığını söylemez.
 * - Tarayıcı güvenlik başlıkları: sayfa başka sitelerin çerçevesine alınamaz, dosya türü tahmini
 *   kapalı, başka sitelere giden bağlantılarda yalnızca alan adı gönderilir.
 * - Panelden tema/eklenti dosyası düzenleme kapalı (DISALLOW_FILE_EDIT).
 */

defined( 'ABSPATH' ) || exit;

// No theme/plugin file editor in the panel (an admin password alone must not be enough to run code).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

const KYF_LOGIN_FAIL_MAX  = 8;
const KYF_LOGIN_LOCK_SECS = 900;

/* ---------- user names stay private ---------- */

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( current_user_can( 'list_users' ) ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) && '/wp/v2/users/me' !== $route ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
} );

// ?author=N and /author/name/ would redirect to (and so reveal) a user name.
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
add_filter( 'redirect_canonical', function ( $redirect, $requested ) {
	return ( false !== strpos( (string) $requested, 'author=' ) ) ? false : $redirect;
}, 10, 2 );

// oEmbed data names the author of a page.
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );

/* ---------- XML-RPC off ---------- */

add_filter( 'xmlrpc_enabled', '__return_false' );
add_action( 'init', function () {
	if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
		status_header( 403 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'XML-RPC is disabled on this site.';
		exit;
	}
}, 0 );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

/* ---------- password sign-in: attempt limit, no hints ---------- */

function kyf_login_ip_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	return 'kyf_login_fail_' . md5( $ip );
}

// Last in the chain, so a correct password cannot slip past the limit either.
add_filter( 'authenticate', function ( $user, $username ) {
	if ( '' === (string) $username ) {
		return $user;
	}
	if ( (int) get_transient( kyf_login_ip_key() ) >= KYF_LOGIN_FAIL_MAX ) {
		return new WP_Error( 'kyf_too_many', __( '<strong>Hata:</strong> Çok fazla hatalı deneme yapıldı. Lütfen 15 dakika sonra tekrar deneyin.', 'kaihl-yf' ) );
	}
	return $user;
}, 1000, 2 );

add_action( 'wp_login_failed', function ( $username, $error = null ) {
	if ( $error instanceof WP_Error && 'kyf_access_code' === $error->get_error_code() ) {
		return; // link + code sign-in has its own limits
	}
	$key = kyf_login_ip_key();
	set_transient( $key, (int) get_transient( $key ) + 1, KYF_LOGIN_LOCK_SECS );
}, 10, 2 );

add_action( 'wp_login', function () {
	delete_transient( kyf_login_ip_key() );
} );

// One message for a wrong user name and a wrong password, so the form does not confirm names.
add_filter( 'authenticate', function ( $user ) {
	if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), [ 'invalid_username', 'invalid_email', 'incorrect_password' ] ) ) {
		return new WP_Error( 'kyf_bad_login', __( '<strong>Hata:</strong> Kullanıcı adı veya şifre hatalı.', 'kaihl-yf' ) );
	}
	return $user;
}, 99 );

// The lost-password form does not tell whether an account exists either.
add_filter( 'lostpassword_errors', function ( $errors ) {
	if ( $errors->has_errors() && array_intersect( $errors->get_error_codes(), [ 'invalid_email', 'invalidcombo' ] ) ) {
		wp_safe_redirect( wp_login_url() . '?checkemail=confirm' );
		exit;
	}
	return $errors;
} );

/* ---------- browser security headers ---------- */

function kyf_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
}
add_action( 'send_headers', 'kyf_security_headers' );
add_action( 'admin_init', 'kyf_security_headers', 0 );
add_action( 'login_init', 'kyf_security_headers', 0 );
