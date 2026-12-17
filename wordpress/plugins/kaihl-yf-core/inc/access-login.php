<?php
/**
 * Bağlantı + tek kullanımlık kod ile panele giriş.
 *
 * - Hesaplar yalnızca yönetim panelinden açılır (Kullanıcılar → Ekip Üyesi Ekle): kullanıcı adı ve rol
 *   yeterli; e-posta, ad soyad ve parola istenmez. Siteden kayıt kapalıdır.
 * - Her ekip üyesinin kişiye özel, kalıcı bir giriş bağlantısı ve 6 haneli, TEK KULLANIMLIK bir kodu vardır.
 *   Kod bir kez kullanılınca silinir; tekrar girmek için yönetici "Yeni kod" oluşturur.
 * - Yönetici, kullanıcılar listesinde bir ekip üyesine tıklayınca yalnızca o kişinin bağlantısını ve
 *   kodunu görür. İkisi de veritabanında şifrelenmiş saklanır (anahtar wp-config.php'deki tuzlardır);
 *   girişte kod ayrıca hash ile doğrulanır.
 * - Yönetici (Administrator) olmayan hesaplar şifreyle giriş yapamaz, şifre sıfırlayamaz.
 * - Deneme sınırı: bir hesapta 5 hatalı koddan sonra 15 dakika, bir IP adresinden 20 hatalı denemeden
 *   sonra 1 saat bekleme.
 * - Kod sayfası sitenin görünümüyle (renkler, yazı tipi, amblem, açık/koyu tema) çizilir.
 */

defined( 'ABSPATH' ) || exit;

const KYF_ACCESS_TOKEN     = 'kyf_access_token';      // sha256 of the link token (lookup)
const KYF_ACCESS_TOKEN_ENC = 'kyf_access_token_enc';  // encrypted link token (shown to admins)
const KYF_ACCESS_CODE      = 'kyf_access_code';       // wp_hash_password() of the code (check)
const KYF_ACCESS_CODE_ENC  = 'kyf_access_code_enc';   // encrypted code (shown to admins until used)
const KYF_ACCESS_FAILS     = 'kyf_access_fails';
const KYF_ACCESS_LOCKED    = 'kyf_access_locked_until';
const KYF_ACCESS_CREATED   = 'kyf_access_created';    // when the current code was made
const KYF_ACCESS_USED      = 'kyf_access_last_used';
const KYF_USER_FAIL_MAX    = 5;
const KYF_USER_LOCK_SECS   = 900;
const KYF_IP_FAIL_MAX      = 20;
const KYF_IP_LOCK_SECS     = 3600;
const KYF_CODE_LEN         = 6;   // short is enough: the secret 40-character link is needed too

/* ======================================================================
 * Storage
 * ==================================================================== */

function kyf_crypt_key() {
	return hash( 'sha256', wp_salt( 'auth' ) . '|kyf-access', true );
}

function kyf_encrypt( $plain ) {
	if ( ! function_exists( 'openssl_encrypt' ) ) {
		return 'p:' . $plain;
	}
	$iv  = random_bytes( 12 );
	$tag = '';
	$ct  = openssl_encrypt( $plain, 'aes-256-gcm', kyf_crypt_key(), OPENSSL_RAW_DATA, $iv, $tag );
	return 'g:' . base64_encode( $iv . $tag . $ct ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

function kyf_decrypt( $stored ) {
	if ( ! is_string( $stored ) || strlen( $stored ) < 3 ) {
		return '';
	}
	if ( 0 === strpos( $stored, 'p:' ) ) {
		return substr( $stored, 2 );
	}
	$raw = base64_decode( substr( $stored, 2 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	if ( false === $raw || strlen( $raw ) < 29 || ! function_exists( 'openssl_decrypt' ) ) {
		return '';
	}
	$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', kyf_crypt_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
	return false === $plain ? '' : $plain;
}

function kyf_access_url( $token ) {
	return add_query_arg( [ 'action' => 'kyf_access', 't' => $token ], wp_login_url() );
}

/** A team member is any account that is not an administrator. */
function kyf_is_member( $user ) {
	$user = is_numeric( $user ) ? get_userdata( (int) $user ) : $user;
	return $user instanceof WP_User && ! user_can( $user, 'manage_options' );
}

/** Link (kept) and a fresh one-time code. A link is made only if the user has none yet. */
function kyf_access_new_code( $user_id ) {
	if ( ! get_user_meta( $user_id, KYF_ACCESS_TOKEN, true ) || '' === kyf_decrypt( get_user_meta( $user_id, KYF_ACCESS_TOKEN_ENC, true ) ) ) {
		$token = wp_generate_password( 40, false, false );
		update_user_meta( $user_id, KYF_ACCESS_TOKEN, hash( 'sha256', $token ) );
		update_user_meta( $user_id, KYF_ACCESS_TOKEN_ENC, kyf_encrypt( $token ) );
	}
	$code = '';
	for ( $i = 0; $i < KYF_CODE_LEN; $i++ ) {
		$code .= (string) random_int( 0, 9 );
	}
	update_user_meta( $user_id, KYF_ACCESS_CODE, wp_hash_password( $code ) );
	update_user_meta( $user_id, KYF_ACCESS_CODE_ENC, kyf_encrypt( $code ) );
	update_user_meta( $user_id, KYF_ACCESS_CREATED, time() );
	delete_user_meta( $user_id, KYF_ACCESS_FAILS );
	delete_user_meta( $user_id, KYF_ACCESS_LOCKED );
}

/** What the admin sees: the user's link and current code ('' when used or not made yet). */
function kyf_access_info( $user_id ) {
	$token = kyf_decrypt( get_user_meta( $user_id, KYF_ACCESS_TOKEN_ENC, true ) );
	return [
		'url'     => $token ? kyf_access_url( $token ) : '',
		'code'    => kyf_decrypt( get_user_meta( $user_id, KYF_ACCESS_CODE_ENC, true ) ),
		'created' => (int) get_user_meta( $user_id, KYF_ACCESS_CREATED, true ),
		'used'    => (int) get_user_meta( $user_id, KYF_ACCESS_USED, true ),
		'locked'  => (int) get_user_meta( $user_id, KYF_ACCESS_LOCKED, true ) > time(),
	];
}

function kyf_access_consume( $user_id ) {
	delete_user_meta( $user_id, KYF_ACCESS_CODE );
	delete_user_meta( $user_id, KYF_ACCESS_CODE_ENC );
	delete_user_meta( $user_id, KYF_ACCESS_FAILS );
	delete_user_meta( $user_id, KYF_ACCESS_LOCKED );
	update_user_meta( $user_id, KYF_ACCESS_USED, time() );
}

/* ======================================================================
 * Accounts only from the admin panel; members only by link + code
 * ==================================================================== */

add_filter( 'pre_option_users_can_register', '__return_zero' );
add_action( 'login_form_register', function () {
	wp_safe_redirect( wp_login_url() );
	exit;
} );

add_filter( 'authenticate', function ( $user ) {
	if ( kyf_is_member( $user ) ) {
		return new WP_Error( 'kyf_access_only', __( 'Bu hesap yalnızca size verilen giriş bağlantısı ve kodla açılabilir.', 'kaihl-yf' ) );
	}
	return $user;
}, 100 );
add_filter( 'allow_password_reset', function ( $allow, $user_id ) {
	return kyf_is_member( $user_id ) ? false : $allow;
}, 10, 2 );
add_filter( 'wp_is_application_passwords_available_for_user', function ( $available, $user ) {
	return kyf_is_member( $user ) ? false : $available;
}, 10, 2 );

/* ======================================================================
 * Admin: "Ekip Üyesi Ekle" and the member page (link + code only)
 * ==================================================================== */

function kyf_member_url( $user_id ) {
	return admin_url( 'users.php?page=kyf-member&user=' . (int) $user_id );
}

add_action( 'admin_menu', function () {
	$title = __( 'Ekip Üyesi Ekle', 'kaihl-yf' );
	add_users_page( $title, $title, 'create_users', 'kyf-add-member', 'kyf_render_add_member' );
	add_submenu_page( 'kyf', $title, $title, 'create_users', 'users.php?page=kyf-add-member' );
	add_users_page( __( 'Ekip üyesi', 'kaihl-yf' ), __( 'Ekip üyesi', 'kaihl-yf' ), 'edit_users', 'kyf-member', 'kyf_render_member' );
} );
add_action( 'admin_menu', function () {
	remove_submenu_page( 'users.php', 'kyf-member' ); // reachable by clicking a user, not from the menu
}, 999 );
add_action( 'load-users_page_kyf-member', function () {
	global $title;
	$title = __( 'Ekip üyesi', 'kaihl-yf' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the hidden page has no menu title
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
		<p><?php esc_html_e( 'Yalnızca bir kullanıcı adı ve rol seçin. Kişiye özel giriş bağlantısı ve tek kullanımlık 6 haneli kod otomatik oluşturulur.', 'kaihl-yf' ); ?></p>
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
			<?php submit_button( __( 'Ekip üyesini ekle', 'kaihl-yf' ) ); ?>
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
		'user_pass'    => wp_generate_password( 64, true, true ), // never used: members sign in by link + code
		'user_email'   => '',
		'display_name' => $login,
		'role'         => $role,
	] );
	if ( is_wp_error( $user_id ) ) {
		$back( 'fail' );
	}
	kyf_access_new_code( $user_id );
	wp_safe_redirect( kyf_member_url( $user_id ) );
	exit;
} );

/** Ready-to-send text with the user's link and current code. */
function kyf_access_message( $user, $info ) {
	$roles = kyf_member_roles();
	$role  = '';
	foreach ( (array) $user->roles as $slug ) {
		if ( isset( $roles[ $slug ] ) ) {
			$role = $roles[ $slug ];
		}
	}
	$lines = [
		__( 'Merhaba,', 'kaihl-yf' ),
		'',
		__( 'KAIHL Youth Forum yönetim paneline giriş bilgileriniz:', 'kaihl-yf' ),
		'',
		/* translators: %s: login link */
		sprintf( __( 'Giriş bağlantısı: %s', 'kaihl-yf' ), $info['url'] ),
		/* translators: %s: code */
		sprintf( __( 'Kod: %s', 'kaihl-yf' ), $info['code'] ),
	];
	if ( $role ) {
		/* translators: %s: role name */
		$lines[] = sprintf( __( 'Rolünüz: %s', 'kaihl-yf' ), $role );
	}
	$lines[] = '';
	$lines[] = __( 'Bağlantıyı açın ve kodu girin. Kod yalnızca bir kez kullanılabilir; tekrar giriş yapmanız gerekirse yeni kod isteyin. Bu bilgileri kimseyle paylaşmayın.', 'kaihl-yf' );
	return implode( "\n", $lines );
}

/** The member page: only the user's link and code (and a button for a new code). */
function kyf_render_member() {
	$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user    = get_userdata( $user_id );
	if ( ! $user || ! kyf_is_member( $user ) || ! current_user_can( 'edit_user', $user_id ) ) {
		wp_die( esc_html__( 'Bu kullanıcı bulunamadı.', 'kaihl-yf' ) );
	}
	$info = kyf_access_info( $user_id );
	$fmt  = get_option( 'date_format' ) . ' H:i';
	?>
	<div class="wrap kyf-member">
		<h1><?php echo esc_html( $user->user_login ); ?></h1>
		<style>
			.kyf-member .kyf-field { max-width: 760px; margin: 22px 0; }
			.kyf-member .kyf-field label { display: block; font-weight: 600; margin-bottom: 6px; }
			.kyf-member .kyf-row { display: flex; gap: 8px; align-items: center; }
			.kyf-member .kyf-row input { flex: 1; font-family: Menlo, Consolas, monospace; }
			.kyf-member .kyf-code { flex: 0 1 240px !important; font-size: 30px !important; letter-spacing: .28em; text-align: center; }
			.kyf-member .kyf-used { font-size: 15px; color: #646970; }
		</style>
		<div class="kyf-field">
			<label for="kyf-link"><?php esc_html_e( 'Giriş bağlantısı', 'kaihl-yf' ); ?></label>
			<div class="kyf-row">
				<input type="text" id="kyf-link" readonly value="<?php echo esc_attr( $info['url'] ); ?>" onclick="this.select()">
				<button type="button" class="button" data-kyf-copy="kyf-link"><?php esc_html_e( 'Kopyala', 'kaihl-yf' ); ?></button>
			</div>
		</div>
		<div class="kyf-field">
			<label for="kyf-code"><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?></label>
			<?php if ( '' !== $info['code'] ) : ?>
				<div class="kyf-row">
					<input type="text" id="kyf-code" class="kyf-code" readonly value="<?php echo esc_attr( $info['code'] ); ?>" onclick="this.select()">
					<button type="button" class="button" data-kyf-copy="kyf-code"><?php esc_html_e( 'Kopyala', 'kaihl-yf' ); ?></button>
				</div>
				<?php if ( $info['locked'] ) : ?>
					<p class="description" style="color:#b32d2e"><?php esc_html_e( 'Çok sayıda hatalı kod girildiği için geçici olarak kilitli. Yeni kod oluşturmak kilidi kaldırır.', 'kaihl-yf' ); ?></p>
				<?php endif; ?>
			</div>
			<div class="kyf-field">
				<label for="kyf-message"><?php esc_html_e( 'Kişiye gönderilecek hazır mesaj', 'kaihl-yf' ); ?></label>
				<textarea id="kyf-message" class="large-text" rows="11" readonly onclick="this.select()"><?php echo esc_textarea( kyf_access_message( $user, $info ) ); ?></textarea>
				<p><button type="button" class="button button-primary" data-kyf-copy="kyf-message"><?php esc_html_e( 'Mesajı kopyala', 'kaihl-yf' ); ?></button></p>
			<?php else : ?>
				<p class="kyf-used"><?php
				if ( $info['used'] ) {
					/* translators: %s: date */
					printf( esc_html__( 'Kod kullanıldı (%s). Tekrar giriş için yeni kod oluşturun.', 'kaihl-yf' ), esc_html( wp_date( $fmt, $info['used'] ) ) );
				} else {
					esc_html_e( 'Henüz kod yok.', 'kaihl-yf' );
				}
				?></p>
			<?php endif; ?>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kyf_new_code">
			<input type="hidden" name="user" value="<?php echo (int) $user_id; ?>">
			<?php wp_nonce_field( 'kyf_new_code_' . $user_id ); ?>
			<button type="submit" id="kyf-new-code" class="button <?php echo '' === $info['code'] ? 'button-primary' : ''; ?>" <?php echo '' !== $info['code'] ? 'onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Yeni kod oluşturulsun mu? Mevcut kod geçersiz olur.', 'kaihl-yf' ) ) ) . ')"' : ''; ?>><?php esc_html_e( 'Yeni kod oluştur', 'kaihl-yf' ); ?></button>
		</form>
		<script>
			document.querySelectorAll('[data-kyf-copy]').forEach(function (b) {
				b.addEventListener('click', function () {
					var f = document.getElementById(b.dataset.kyfCopy), t = b.textContent;
					f.select();
					(navigator.clipboard ? navigator.clipboard.writeText(f.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
					b.textContent = <?php echo wp_json_encode( __( 'Kopyalandı', 'kaihl-yf' ) ); ?>;
					setTimeout(function () { b.textContent = t; }, 1500);
				});
			});
		</script>
	</div>
	<?php
}

add_action( 'admin_post_kyf_new_code', function () {
	$user_id = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0;
	if ( ! $user_id || ! kyf_is_member( $user_id ) || ! current_user_can( 'edit_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	check_admin_referer( 'kyf_new_code_' . $user_id );
	kyf_access_new_code( $user_id );
	wp_safe_redirect( kyf_member_url( $user_id ) );
	exit;
} );

// Clicking a team member anywhere (users list, "Edit") opens the member page instead of the full profile.
add_filter( 'get_edit_user_link', function ( $link, $user_id ) {
	return ( (int) $user_id !== get_current_user_id() && kyf_is_member( $user_id ) && current_user_can( 'edit_users' ) ) ? kyf_member_url( $user_id ) : $link;
}, 10, 2 );
add_action( 'load-user-edit.php', function () {
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $user_id && $user_id !== get_current_user_id() && kyf_is_member( $user_id ) && current_user_can( 'edit_user', $user_id ) ) {
		wp_safe_redirect( kyf_member_url( $user_id ) );
		exit;
	}
} );

// Point WordPress' own "Add New User" button to the simple screen.
add_action( 'admin_head-users.php', function () {
	if ( ! current_user_can( 'create_users' ) ) {
		return;
	}
	?>
	<script>document.addEventListener('DOMContentLoaded',function(){var a=document.querySelector('.wrap .page-title-action');if(a&&a.href.indexOf('user-new.php')>-1){a.href=<?php echo wp_json_encode( admin_url( 'users.php?page=kyf-add-member' ) ); ?>;a.textContent=<?php echo wp_json_encode( __( 'Ekip Üyesi Ekle', 'kaihl-yf' ) ); ?>;}});</script>
	<?php
} );

// Users list: whether a code is waiting.
add_filter( 'manage_users_columns', function ( $cols ) {
	if ( current_user_can( 'edit_users' ) ) {
		$cols['kyf_access'] = __( 'Giriş kodu', 'kaihl-yf' );
	}
	return $cols;
} );
add_filter( 'manage_users_custom_column', function ( $out, $col, $user_id ) {
	if ( 'kyf_access' !== $col ) {
		return $out;
	}
	if ( ! kyf_is_member( $user_id ) ) {
		return '—';
	}
	return get_user_meta( $user_id, KYF_ACCESS_CODE, true ) ? esc_html__( 'Hazır', 'kaihl-yf' ) : esc_html__( 'Kullanıldı / yok', 'kaihl-yf' );
}, 10, 3 );

/* ======================================================================
 * The link: wp-login.php?action=kyf_access&t=… asks for the code
 * ==================================================================== */

function kyf_access_ip_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	return 'kyf_access_ip_' . md5( $ip );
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
	header( 'X-Robots-Tag: noindex, nofollow' );
	$token = isset( $_REQUEST['t'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user  = kyf_access_user_by_token( $token );
	$state = 'form';
	$error = '';

	if ( ! $user || ! kyf_is_member( $user ) ) {
		$state = 'invalid';
	} elseif ( ! get_user_meta( $user->ID, KYF_ACCESS_CODE, true ) ) {
		$state = 'used';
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
				kyf_access_consume( $user->ID ); // one-time: the code is gone now
				wp_set_current_user( $user->ID );
				wp_set_auth_cookie( $user->ID, ! empty( $_POST['kyf_remember'] ), is_ssl() );
				do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook
				wp_safe_redirect( kyf_landing_url( $user ) );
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
	kyf_render_gate( $state, $token, $error );
	exit;
} );

/** The code page, drawn with the site's own look (colours, Inter, emblem, light/dark). */
function kyf_render_gate( $state, $token, $error ) {
	$theme_ready = function_exists( 'yf' ) && function_exists( 'yf_img' );
	$emblem      = $theme_ready ? yf_img( yf( 'emblem' ) ) : null;
	$strong      = $theme_ready ? yf( 'wordmark_strong' ) : 'KAIHL';
	$rest        = $theme_ready ? yf( 'wordmark_rest' ) : 'YOUTH FORUM';
	$home        = home_url( '/' );
	if ( 'invalid' === $state ) {
		status_header( 404 );
	}
	?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#191329">
<title><?php echo esc_html( __( 'Giriş', 'kaihl-yf' ) . ' · KAIHL Youth Forum' ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&amp;display=swap&amp;subset=latin-ext">
<script>try{var t=localStorage.getItem("yf-theme");document.documentElement.dataset.theme=t==="light"?"light":"dark"}catch(e){document.documentElement.dataset.theme="dark"}</script>
<style>
:root{--ink:#191329;--gold:#b08a35;--gold-soft:#d3b875;--paper:#eee7d8;--paper-2:#f6f2e9;--lilac-soft:#c7bfd2;--ease:cubic-bezier(.2,.7,.2,1);
  --bg:var(--ink);--fg:var(--paper);--muted:var(--lilac-soft);--card:rgba(255,255,255,.035);--line:rgba(238,231,216,.16);--field:rgba(255,255,255,.05);--kicker:var(--gold-soft)}
html[data-theme="light"]{--bg:var(--paper-2);--fg:var(--ink);--muted:#5d5470;--card:#fff;--line:rgba(25,19,41,.14);--field:#faf7f0;--kicker:#8b6d34}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{min-height:100svh;display:grid;place-items:center;padding:32px 18px;background:var(--bg);color:var(--fg);font-family:'Inter',Arial,sans-serif;-webkit-font-smoothing:antialiased;
  background-image:radial-gradient(ellipse 70% 55% at 50% 0%,rgba(68,60,104,.55),transparent 70%)}
html[data-theme="light"] body{background-image:radial-gradient(ellipse 70% 55% at 50% 0%,rgba(176,138,53,.12),transparent 70%)}
.gate{width:100%;max-width:420px;text-align:center;animation:rise .7s var(--ease) both}
@keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.gate{animation:none}}
.brand{display:inline-flex;align-items:center;gap:12px;color:inherit;text-decoration:none;margin-bottom:34px}
.brand img{width:58px;height:auto}
.brand span{display:flex;flex-direction:column;align-items:flex-start;line-height:1.05;letter-spacing:.16em;font-size:11px;color:var(--muted)}
.brand strong{font-size:17px;letter-spacing:.22em;color:var(--fg);font-weight:700}
.card{background:var(--card);border:1px solid var(--line);border-radius:22px;padding:34px 30px 30px;backdrop-filter:blur(10px)}
.kicker{margin:0;font-size:11px;font-weight:600;letter-spacing:.26em;text-transform:uppercase;color:var(--kicker)}
h1{margin:12px 0 0;font-size:clamp(28px,7vw,36px);font-weight:300;letter-spacing:-.01em}
.rule{display:block;width:44px;height:1px;margin:18px auto;background:var(--gold)}
.lead{margin:0 0 22px;font-size:15px;line-height:1.55;color:var(--muted)}
.error{margin:0 0 18px;padding:11px 14px;border-radius:12px;font-size:14px;background:rgba(214,85,85,.14);color:#f1b3b3;border:1px solid rgba(214,85,85,.35)}
html[data-theme="light"] .error{color:#9b2c2c;background:#fbeaea}
input.code{width:100%;height:64px;border-radius:16px;border:1px solid var(--line);background:var(--field);color:var(--fg);font:500 30px/1 'Inter',Arial,sans-serif;letter-spacing:.42em;text-indent:.42em;text-align:center;outline:none;transition:border-color .25s ease,box-shadow .25s ease}
input.code:focus{border-color:var(--gold);box-shadow:0 0 0 4px rgba(176,138,53,.18)}
input.code::placeholder{color:var(--muted);opacity:.45}
.remember{display:flex;align-items:center;justify-content:center;gap:8px;margin:16px 0 20px;font-size:13px;color:var(--muted);cursor:pointer}
.remember input{accent-color:var(--gold);width:16px;height:16px}
button{width:100%;min-height:50px;border:0;border-radius:999px;background:var(--gold);color:var(--ink);font:600 15px/1 'Inter',Arial,sans-serif;letter-spacing:.01em;cursor:pointer;transition:transform .25s ease,background-color .25s ease}
button:hover,button:focus-visible{background:#c09a45;transform:translateY(-2px)}
.back{display:inline-block;margin-top:26px;font-size:13px;color:var(--muted);text-decoration:none}
.back:hover{color:var(--fg)}
</style>
</head>
<body>
<main class="gate">
	<a class="brand" href="<?php echo esc_url( $home ); ?>">
		<?php if ( $emblem ) : ?><img src="<?php echo esc_url( $emblem[0] ); ?>" alt=""><?php endif; ?>
		<span><strong><?php echo esc_html( $strong ); ?></strong><?php echo esc_html( $rest ); ?></span>
	</a>
	<div class="card">
		<p class="kicker"><?php esc_html_e( 'Panel girişi', 'kaihl-yf' ); ?></p>
		<?php if ( 'form' === $state ) : ?>
			<h1><?php esc_html_e( 'Giriş kodu', 'kaihl-yf' ); ?></h1>
			<span class="rule" aria-hidden="true"></span>
			<p class="lead"><?php esc_html_e( 'Size verilen 6 haneli kodu girin. Kod yalnızca bir kez kullanılabilir.', 'kaihl-yf' ); ?></p>
			<?php if ( $error ) : ?><p class="error" role="alert"><?php echo esc_html( $error ); ?></p><?php endif; ?>
			<form method="post" action="<?php echo esc_url( kyf_access_url( $token ) ); ?>" autocomplete="off">
				<input class="code" type="text" name="kyf_code" id="kyf_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" placeholder="••••••" required autofocus aria-label="<?php esc_attr_e( 'Kod', 'kaihl-yf' ); ?>">
				<label class="remember"><input type="checkbox" name="kyf_remember" value="1"> <?php esc_html_e( 'Beni hatırla', 'kaihl-yf' ); ?></label>
				<?php wp_nonce_field( 'kyf_access_' . $token, 'kyf_nonce', false ); ?>
				<button type="submit" id="wp-submit"><?php esc_html_e( 'Giriş yap', 'kaihl-yf' ); ?></button>
			</form>
		<?php elseif ( 'used' === $state ) : ?>
			<h1><?php esc_html_e( 'Kod kullanıldı', 'kaihl-yf' ); ?></h1>
			<span class="rule" aria-hidden="true"></span>
			<p class="lead" style="margin:0"><?php esc_html_e( 'Bu bağlantının kodu daha önce kullanıldı. Tekrar giriş yapmak için yöneticinizden yeni bir kod isteyin.', 'kaihl-yf' ); ?></p>
		<?php else : ?>
			<h1><?php esc_html_e( 'Bağlantı geçersiz', 'kaihl-yf' ); ?></h1>
			<span class="rule" aria-hidden="true"></span>
			<p class="lead" style="margin:0"><?php esc_html_e( 'Bu giriş bağlantısı geçersiz veya artık kullanılmıyor. Yeni bağlantı için yöneticinize başvurun.', 'kaihl-yf' ); ?></p>
		<?php endif; ?>
	</div>
	<a class="back" href="<?php echo esc_url( $home ); ?>">← <?php esc_html_e( 'Siteye dön', 'kaihl-yf' ); ?></a>
</main>
</body>
</html>
	<?php
}
