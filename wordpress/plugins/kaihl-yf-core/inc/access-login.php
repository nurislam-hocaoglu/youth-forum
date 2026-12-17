<?php
/**
 * Bağlantı + kod ile panele giriş.
 *
 * - Hesaplar yalnızca yönetim panelinden (Kullanıcılar → Yeni Ekle) açılır; siteden kayıt kapalıdır.
 * - Yönetici "Ekip Üyesi Ekle" ekranında yalnızca kullanıcı adı ve rol girer (e-posta, ad soyad ve parola
 *   gerekmez). Kişiye özel giriş bağlantısı ve 6 haneli kısa kod otomatik oluşturulur.
 *   Bağlantı ve kod yalnızca oluşturulduğu anda bir kez gösterilir; veritabanında sadece özetleri
 *   (hash) saklanır. Kod, yönetici yenisini oluşturana veya erişimi kapatana kadar geçerlidir.
 * - Bağlantı açılınca kod sorulur; kod doğruysa kullanıcı kendi rolüyle panele girer.
 * - Bu erişimi açık olan (yönetici olmayan) kullanıcılar şifreyle giriş yapamaz ve şifre sıfırlayamaz,
 *   böylece tek giriş yolu bağlantı + koddur.
 * - Deneme sınırı: bir hesapta 5 hatalı koddan sonra 15 dakika, bir IP adresinden 20 hatalı denemeden
 *   sonra 1 saat bekleme.
 */

defined( 'ABSPATH' ) || exit;

const KYF_ACCESS_TOKEN   = 'kyf_access_token';    // sha256 of the link token
const KYF_ACCESS_CODE    = 'kyf_access_code';     // wp_hash_password() of the code
const KYF_ACCESS_FAILS   = 'kyf_access_fails';
const KYF_ACCESS_LOCKED  = 'kyf_access_locked_until';
const KYF_ACCESS_CREATED = 'kyf_access_created';
const KYF_ACCESS_USED    = 'kyf_access_last_used';
const KYF_USER_FAIL_MAX  = 5;
const KYF_USER_LOCK_SECS = 900;
const KYF_IP_FAIL_MAX    = 20;
const KYF_IP_LOCK_SECS   = 3600;
const KYF_CODE_LEN       = 6;   // short is enough: the secret 40-character link is needed too

function kyf_access_enabled( $user_id ) {
	return (bool) get_user_meta( $user_id, KYF_ACCESS_TOKEN, true );
}

/** Administrators always keep their normal password login, so nobody can lock the site out. */
function kyf_access_only( $user ) {
	return $user instanceof WP_User && kyf_access_enabled( $user->ID ) && ! user_can( $user, 'manage_options' );
}

function kyf_access_url( $token ) {
	return add_query_arg( [ 'action' => 'kyf_access', 't' => $token ], wp_login_url() );
}

/**
 * Creates a new link + code for a user (the old ones stop working) and returns them in plain text.
 * The plain values are never stored.
 */
function kyf_access_generate( $user_id ) {
	$token = wp_generate_password( 40, false, false );
	$code  = '';
	for ( $i = 0; $i < KYF_CODE_LEN; $i++ ) {
		$code .= (string) random_int( 0, 9 );
	}
	update_user_meta( $user_id, KYF_ACCESS_TOKEN, hash( 'sha256', $token ) );
	update_user_meta( $user_id, KYF_ACCESS_CODE, wp_hash_password( $code ) );
	update_user_meta( $user_id, KYF_ACCESS_CREATED, time() );
	delete_user_meta( $user_id, KYF_ACCESS_FAILS );
	delete_user_meta( $user_id, KYF_ACCESS_LOCKED );
	// Sign the user out everywhere, so an old session from a previous code does not stay open
	// (not the admin doing it for their own account).
	if ( get_current_user_id() !== (int) $user_id ) {
		WP_Session_Tokens::get_instance( $user_id )->destroy_all();
	}
	return [ kyf_access_url( $token ), $code ];
}

function kyf_access_disable( $user_id ) {
	foreach ( [ KYF_ACCESS_TOKEN, KYF_ACCESS_CODE, KYF_ACCESS_FAILS, KYF_ACCESS_LOCKED, KYF_ACCESS_CREATED ] as $key ) {
		delete_user_meta( $user_id, $key );
	}
	if ( get_current_user_id() !== (int) $user_id ) {
		WP_Session_Tokens::get_instance( $user_id )->destroy_all();
	}
}

/* ======================================================================
 * Accounts only from the admin panel
 * ==================================================================== */

add_filter( 'pre_option_users_can_register', '__return_zero' );
add_action( 'login_form_register', function () {
	wp_safe_redirect( wp_login_url() );
	exit;
} );

// Password login and password reset are closed for link-only accounts.
add_filter( 'authenticate', function ( $user ) {
	if ( kyf_access_only( $user ) ) {
		return new WP_Error( 'kyf_access_only', __( 'Bu hesap yalnızca size verilen giriş bağlantısı ve kodla açılabilir.', 'kaihl-yf' ) );
	}
	return $user;
}, 100 );
add_filter( 'allow_password_reset', function ( $allow, $user_id ) {
	return kyf_access_only( get_userdata( $user_id ) ) ? false : $allow;
}, 10, 2 );
// Application passwords would be a back door around the code.
add_filter( 'wp_is_application_passwords_available_for_user', function ( $available, $user ) {
	return kyf_access_only( $user ) ? false : $available;
}, 10, 2 );

/* ======================================================================
 * Admin side: create / renew / close access
 * ==================================================================== */

/** Plain link + code wait here for a few minutes, only until the admin who made them sees them once. */
function kyf_access_stash( $user_id, $pair ) {
	set_transient( 'kyf_access_show_' . get_current_user_id(), [ 'user' => $user_id, 'url' => $pair[0], 'code' => $pair[1] ], 10 * MINUTE_IN_SECONDS );
}

// "Kullanıcılar → Yeni Ekle": a box to create the link + code together with the account.
add_action( 'user_new_form', function ( $context ) {
	if ( 'add-new-user' !== $context || ! current_user_can( 'edit_users' ) ) {
		return;
	}
	?>
	<h2><?php esc_html_e( 'Bağlantı ve kodla giriş', 'kaihl-yf' ); ?></h2>
	<table class="form-table" role="presentation"><tr>
		<th scope="row"><?php esc_html_e( 'Giriş bilgisi', 'kaihl-yf' ); ?></th>
		<td><label><input type="checkbox" name="kyf_access_new" value="1" checked> <?php esc_html_e( 'Bu kullanıcı için giriş bağlantısı ve kod oluştur', 'kaihl-yf' ); ?></label>
		<p class="description"><?php esc_html_e( 'Kullanıcı şifre yerine bu bağlantı ve kodla girer. Yukarıdaki "Kullanıcıya bildirim gönder" kutusunun işaretini kaldırmanız önerilir.', 'kaihl-yf' ); ?></p></td>
	</tr></table>
	<?php
} );

add_action( 'user_register', function ( $user_id ) {
	// Only from the admin "Add New User" form (its nonce is checked by core before this runs).
	if ( ! is_admin() || ! current_user_can( 'edit_users' ) || empty( $_POST['kyf_access_new'] ) || empty( $_POST['_wpnonce_create-user'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	kyf_access_stash( $user_id, kyf_access_generate( $user_id ) );
} );

// User profile (edited by an administrator): status and buttons.
function kyf_access_profile_box( $user ) {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$enabled = kyf_access_enabled( $user->ID );
	$created = (int) get_user_meta( $user->ID, KYF_ACCESS_CREATED, true );
	$used    = (int) get_user_meta( $user->ID, KYF_ACCESS_USED, true );
	$locked  = (int) get_user_meta( $user->ID, KYF_ACCESS_LOCKED, true );
	$fmt     = get_option( 'date_format' ) . ' H:i';
	?>
	<h2 id="kyf-access"><?php esc_html_e( 'Bağlantı ve kodla giriş', 'kaihl-yf' ); ?></h2>
	<table class="form-table" role="presentation"><tr>
		<th scope="row"><?php esc_html_e( 'Durum', 'kaihl-yf' ); ?></th>
		<td>
			<?php if ( $enabled ) : ?>
				<p><strong><?php esc_html_e( 'Açık', 'kaihl-yf' ); ?></strong> — <?php
				/* translators: %s: date */
				printf( esc_html__( 'oluşturulma: %s', 'kaihl-yf' ), esc_html( wp_date( $fmt, $created ) ) );
				if ( $used ) {
					/* translators: %s: date */
					echo ' · ' . sprintf( esc_html__( 'son giriş: %s', 'kaihl-yf' ), esc_html( wp_date( $fmt, $used ) ) );
				}
				?></p>
				<?php if ( $locked > time() ) : ?>
					<p class="description" style="color:#b32d2e"><?php esc_html_e( 'Çok sayıda hatalı kod girildiği için hesap geçici olarak kilitli. Yeni kod oluşturmak kilidi kaldırır.', 'kaihl-yf' ); ?></p>
				<?php endif; ?>
				<?php if ( user_can( $user, 'manage_options' ) ) : ?>
					<p class="description"><?php esc_html_e( 'Yönetici hesapları şifreyle de giriş yapabilir.', 'kaihl-yf' ); ?></p>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Bu kullanıcı yalnızca bağlantı ve kodla girebilir; şifreyle giriş ve şifre sıfırlama kapalıdır.', 'kaihl-yf' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Kapalı — kullanıcı normal şifresiyle giriş yapar.', 'kaihl-yf' ); ?></p>
			<?php endif; ?>
			<p>
				<label for="kyf_access_action"><?php esc_html_e( 'İşlem', 'kaihl-yf' ); ?></label>
				<select name="kyf_access_action" id="kyf_access_action">
					<option value=""><?php esc_html_e( '— Değişiklik yok —', 'kaihl-yf' ); ?></option>
					<option value="generate"><?php echo $enabled ? esc_html__( 'Yeni bağlantı ve kod oluştur (eskisi geçersiz olur)', 'kaihl-yf' ) : esc_html__( 'Bağlantı ve kod oluştur', 'kaihl-yf' ); ?></option>
					<?php if ( $enabled ) : ?>
						<option value="disable"><?php esc_html_e( 'Erişimi kapat', 'kaihl-yf' ); ?></option>
					<?php endif; ?>
				</select>
			</p>
			<p class="description"><?php esc_html_e( 'Seçimi yaptıktan sonra sayfanın altındaki "Kullanıcıyı güncelle" düğmesine basın.', 'kaihl-yf' ); ?></p>
		</td>
	</tr></table>
	<?php
}
add_action( 'edit_user_profile', 'kyf_access_profile_box' );
add_action( 'show_user_profile', 'kyf_access_profile_box' );

function kyf_access_profile_save( $user_id ) {
	// Runs inside core's profile update, after its nonce check (update-user_{id}).
	if ( ! current_user_can( 'edit_users' ) || empty( $_POST['kyf_access_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	check_admin_referer( 'update-user_' . $user_id );
	$action = sanitize_key( wp_unslash( $_POST['kyf_access_action'] ) );
	if ( 'generate' === $action ) {
		kyf_access_stash( $user_id, kyf_access_generate( $user_id ) );
	} elseif ( 'disable' === $action ) {
		kyf_access_disable( $user_id );
	}
}
add_action( 'edit_user_profile_update', 'kyf_access_profile_save' );
add_action( 'personal_options_update', 'kyf_access_profile_save' );

// Show the new link + code once, with a ready-to-send message.
add_action( 'admin_notices', function () {
	$key  = 'kyf_access_show_' . get_current_user_id();
	$data = get_transient( $key );
	if ( ! $data ) {
		return;
	}
	delete_transient( $key );
	$user = get_userdata( $data['user'] );
	$name = $user ? $user->display_name : '';
	/* translators: 1: name, 2: link, 3: code */
	$message = sprintf( __( "Merhaba %1\$s,\n\nKAIHL Youth Forum yönetim paneline giriş bağlantınız:\n%2\$s\n\nGiriş kodunuz: %3\$s\n\nBağlantıyı açtığınızda kod istenecek. Bu bilgileri kimseyle paylaşmayın.", 'kaihl-yf' ), $name, $data['url'], $data['code'] );
	?>
	<div class="notice notice-success kyf-access-notice">
		<p><strong><?php
		/* translators: %s: user name */
		printf( esc_html__( '%s için giriş bilgisi oluşturuldu.', 'kaihl-yf' ), esc_html( $name ) );
		?></strong> <?php esc_html_e( 'Bu bilgiler yalnızca şimdi gösteriliyor; sayfadan ayrılmadan kopyalayıp kişiye iletin.', 'kaihl-yf' ); ?></p>
		<p><label><?php esc_html_e( 'Giriş bağlantısı', 'kaihl-yf' ); ?><br><input type="text" class="large-text code" readonly value="<?php echo esc_attr( $data['url'] ); ?>" onclick="this.select()"></label></p>
		<p><label><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?><br><input type="text" class="regular-text code" readonly value="<?php echo esc_attr( $data['code'] ); ?>" onclick="this.select()" style="font-size:20px;letter-spacing:.12em"></label></p>
		<p><label><?php esc_html_e( 'Gönderilecek hazır mesaj', 'kaihl-yf' ); ?><br><textarea class="large-text" rows="7" readonly onclick="this.select()"><?php echo esc_textarea( $message ); ?></textarea></label></p>
	</div>
	<?php
} );

// Users list: a column showing who uses link + code.
add_filter( 'manage_users_columns', function ( $cols ) {
	if ( current_user_can( 'edit_users' ) ) {
		$cols['kyf_access'] = __( 'Bağlantı + kod', 'kaihl-yf' );
	}
	return $cols;
} );
add_filter( 'manage_users_custom_column', function ( $out, $col, $user_id ) {
	if ( 'kyf_access' !== $col ) {
		return $out;
	}
	return kyf_access_enabled( $user_id ) ? '✓ ' . esc_html__( 'Açık', 'kaihl-yf' ) : '—';
}, 10, 3 );

/* ======================================================================
 * The link: wp-login.php?action=kyf_access&t=… asks for the code
 * ==================================================================== */

function kyf_access_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

function kyf_access_ip_key() {
	return 'kyf_access_ip_' . md5( kyf_access_ip() );
}

function kyf_access_user_by_token( $token ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{40}$/', $token ) ) {
		return null;
	}
	$users = get_users( [
		'meta_key'   => KYF_ACCESS_TOKEN, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value' => hash( 'sha256', $token ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'number'     => 1,
	] );
	return $users ? $users[0] : null;
}

add_action( 'login_form_kyf_access', function () {
	nocache_headers();
	header( 'Referrer-Policy: no-referrer' ); // the link must not leak to other sites
	$token = isset( $_REQUEST['t'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user  = kyf_access_user_by_token( $token );
	$error = '';

	if ( ! $user ) {
		$error = __( 'Bu giriş bağlantısı geçersiz veya artık kullanılmıyor. Yeni bağlantı için yöneticinize başvurun.', 'kaihl-yf' );
	} elseif ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ip_fails = (int) get_transient( kyf_access_ip_key() );
		$locked   = (int) get_user_meta( $user->ID, KYF_ACCESS_LOCKED, true );
		if ( ! isset( $_POST['kyf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kyf_nonce'] ) ), 'kyf_access_' . $token ) ) {
			$error = __( 'Sayfanın süresi doldu. Lütfen kodu tekrar girin.', 'kaihl-yf' );
		} elseif ( $ip_fails >= KYF_IP_FAIL_MAX || $locked > time() ) {
			$error = __( 'Çok fazla hatalı deneme yapıldı. Lütfen daha sonra tekrar deneyin.', 'kaihl-yf' );
		} else {
			$code = isset( $_POST['kyf_code'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['kyf_code'] ) ) ) : '';
			$hash = (string) get_user_meta( $user->ID, KYF_ACCESS_CODE, true );
			if ( KYF_CODE_LEN === strlen( $code ) && '' !== $hash && wp_check_password( $code, $hash, $user->ID ) ) {
				delete_user_meta( $user->ID, KYF_ACCESS_FAILS );
				delete_user_meta( $user->ID, KYF_ACCESS_LOCKED );
				update_user_meta( $user->ID, KYF_ACCESS_USED, time() );
				wp_set_current_user( $user->ID );
				wp_set_auth_cookie( $user->ID, ! empty( $_POST['kyf_remember'] ), is_ssl() );
				do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook
				$to = kyf_landing_url( $user );
				wp_safe_redirect( $to );
				exit;
			}
			$fails = (int) get_user_meta( $user->ID, KYF_ACCESS_FAILS, true ) + 1;
			if ( $fails >= KYF_USER_FAIL_MAX ) {
				update_user_meta( $user->ID, KYF_ACCESS_LOCKED, time() + KYF_USER_LOCK_SECS );
				$fails = 0;
			}
			update_user_meta( $user->ID, KYF_ACCESS_FAILS, $fails );
			set_transient( kyf_access_ip_key(), $ip_fails + 1, KYF_IP_LOCK_SECS );
			do_action( 'wp_login_failed', $user->user_login, new WP_Error( 'kyf_access_code' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- lets security plugins count it
			$error = __( 'Kod hatalı. Lütfen tekrar deneyin.', 'kaihl-yf' );
		}
	}

	$errors = new WP_Error();
	if ( $error ) {
		$errors->add( 'kyf_access', $error );
	}
	login_header( __( 'Giriş kodu', 'kaihl-yf' ), '', $errors );
	if ( $user ) :
		?>
		<form name="kyf-access" id="loginform" method="post" action="<?php echo esc_url( kyf_access_url( $token ) ); ?>" autocomplete="off">
			<p class="message"><?php esc_html_e( 'Giriş yapmak için size verilen 6 haneli kodu girin.', 'kaihl-yf' ); ?></p>
			<p>
				<label for="kyf_code"><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?></label>
				<input type="text" name="kyf_code" id="kyf_code" class="input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 -]*" maxlength="9" required autofocus style="font-size:22px;letter-spacing:.15em;text-align:center">
			</p>
			<p class="forgetmenot"><label><input name="kyf_remember" type="checkbox" value="1"> <?php esc_html_e( 'Beni hatırla', 'kaihl-yf' ); ?></label></p>
			<?php wp_nonce_field( 'kyf_access_' . $token, 'kyf_nonce', false ); ?>
			<p class="submit"><input type="submit" class="button button-primary button-large" id="wp-submit" value="<?php esc_attr_e( 'Giriş yap', 'kaihl-yf' ); ?>"></p>
		</form>
		<?php
	endif;
	login_footer( 'kyf_code' );
	exit;
} );

/* ======================================================================
 * "Ekip Üyesi Ekle": only a user name and a role. No e-mail, no name, no password.
 * ==================================================================== */

add_action( 'admin_menu', function () {
	$title = __( 'Ekip Üyesi Ekle', 'kaihl-yf' );
	add_users_page( $title, $title, 'create_users', 'kyf-add-member', 'kyf_render_add_member' );
	add_submenu_page( 'kyf', $title, $title, 'create_users', 'users.php?page=kyf-add-member' );
} );

function kyf_render_add_member() {
	$errors = [
		'empty'  => __( 'Kullanıcı adı girin.', 'kaihl-yf' ),
		'bad'    => __( 'Kullanıcı adında Türkçe karakter kullanmayın; yalnızca İngilizce harf, rakam, nokta, tire ve alt çizgi kullanılabilir (ör. ahmet.yilmaz).', 'kaihl-yf' ),
		'exists' => __( 'Bu kullanıcı adı zaten kullanılıyor.', 'kaihl-yf' ),
		'role'   => __( 'Bir rol seçin.', 'kaihl-yf' ),
		'fail'   => __( 'Hesap oluşturulamadı.', 'kaihl-yf' ),
	];
	$error = isset( $_GET['kyf_error'] ) ? sanitize_key( wp_unslash( $_GET['kyf_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$login = isset( $_GET['login'] ) ? sanitize_user( wp_unslash( $_GET['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Ekip Üyesi Ekle', 'kaihl-yf' ); ?></h1>
		<p><?php esc_html_e( 'Yalnızca bir kullanıcı adı ve rol seçin. E-posta, ad soyad ve parola gerekmez: kayıttan sonra kişiye özel giriş bağlantısı ve 6 haneli kod otomatik oluşturulur.', 'kaihl-yf' ); ?></p>
		<?php if ( isset( $errors[ $error ] ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $errors[ $error ] ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kyf_add_member">
			<?php wp_nonce_field( 'kyf_add_member' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="kyf_login"><?php esc_html_e( 'Kullanıcı adı', 'kaihl-yf' ); ?></label></th>
					<td><input type="text" class="regular-text" id="kyf_login" name="kyf_login" value="<?php echo esc_attr( $login ); ?>" required autofocus autocomplete="off">
					<p class="description"><?php esc_html_e( 'Listede bu adla görünür, ör. ahmet.yilmaz. Kişinin bunu bilmesi gerekmez.', 'kaihl-yf' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="kyf_role"><?php esc_html_e( 'Rol', 'kaihl-yf' ); ?></label></th>
					<td><select id="kyf_role" name="kyf_role" required>
						<option value=""><?php esc_html_e( '— Rol seçin —', 'kaihl-yf' ); ?></option>
						<?php foreach ( array_intersect_key( kyf_member_roles(), get_editable_roles() ) as $slug => $name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Üst Yönetici bütün siteyi yönetir ve ekip üyesi ekleyebilir. Case rolleri yalnızca kendi case\'lerini düzenleyebilir.', 'kaihl-yf' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button( __( 'Ekip üyesini ekle ve kod oluştur', 'kaihl-yf' ) ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_kyf_add_member', function () {
	if ( ! current_user_can( 'create_users' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	check_admin_referer( 'kyf_add_member' );
	$raw   = isset( $_POST['kyf_login'] ) ? trim( wp_unslash( $_POST['kyf_login'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below
	$login = sanitize_user( $raw, true );
	$role  = isset( $_POST['kyf_role'] ) ? sanitize_key( wp_unslash( $_POST['kyf_role'] ) ) : '';
	$back  = function ( $code ) use ( $login ) {
		wp_safe_redirect( add_query_arg( [ 'page' => 'kyf-add-member', 'kyf_error' => $code, 'login' => rawurlencode( $login ) ], admin_url( 'users.php' ) ) );
		exit;
	};
	if ( '' === $raw ) {
		$back( 'empty' );
	}
	if ( $login !== $raw || ! validate_username( $login ) ) {
		$back( 'bad' );
	}
	if ( username_exists( $login ) ) {
		$back( 'exists' );
	}
	$roles = array_intersect_key( kyf_member_roles(), get_editable_roles() );
	if ( ! isset( $roles[ $role ] ) ) {
		$back( 'role' );
	}
	$user_id = wp_insert_user( [
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 64, true, true ), // never shown; login is by link + code
		'user_email'   => '',
		'display_name' => $login,
		'role'         => $role,
	] );
	if ( is_wp_error( $user_id ) ) {
		$back( 'fail' );
	}
	kyf_access_stash( $user_id, kyf_access_generate( $user_id ) );
	wp_safe_redirect( admin_url( 'users.php' ) );
	exit;
} );

// Point WordPress' own "Add New User" button to the simple screen. The full core form stays reachable for administrators.
add_action( 'admin_head-users.php', function () {
	if ( ! current_user_can( 'create_users' ) ) {
		return;
	}
	?>
	<script>document.addEventListener('DOMContentLoaded',function(){var a=document.querySelector('.wrap .page-title-action');if(a&&a.href.indexOf('user-new.php')>-1){a.href=<?php echo wp_json_encode( admin_url( 'users.php?page=kyf-add-member' ) ); ?>;a.textContent=<?php echo wp_json_encode( __( 'Ekip Üyesi Ekle', 'kaihl-yf' ) ); ?>;}});</script>
	<?php
} );

/* ---------- users list: "Yeni kod" and "Erişimi kapat" right in the row ---------- */

add_filter( 'user_row_actions', function ( $actions, $user ) {
	if ( ! current_user_can( 'edit_users' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
		return $actions;
	}
	$link = function ( $do ) use ( $user ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=kyf_access_row&do=' . $do . '&user=' . $user->ID ), 'kyf_access_row_' . $user->ID );
	};
	if ( kyf_access_enabled( $user->ID ) ) {
		$actions['kyf_new']   = '<a href="' . esc_url( $link( 'generate' ) ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Yeni bağlantı ve kod oluşturulsun mu? Eskisi hemen geçersiz olur.', 'kaihl-yf' ) ) ) . ')">' . esc_html__( 'Yeni kod', 'kaihl-yf' ) . '</a>';
		$actions['kyf_close'] = '<a href="' . esc_url( $link( 'disable' ) ) . '" style="color:#b32d2e" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Bu kişinin bağlantı ve kodla girişi kapatılsın mı?', 'kaihl-yf' ) ) ) . ')">' . esc_html__( 'Erişimi kapat', 'kaihl-yf' ) . '</a>';
	} else {
		$actions['kyf_new'] = '<a href="' . esc_url( $link( 'generate' ) ) . '">' . esc_html__( 'Bağlantı ve kod oluştur', 'kaihl-yf' ) . '</a>';
	}
	return $actions;
}, 10, 2 );

add_action( 'admin_post_kyf_access_row', function () {
	$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
	if ( ! $user_id || ! current_user_can( 'edit_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	check_admin_referer( 'kyf_access_row_' . $user_id );
	$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	if ( 'generate' === $do ) {
		kyf_access_stash( $user_id, kyf_access_generate( $user_id ) );
	} elseif ( 'disable' === $do ) {
		kyf_access_disable( $user_id );
	}
	wp_safe_redirect( admin_url( 'users.php' ) );
	exit;
} );

// Accounts made without an e-mail can still be saved from their profile page.
add_action( 'user_profile_update_errors', function ( $errors, $update, $user ) {
	$saved = ( $update && isset( $user->ID ) ) ? get_userdata( $user->ID ) : null;
	if ( $saved && empty( $user->user_email ) && '' === $saved->user_email ) {
		$errors->remove( 'empty_email' );
	}
}, 10, 3 );
