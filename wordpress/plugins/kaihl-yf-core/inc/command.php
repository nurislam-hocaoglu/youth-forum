<?php
/**
 * YF Command — the committee-running app for each case (roll call, speakers lists and debate modes,
 * motions and voting, draft resolutions, statistics), drawn in the site's look.
 *
 * - Opens full screen at wp-admin/admin.php?page=kyf-command&case={ID}.
 * - A case role opens only its own case (and lands there after signing in); Üst Yönetici and
 *   administrators choose any case from a list.
 * - Each case keeps its own session in the committee's post meta, saved through
 *   /wp-json/kyf/v1/command/{ID}. A revision number stops two chairs from overwriting each other
 *   unnoticed: the later save gets the newer state back instead.
 * - &screen=1 opens the projector view for delegates (read-only, large type).
 */

defined( 'ABSPATH' ) || exit;

const KYF_COMMAND_STATE = '_kyf_command_state';
const KYF_COMMAND_REV   = '_kyf_command_rev';
const KYF_COMMAND_MAX   = 2097152; // 2 MB of session data per case

function kyf_command_url( $case_id = 0, $args = [] ) {
	$base = [ 'page' => 'kyf-command' ];
	if ( $case_id ) {
		$base['case'] = (int) $case_id;
	}
	return add_query_arg( array_merge( $base, $args ), admin_url( 'admin.php' ) );
}

/** Published committees in site order: [ID => [number, title]]. */
function kyf_command_cases() {
	$out = [];
	$n   = 0;
	foreach ( get_posts( [ 'post_type' => 'kyf_committee', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => [ 'menu_order' => 'ASC', 'date' => 'ASC' ] ] ) as $post ) {
		$out[ $post->ID ] = [ ++$n, get_the_title( $post ) ];
	}
	return $out;
}

function kyf_can_command( $case_id ) {
	return $case_id && 'kyf_committee' === get_post_type( $case_id ) && current_user_can( 'edit_post', $case_id );
}

/* ---------- menus ---------- */

add_action( 'admin_menu', function () {
	if ( kyf_user_case_id() ) {
		add_menu_page( 'YF Command', 'YF Command', 'edit_kyf_committees', 'kyf-command', '__return_null', 'dashicons-megaphone', 1 );
	} elseif ( current_user_can( 'edit_others_kyf_committees' ) ) {
		add_submenu_page( 'kyf', 'YF Command', 'YF Command', 'edit_others_kyf_committees', 'kyf-command', '__return_null', 1 );
	}
}, 1000 );

/* ---------- the full-screen app ---------- */

add_action( 'admin_init', function () {
	global $pagenow;
	if ( 'admin.php' !== $pagenow || ! isset( $_GET['page'] ) || 'kyf-command' !== $_GET['page'] || wp_doing_ajax() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$own  = kyf_user_case_id();
	$case = $own ? $own : ( isset( $_GET['case'] ) ? absint( $_GET['case'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $case ) {
		if ( ! current_user_can( 'edit_others_kyf_committees' ) ) {
			wp_die( esc_html__( 'Bu sayfa için yetkiniz yok.', 'kaihl-yf' ), 403 );
		}
		kyf_command_render_picker();
		exit;
	}
	if ( ! kyf_can_command( $case ) ) {
		wp_die( esc_html__( 'Bu case için yetkiniz yok.', 'kaihl-yf' ), 403 );
	}
	kyf_command_render_app( $case, ! empty( $_GET['screen'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	exit;
}, 1 );

function kyf_command_brand() {
	$emblem = ( function_exists( 'yf' ) && function_exists( 'yf_img' ) ) ? yf_img( yf( 'emblem' ) ) : null;
	return [
		'emblem' => $emblem ? $emblem[0] : '',
		'strong' => function_exists( 'yf' ) ? yf( 'wordmark_strong' ) : 'KAIHL',
		'rest'   => function_exists( 'yf' ) ? yf( 'wordmark_rest' ) : 'YOUTH FORUM',
	];
}

function kyf_command_head( $title ) {
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#191329">
<title><?php echo esc_html( $title ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&amp;display=swap&amp;subset=latin-ext">
<link rel="stylesheet" href="<?php echo esc_url( KYF_URL . 'assets/command/command.css?ver=' . KYF_VERSION ); ?>">
<script>try{var t=localStorage.getItem("yf-theme");document.documentElement.dataset.theme=t==="light"?"light":"dark"}catch(e){document.documentElement.dataset.theme="dark"}</script>
</head>
	<?php
}

function kyf_command_render_app( $case_id, $screen ) {
	$cases = kyf_command_cases();
	$no    = isset( $cases[ $case_id ] ) ? $cases[ $case_id ][0] : 0;
	$title = get_the_title( $case_id );
	$own   = (bool) kyf_user_case_id();
	$data  = [
		'caseId'   => $case_id,
		'caseNo'   => $no,
		'code'     => $no ? sprintf( 'C%02d', $no ) : 'C' . $case_id,
		'title'    => $title,
		'prefix'   => (string) get_post_meta( $case_id, 'kyf_prefix', true ),
		'topic'    => (string) get_post_meta( $case_id, 'kyf_topic', true ),
		'rest'     => esc_url_raw( rest_url( 'kyf/v1/command/' . $case_id ) ),
		'nonce'    => wp_create_nonce( 'wp_rest' ),
		'screen'   => (bool) $screen,
		'user'     => wp_get_current_user()->user_login,
		'brand'    => kyf_command_brand(),
		'urls'     => [
			'screen' => kyf_command_url( $case_id, [ 'screen' => 1 ] ),
			'edit'   => kyf_is_super( wp_get_current_user() ) ? '' : admin_url( 'post.php?post=' . $case_id . '&action=edit' ),
			'panel'  => $own ? admin_url( 'post.php?post=' . $case_id . '&action=edit' ) : kyf_panel_url(),
			'cases'  => $own ? '' : kyf_command_url(),
			'logout' => wp_logout_url( home_url( '/' ) ),
		],
	];
	kyf_command_head( ( $screen ? 'Screen · ' : '' ) . sprintf( 'Case %02d · YF Command', $no ) );
	?>
<body class="<?php echo $screen ? 'is-screen' : 'is-chair'; ?>">
<div id="app" aria-live="polite"><p class="yfc-loading">Loading…</p></div>
<script>window.YFC=<?php echo wp_json_encode( $data ); ?>;</script>
<script src="<?php echo esc_url( KYF_URL . 'assets/command/command.js?ver=' . KYF_VERSION ); ?>"></script>
</body>
</html>
	<?php
}

function kyf_command_render_picker() {
	$brand = kyf_command_brand();
	kyf_command_head( 'YF Command' );
	?>
<body class="is-picker">
<main class="yfc-picker">
	<a class="yfc-brand" href="<?php echo esc_url( kyf_panel_url() ); ?>">
		<?php if ( $brand['emblem'] ) : ?><img src="<?php echo esc_url( $brand['emblem'] ); ?>" alt=""><?php endif; ?>
		<span><strong><?php echo esc_html( $brand['strong'] ); ?></strong><?php echo esc_html( $brand['rest'] ); ?></span>
	</a>
	<p class="yfc-kicker">YF Command</p>
	<h1>Choose a case</h1>
	<span class="yfc-rule" aria-hidden="true"></span>
	<ul class="yfc-cases">
		<?php foreach ( kyf_command_cases() as $id => $c ) : ?>
		<li><a href="<?php echo esc_url( kyf_command_url( $id ) ); ?>"><span class="yfc-cases__no"><?php echo esc_html( sprintf( '%02d', $c[0] ) ); ?></span><span class="yfc-cases__title"><?php echo esc_html( $c[1] ); ?></span><span aria-hidden="true">→</span></a></li>
		<?php endforeach; ?>
	</ul>
	<a class="yfc-back" href="<?php echo esc_url( kyf_panel_url() ); ?>">← <?php esc_html_e( 'Panele dön', 'kaihl-yf' ); ?></a>
</main>
</body>
</html>
	<?php
}

/* ---------- session storage ---------- */

/**
 * Session data comes from the browser and is shown to everyone who opens the case (other members,
 * Üst Yönetici, administrators). Whatever a client sends — even one that skips the app and calls
 * the API itself — every text and key is made harmless for HTML: < > " ` become look-alike
 * characters, so no saved value can open a tag or leave an attribute. Numbers, true/false and
 * null pass as they are. Applied when saving and again when reading (for data saved before).
 */
function kyf_command_clean( $value, $depth = 0 ) {
	if ( $depth > 24 ) {
		return null;
	}
	if ( is_string( $value ) ) {
		return strtr( wp_check_invalid_utf8( $value, true ), [ '<' => '‹', '>' => '›', '"' => '”', '`' => 'ˋ' ] );
	}
	if ( is_array( $value ) ) {
		return array_map( function ( $v ) use ( $depth ) {
			return kyf_command_clean( $v, $depth + 1 );
		}, $value );
	}
	if ( is_object( $value ) ) {
		$out = [];
		foreach ( get_object_vars( $value ) as $k => $v ) {
			$out[ kyf_command_clean( (string) $k, $depth + 1 ) ] = kyf_command_clean( $v, $depth + 1 );
		}
		return (object) $out; // an empty one stays {}
	}
	return ( is_int( $value ) || is_float( $value ) || is_bool( $value ) || null === $value ) ? $value : null;
}

add_action( 'rest_api_init', function () {
	$perm = function ( WP_REST_Request $req ) {
		return kyf_can_command( (int) $req['id'] );
	};
	register_rest_route( 'kyf/v1', '/command/(?P<id>\d+)', [
		[
			'methods'             => 'GET',
			'permission_callback' => $perm,
			'callback'            => function ( WP_REST_Request $req ) {
				$id = (int) $req['id'];
				return kyf_command_payload( $id );
			},
		],
		[
			'methods'             => 'POST',
			'permission_callback' => $perm,
			'callback'            => function ( WP_REST_Request $req ) {
				$id    = (int) $req['id'];
				$rev   = (int) get_post_meta( $id, KYF_COMMAND_REV, true );
				// Decoded as objects so that empty maps stay {} (an array decode would turn them into []).
				$body  = json_decode( $req->get_body() );
				$state = ( is_object( $body ) && isset( $body->state ) ) ? $body->state : null;
				if ( ! is_object( $state ) ) {
					return new WP_Error( 'kyf_bad_state', 'Invalid session data.', [ 'status' => 400 ] );
				}
				if ( ! isset( $body->rev ) || (int) $body->rev !== $rev ) {
					return new WP_REST_Response( array_merge( kyf_command_payload( $id ), [ 'conflict' => true ] ), 409 );
				}
				$json = wp_json_encode( kyf_command_clean( $state ) );
				if ( ! $json || strlen( $json ) > KYF_COMMAND_MAX ) {
					return new WP_Error( 'kyf_too_big', 'Session data is too large.', [ 'status' => 413 ] );
				}
				update_post_meta( $id, KYF_COMMAND_STATE, wp_slash( $json ) );
				update_post_meta( $id, KYF_COMMAND_REV, $rev + 1 );
				return [ 'rev' => $rev + 1 ];
			},
		],
	] );
} );

function kyf_command_payload( $id ) {
	$raw   = get_post_meta( $id, KYF_COMMAND_STATE, true );
	$state = $raw ? kyf_command_clean( json_decode( $raw ) ) : null; // objects, so {} stays {}
	return [ 'rev' => (int) get_post_meta( $id, KYF_COMMAND_REV, true ), 'state' => $state ];
}
