<?php
/**
 * Delegate applications.
 *
 * - The site's "Apply" page posts its form to /wp-json/kyf/v1/apply (no account needed).
 *   Checks: required fields, a valid e-mail, three different published cases, one application per
 *   e-mail address, a hidden trap field for bots and at most 30 tries an hour from one address (a school network shares one).
 * - Every application is kept as a private "kyf_application" post (never public).
 * - "Başvurular" in Yönetim lists them: filter by status, change status, delete, download for Excel.
 *   Open to administrators and Üst Yönetici (the same people who can open Yönetim).
 * - Forum Ayarları → Başvuru: open or closed, closing date, texts.
 */

defined( 'ABSPATH' ) || exit;

const KYF_APP_TYPE = 'kyf_application';

function kyf_app_statuses() {
	return [
		'new'      => __( 'Yeni', 'kaihl-yf' ),
		'accepted' => __( 'Kabul', 'kaihl-yf' ),
		'waitlist' => __( 'Yedek', 'kaihl-yf' ),
		'rejected' => __( 'Red', 'kaihl-yf' ),
	];
}

function kyf_app_grades() {
	return [ 'Prep', '9', '10', '11', '12' ];
}

add_action( 'init', function () {
	register_post_type( KYF_APP_TYPE, [
		'label'           => __( 'Başvurular', 'kaihl-yf' ),
		'public'          => false,
		'show_ui'         => false,
		'show_in_rest'    => false,
		'rewrite'         => false,
		'query_var'       => false,
		'supports'        => [ 'title' ],
		'capability_type' => 'post',
	] );
} );

/** Applications are open when "Açık" is chosen and the closing date (if any) has not passed. */
function kyf_apply_is_open() {
	if ( 'open' !== kyf_get( 'apply_state' ) ) {
		return false;
	}
	$deadline = trim( (string) kyf_get( 'apply_deadline' ) );
	if ( '' === $deadline ) {
		return true;
	}
	$end = date_create_immutable( $deadline . ' 23:59:59', wp_timezone() );
	return ! $end || current_datetime() <= $end;
}

/** "31 January 2027", or '' when no closing date is set. */
function kyf_apply_deadline_text() {
	$deadline = trim( (string) kyf_get( 'apply_deadline' ) );
	$date     = $deadline ? date_create_immutable( $deadline, wp_timezone() ) : false;
	return $date ? $date->format( 'j F Y' ) : '';
}

/* ---------- receiving an application ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'kyf/v1', '/apply', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'kyf_app_receive',
	] );
} );

function kyf_app_error( $field, $message, $status = 400 ) {
	return new WP_REST_Response( [ 'ok' => false, 'field' => $field, 'message' => $message ], $status );
}

function kyf_app_receive( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	$p = is_array( $p ) ? $p : $req->get_body_params();

	// a field people never see: anything in it means a bot; it is told "thank you" and nothing is kept
	if ( ! empty( $p['website'] ) ) {
		return new WP_REST_Response( [ 'ok' => true ], 200 );
	}
	if ( ! kyf_apply_is_open() ) {
		return kyf_app_error( '', 'Applications are closed.', 403 );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'kyf_app_rate_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 30 ) { // generous: students on one school network share an address
		return kyf_app_error( '', 'Too many attempts. Please try again in an hour.', 429 );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$name   = isset( $p['name'] ) ? sanitize_text_field( $p['name'] ) : '';
	$school = isset( $p['school'] ) ? sanitize_text_field( $p['school'] ) : '';
	$grade  = isset( $p['grade'] ) ? sanitize_text_field( $p['grade'] ) : '';
	$email  = isset( $p['email'] ) ? sanitize_email( $p['email'] ) : '';
	$phone  = isset( $p['phone'] ) ? sanitize_text_field( $p['phone'] ) : '';
	$prefs  = [];
	foreach ( [ 'pref1', 'pref2', 'pref3' ] as $k ) {
		$prefs[] = isset( $p[ $k ] ) ? absint( $p[ $k ] ) : 0;
	}

	if ( mb_strlen( $name ) < 3 || false === strpos( trim( $name ), ' ' ) ) {
		return kyf_app_error( 'name', 'Please enter your first and last name.' );
	}
	if ( mb_strlen( $name ) > 80 || mb_strlen( $school ) > 120 ) {
		return kyf_app_error( mb_strlen( $name ) > 80 ? 'name' : 'school', 'This is too long.' );
	}
	if ( mb_strlen( $school ) < 3 ) {
		return kyf_app_error( 'school', 'Please enter your school.' );
	}
	if ( ! in_array( $grade, kyf_app_grades(), true ) ) {
		return kyf_app_error( 'grade', 'Please choose your grade.' );
	}
	if ( ! is_email( $email ) ) {
		return kyf_app_error( 'email', 'Please enter a valid e-mail address.' );
	}
	$digits = preg_replace( '/\D+/', '', $phone );
	if ( strlen( $digits ) < 10 || strlen( $digits ) > 15 ) {
		return kyf_app_error( 'phone', 'Please enter a valid phone number.' );
	}
	$cases = function_exists( 'kyf_command_cases' ) ? kyf_command_cases() : [];
	foreach ( $prefs as $i => $id ) {
		if ( ! isset( $cases[ $id ] ) ) {
			return kyf_app_error( 'pref' . ( $i + 1 ), 'Please choose a case.' );
		}
	}
	if ( count( array_unique( $prefs ) ) !== 3 ) {
		return kyf_app_error( 'pref2', 'Please choose three different cases.' );
	}
	if ( empty( $p['consent'] ) ) {
		return kyf_app_error( 'consent', 'Please confirm to continue.' );
	}
	$taken = get_posts( [
		'post_type'   => KYF_APP_TYPE,
		'post_status' => 'any',
		'numberposts' => 1,
		'fields'      => 'ids',
		'meta_key'    => 'kyf_app_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'  => strtolower( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	] );
	if ( $taken ) {
		return kyf_app_error( 'email', 'An application with this e-mail address has already been received.' );
	}

	$id = wp_insert_post( [
		'post_type'   => KYF_APP_TYPE,
		'post_status' => 'private',
		'post_title'  => $name,
	], true );
	if ( is_wp_error( $id ) ) {
		return kyf_app_error( '', 'Your application could not be saved. Please try again.', 500 );
	}
	$meta = [
		'kyf_app_school' => $school,
		'kyf_app_grade'  => $grade,
		'kyf_app_email'  => strtolower( $email ),
		'kyf_app_phone'  => $phone,
		'kyf_app_pref1'  => $prefs[0],
		'kyf_app_pref2'  => $prefs[1],
		'kyf_app_pref3'  => $prefs[2],
		'kyf_app_status' => 'new',
	];
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}

	kyf_app_mail( $id );

	return new WP_REST_Response( [ 'ok' => true, 'name' => strtok( $name, ' ' ), 'email' => $email ], 200 );
}

/** A confirmation to the applicant and a short notice to the applications address. */
function kyf_app_mail( $id ) {
	$name  = get_the_title( $id );
	$email = get_post_meta( $id, 'kyf_app_email', true );
	$cases = function_exists( 'kyf_command_cases' ) ? kyf_command_cases() : [];
	$lines = [];
	foreach ( [ 1, 2, 3 ] as $i ) {
		$c = (int) get_post_meta( $id, 'kyf_app_pref' . $i, true );
		if ( isset( $cases[ $c ] ) ) {
			$lines[] = $i . '. Case ' . sprintf( '%02d', $cases[ $c ][0] ) . ' — ' . $cases[ $c ][1];
		}
	}
	$brand = 'KAIHL Youth Forum';
	$body  = "Dear {$name},\n\nThank you for applying to {$brand}. We have received your application with these case preferences:\n\n"
		. implode( "\n", $lines )
		. "\n\nThe organizing team will contact you by e-mail about your case assignment.\n\n{$brand}";
	wp_mail( $email, $brand . ' — Application received', $body );

	$to = trim( (string) kyf_get( 'apply_contact' ) );
	if ( is_email( $to ) ) {
		$notice = "New delegate application\n\n"
			. 'Name: ' . $name . "\n"
			. 'School: ' . get_post_meta( $id, 'kyf_app_school', true ) . ' (' . get_post_meta( $id, 'kyf_app_grade', true ) . ")\n"
			. 'E-mail: ' . $email . "\n"
			. 'Phone: ' . get_post_meta( $id, 'kyf_app_phone', true ) . "\n\n"
			. implode( "\n", $lines ) . "\n\n"
			. kyf_hub_url( [ 'view' => 'applications' ] );
		wp_mail( $to, $brand . ' — New application: ' . $name, $notice );
	}
}

/* ---------- Yönetim → Başvurular ---------- */

function kyf_app_url( $args = [] ) {
	return kyf_hub_url( array_merge( [ 'view' => 'applications' ], $args ) );
}

// a "Başvurular" entry under Yönetim in the WordPress menu (for administrators)
add_action( 'admin_menu', function () {
	add_submenu_page( 'kyf-hub', __( 'Yönetim', 'kaihl-yf' ), __( 'Yönetim', 'kaihl-yf' ), 'list_users', 'kyf-hub', '__return_null' );
	add_submenu_page( 'kyf-hub', __( 'Başvurular', 'kaihl-yf' ), __( 'Başvurular', 'kaihl-yf' ), 'list_users', 'admin.php?page=kyf-hub&view=applications' );
}, 21 );

function kyf_app_rows( $status = '' ) {
	$args = [
		'post_type'   => KYF_APP_TYPE,
		'post_status' => 'any',
		'numberposts' => -1,
		'orderby'     => 'date',
		'order'       => 'DESC',
	];
	if ( $status ) {
		$args['meta_key']   = 'kyf_app_status'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$args['meta_value'] = $status; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	}
	return get_posts( $args );
}

function kyf_app_check( $action ) {
	if ( ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ), 403 );
	}
	check_admin_referer( $action );
}

add_action( 'admin_post_kyf_app_status', function () {
	kyf_app_check( 'kyf_app_status' );
	$id     = isset( $_POST['app'] ) ? absint( $_POST['app'] ) : 0;
	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( KYF_APP_TYPE === get_post_type( $id ) && isset( kyf_app_statuses()[ $status ] ) ) {
		update_post_meta( $id, 'kyf_app_status', $status );
	}
	$filter = isset( $_POST['filter'] ) ? sanitize_key( wp_unslash( $_POST['filter'] ) ) : '';
	wp_safe_redirect( kyf_app_url( array_filter( [ 'status' => $filter, 'msg' => 'saved' ] ) ) . '#app-' . $id );
	exit;
} );

add_action( 'admin_post_kyf_app_delete', function () {
	kyf_app_check( 'kyf_app_delete' );
	$id = isset( $_POST['app'] ) ? absint( $_POST['app'] ) : 0;
	if ( KYF_APP_TYPE === get_post_type( $id ) ) {
		wp_delete_post( $id, true );
	}
	wp_safe_redirect( kyf_app_url( [ 'msg' => 'deleted' ] ) );
	exit;
} );

// CSV with a UTF-8 mark and semicolons, so Excel opens it with Turkish letters in the right columns
add_action( 'admin_post_kyf_app_export', function () {
	if ( ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ), 403 );
	}
	check_admin_referer( 'kyf_app_export' );
	$cases    = kyf_command_cases();
	$statuses = kyf_app_statuses();
	$case     = function ( $id ) use ( $cases ) {
		return isset( $cases[ $id ] ) ? sprintf( 'Case %02d — %s', $cases[ $id ][0], $cases[ $id ][1] ) : '';
	};
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="basvurular-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	fputcsv( $out, [ 'Ad Soyad', 'Okul', 'Sınıf', 'E-posta', 'Telefon', '1. tercih', '2. tercih', '3. tercih', 'Durum', 'Tarih' ], ';' );
	foreach ( kyf_app_rows() as $a ) {
		$st = get_post_meta( $a->ID, 'kyf_app_status', true );
		fputcsv( $out, [
			$a->post_title,
			get_post_meta( $a->ID, 'kyf_app_school', true ),
			get_post_meta( $a->ID, 'kyf_app_grade', true ),
			get_post_meta( $a->ID, 'kyf_app_email', true ),
			get_post_meta( $a->ID, 'kyf_app_phone', true ),
			$case( (int) get_post_meta( $a->ID, 'kyf_app_pref1', true ) ),
			$case( (int) get_post_meta( $a->ID, 'kyf_app_pref2', true ) ),
			$case( (int) get_post_meta( $a->ID, 'kyf_app_pref3', true ) ),
			isset( $statuses[ $st ] ) ? $statuses[ $st ] : $st,
			get_the_date( 'd.m.Y H:i', $a ),
		], ';' );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
} );

function kyf_render_applications() {
	if ( ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'Bu sayfa için yetkiniz yok.', 'kaihl-yf' ) );
	}
	$statuses = kyf_app_statuses();
	$filter   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$filter   = isset( $statuses[ $filter ] ) ? $filter : '';
	$msg      = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cases    = kyf_command_cases();
	$all      = kyf_app_rows();
	$counts   = array_fill_keys( array_keys( $statuses ), 0 );
	$first    = array_fill_keys( array_keys( $cases ), 0 );
	foreach ( $all as $a ) {
		$st = get_post_meta( $a->ID, 'kyf_app_status', true );
		if ( isset( $counts[ $st ] ) ) {
			++$counts[ $st ];
		}
		$p1 = (int) get_post_meta( $a->ID, 'kyf_app_pref1', true );
		if ( isset( $first[ $p1 ] ) ) {
			++$first[ $p1 ];
		}
	}
	$rows  = $filter ? array_values( array_filter( $all, function ( $a ) use ( $filter ) {
		return get_post_meta( $a->ID, 'kyf_app_status', true ) === $filter;
	} ) ) : $all;
	$short = function ( $id ) use ( $cases ) {
		return isset( $cases[ $id ] ) ? sprintf( '%02d', $cases[ $id ][0] ) : '—';
	};
	$open  = kyf_apply_is_open();
	?>
	<div class="kyf-team kyf-hub kyf-apps">
		<p class="kt-kicker">KAIHL Youth Forum</p>
		<div class="kt-head">
			<div>
				<h1><?php esc_html_e( 'Başvurular', 'kaihl-yf' ); ?></h1>
				<p class="kt-sub">
					<?php
					echo $open
						? esc_html__( 'Başvurular açık.', 'kaihl-yf' )
						: esc_html__( 'Başvurular kapalı; sitede "Stay Tuned" duyurusu görünüyor.', 'kaihl-yf' );
					if ( current_user_can( 'manage_options' ) ) {
						echo ' <a href="' . esc_url( admin_url( 'admin.php?page=kyf&tab=apply' ) ) . '">' . esc_html__( 'Ayarları değiştir', 'kaihl-yf' ) . '</a>';
					}
					?>
				</p>
			</div>
			<div class="kh-actions">
				<?php if ( $all ) : ?>
					<a class="kt-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kyf_app_export' ), 'kyf_app_export' ) ); ?>"><?php esc_html_e( 'Excel için indir', 'kaihl-yf' ); ?></a>
				<?php endif; ?>
				<a class="kt-btn kt-btn--ghost" href="<?php echo esc_url( kyf_hub_url() ); ?>"><?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></a>
			</div>
		</div>
		<span class="kt-rule" aria-hidden="true"></span>
		<?php if ( 'saved' === $msg ) : ?>
			<p class="kt-notice" role="status"><?php esc_html_e( 'Durum kaydedildi.', 'kaihl-yf' ); ?></p>
		<?php elseif ( 'deleted' === $msg ) : ?>
			<p class="kt-notice" role="status"><?php esc_html_e( 'Başvuru silindi.', 'kaihl-yf' ); ?></p>
		<?php endif; ?>

		<nav class="ka-filter" aria-label="<?php esc_attr_e( 'Duruma göre', 'kaihl-yf' ); ?>">
			<a class="<?php echo '' === $filter ? 'is-on' : ''; ?>" href="<?php echo esc_url( kyf_app_url() ); ?>"><?php esc_html_e( 'Tümü', 'kaihl-yf' ); ?> <b><?php echo count( $all ); ?></b></a>
			<?php foreach ( $statuses as $k => $label ) : ?>
				<a class="<?php echo $filter === $k ? 'is-on' : ''; ?>" href="<?php echo esc_url( kyf_app_url( [ 'status' => $k ] ) ); ?>"><?php echo esc_html( $label ); ?> <b><?php echo (int) $counts[ $k ]; ?></b></a>
			<?php endforeach; ?>
		</nav>

		<?php if ( $all ) : ?>
			<details class="ka-cases">
				<summary><?php esc_html_e( 'Case\'lere göre 1. tercihler', 'kaihl-yf' ); ?></summary>
				<ul>
					<?php foreach ( $cases as $id => $c ) : ?>
						<li><span><?php echo esc_html( sprintf( '%02d', $c[0] ) ); ?></span> <?php echo esc_html( $c[1] ); ?> <b><?php echo (int) $first[ $id ]; ?></b></li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php endif; ?>

		<?php if ( ! $rows ) : ?>
			<p class="kt-empty"><?php echo $all ? esc_html__( 'Bu durumda başvuru yok.', 'kaihl-yf' ) : esc_html__( 'Henüz başvuru yok.', 'kaihl-yf' ); ?></p>
		<?php else : ?>
			<div class="ka-scroll">
			<table class="kt-table ka-table">
				<thead><tr>
					<th><?php esc_html_e( 'Ad soyad', 'kaihl-yf' ); ?></th>
					<th><?php esc_html_e( 'Okul / sınıf', 'kaihl-yf' ); ?></th>
					<th><?php esc_html_e( 'İletişim', 'kaihl-yf' ); ?></th>
					<th title="<?php esc_attr_e( '1., 2. ve 3. tercih edilen case', 'kaihl-yf' ); ?>"><?php esc_html_e( 'Tercihler', 'kaihl-yf' ); ?></th>
					<th><?php esc_html_e( 'Tarih', 'kaihl-yf' ); ?></th>
					<th><?php esc_html_e( 'Durum', 'kaihl-yf' ); ?></th>
					<th><span class="screen-reader-text"><?php esc_html_e( 'Sil', 'kaihl-yf' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php
				foreach ( $rows as $a ) :
					$st    = get_post_meta( $a->ID, 'kyf_app_status', true );
					$email = get_post_meta( $a->ID, 'kyf_app_email', true );
					$phone = get_post_meta( $a->ID, 'kyf_app_phone', true );
					$prefs = [];
					foreach ( [ 1, 2, 3 ] as $i ) {
						$c       = (int) get_post_meta( $a->ID, 'kyf_app_pref' . $i, true );
						$prefs[] = '<span class="ka-pref" title="' . esc_attr( isset( $cases[ $c ] ) ? $cases[ $c ][1] : '' ) . '">' . esc_html( $short( $c ) ) . '</span>';
					}
					?>
					<tr id="app-<?php echo (int) $a->ID; ?>">
						<td class="ka-name"><?php echo esc_html( $a->post_title ); ?></td>
						<td><?php echo esc_html( get_post_meta( $a->ID, 'kyf_app_school', true ) ); ?><span class="kt-muted"> · <?php echo esc_html( get_post_meta( $a->ID, 'kyf_app_grade', true ) ); ?></span></td>
						<td><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a><br><a class="kt-muted" href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></td>
						<td class="ka-prefs"><?php echo implode( '', $prefs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above ?></td>
						<td class="kt-muted"><?php echo esc_html( get_the_date( 'd.m.Y H:i', $a ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="kyf_app_status">
								<input type="hidden" name="app" value="<?php echo (int) $a->ID; ?>">
								<input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>">
								<?php wp_nonce_field( 'kyf_app_status' ); ?>
								<select name="status" class="ka-status ka-status--<?php echo esc_attr( $st ); ?>" data-kh-autosubmit aria-label="<?php esc_attr_e( 'Durum', 'kaihl-yf' ); ?>">
									<?php foreach ( $statuses as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $st, $k ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<noscript><button class="kt-btn kt-btn--ghost" type="submit"><?php esc_html_e( 'Kaydet', 'kaihl-yf' ); ?></button></noscript>
							</form>
						</td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Bu başvuru kalıcı olarak silinsin mi?', 'kaihl-yf' ) ); ?>');">
								<input type="hidden" name="action" value="kyf_app_delete">
								<input type="hidden" name="app" value="<?php echo (int) $a->ID; ?>">
								<?php wp_nonce_field( 'kyf_app_delete' ); ?>
								<button class="kh-x" type="submit" title="<?php esc_attr_e( 'Sil', 'kaihl-yf' ); ?>" aria-label="<?php esc_attr_e( 'Sil', 'kaihl-yf' ); ?>">✕</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
	</div>
	<script>
	document.querySelectorAll('[data-kh-autosubmit]').forEach(function (s) {
		s.addEventListener('change', function () { s.form.submit(); });
	});
	</script>
	<?php
}
