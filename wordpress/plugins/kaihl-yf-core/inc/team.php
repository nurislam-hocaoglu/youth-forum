<?php
/**
 * "Ekip" — every user task in one screen, drawn in the site's look:
 * list of team members, add a member, and per member: link + code + ready message,
 * change role, new code, delete account.
 *
 * Who can do what (checked with WordPress capabilities on every action):
 * - see the team: list_users · add: create_users · change role: promote_user
 * - new code: edit_user · delete: delete_user
 * Üst Yönetici has all of these for team members; nobody can change or delete their own
 * account here, and administrator accounts are never listed or changeable from this screen.
 */

defined( 'ABSPATH' ) || exit;

/** Ekip screens are views of the full-screen Yönetim page (view=team|add|member). */
function kyf_team_url( $args = [] ) {
	return add_query_arg( array_merge( [ 'page' => 'kyf-hub', 'view' => 'team' ], $args ), admin_url( 'admin.php' ) );
}

function kyf_member_url( $user_id ) {
	return kyf_team_url( [ 'view' => 'member', 'user' => (int) $user_id ] );
}

/** Role name of a member (or a note when the role no longer exists). */
function kyf_member_role_name( $user ) {
	$roles = kyf_member_roles();
	foreach ( (array) $user->roles as $slug ) {
		if ( isset( $roles[ $slug ] ) ) {
			return $roles[ $slug ];
		}
	}
	return __( 'Rol yok', 'kaihl-yf' );
}

/** Ready-to-send text with the user's link and current code. */
function kyf_access_message( $user, $info ) {
	$role  = kyf_member_role_name( $user );
	$lines = [
		__( 'Merhaba,', 'kaihl-yf' ),
		'',
		__( 'KAIHL Youth Forum yönetim paneline giriş bilgileriniz:', 'kaihl-yf' ),
		'',
		/* translators: %s: login link */
		sprintf( __( 'Giriş bağlantısı: %s', 'kaihl-yf' ), $info['url'] ),
		/* translators: %s: code */
		sprintf( __( 'Kod: %s', 'kaihl-yf' ), $info['code'] ),
		/* translators: %s: role name */
		sprintf( __( 'Rolünüz: %s', 'kaihl-yf' ), $role ),
		'',
		__( 'Bağlantıyı açın ve kodu girin. Kod yalnızca bir kez kullanılabilir; tekrar giriş yapmanız gerekirse yeni kod isteyin. Bu bilgileri kimseyle paylaşmayın.', 'kaihl-yf' ),
	];
	return implode( "\n", $lines );
}

/** Team members (everyone but administrators), Üst Yönetici first, then by case number. */
function kyf_team_members() {
	$users = get_users( [ 'role__not_in' => [ 'administrator' ], 'orderby' => 'login' ] );
	$order = array_flip( array_keys( kyf_member_roles() ) );
	usort( $users, function ( $a, $b ) use ( $order ) {
		$ra = isset( $a->roles[0], $order[ $a->roles[0] ] ) ? $order[ $a->roles[0] ] : 999;
		$rb = isset( $b->roles[0], $order[ $b->roles[0] ] ) ? $order[ $b->roles[0] ] : 999;
		return $ra <=> $rb ?: strcasecmp( $a->user_login, $b->user_login );
	} );
	return $users;
}

/* ======================================================================
 * Menu, redirects from the WordPress user screens
 * ==================================================================== */

add_action( 'admin_menu', function () {
	add_users_page( __( 'Ekip', 'kaihl-yf' ), __( 'Ekip', 'kaihl-yf' ), 'list_users', 'kyf-team', '__return_null' );
	add_submenu_page( 'kyf', __( 'Ekip', 'kaihl-yf' ), __( 'Ekip', 'kaihl-yf' ), 'list_users', 'admin.php?page=kyf-hub&view=team' );
	if ( ! current_user_can( 'manage_options' ) ) {
		remove_submenu_page( 'users.php', 'users.php' );
		remove_submenu_page( 'users.php', 'user-new.php' );
	}
} );

// Old address of the Ekip screen.
add_action( 'load-users_page_kyf-team', function () {
	$keep = array_intersect_key( wp_unslash( $_GET ), [ 'view' => 1, 'user' => 1, 'msg' => 1, 'err' => 1 ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	wp_safe_redirect( kyf_team_url( array_map( 'sanitize_key', $keep ) ) );
	exit;
} );

// Üst Yönetici works only in "Ekip"; administrators keep the WordPress screens too.
add_action( 'load-users.php', function () {
	if ( ! current_user_can( 'manage_options' ) && empty( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( kyf_team_url() );
		exit;
	}
} );
add_action( 'load-user-new.php', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( kyf_team_url( [ 'view' => 'add' ] ) );
		exit;
	}
} );
add_action( 'load-user-edit.php', function () {
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $user_id && $user_id !== get_current_user_id() && kyf_is_member( $user_id ) && current_user_can( 'edit_user', $user_id ) ) {
		wp_safe_redirect( kyf_member_url( $user_id ) );
		exit;
	}
} );
add_filter( 'get_edit_user_link', function ( $link, $user_id ) {
	return ( (int) $user_id !== get_current_user_id() && kyf_is_member( $user_id ) && current_user_can( 'list_users' ) ) ? kyf_member_url( $user_id ) : $link;
}, 10, 2 );

// Administrators' WordPress user list: its "Add New" button opens the team form; a column shows the code state.
add_action( 'admin_head-users.php', function () {
	if ( ! current_user_can( 'create_users' ) ) {
		return;
	}
	?>
	<script>document.addEventListener('DOMContentLoaded',function(){var a=document.querySelector('.wrap .page-title-action');if(a&&a.href.indexOf('user-new.php')>-1){a.href=<?php echo wp_json_encode( kyf_team_url( [ 'view' => 'add' ] ) ); ?>;a.textContent=<?php echo wp_json_encode( __( 'Ekip Üyesi Ekle', 'kaihl-yf' ) ); ?>;}});</script>
	<?php
} );
add_filter( 'manage_users_columns', function ( $cols ) {
	$cols['kyf_access'] = __( 'Giriş kodu', 'kaihl-yf' );
	return $cols;
} );
add_filter( 'manage_users_custom_column', function ( $out, $col, $user_id ) {
	if ( 'kyf_access' !== $col ) {
		return $out;
	}
	return kyf_is_member( $user_id ) ? esc_html( kyf_code_state( $user_id )[1] ) : '—';
}, 10, 3 );

/** [css modifier, label] for a member's code. */
function kyf_code_state( $user_id ) {
	$info = kyf_access_info( $user_id );
	if ( $info['locked'] ) {
		return [ 'warn', __( 'Kilitli', 'kaihl-yf' ) ];
	}
	if ( '' !== $info['code'] ) {
		return [ 'ok', __( 'Kod hazır', 'kaihl-yf' ) ];
	}
	return [ '', $info['used'] ? __( 'Kod kullanıldı', 'kaihl-yf' ) : __( 'Kod yok', 'kaihl-yf' ) ];
}

/* ======================================================================
 * Actions
 * ==================================================================== */

/** Where an action was started: 'hub' = a form on the Yönetim page, 'from' = a member page opened from it. */
function kyf_team_origin( $key ) {
	return isset( $_REQUEST[ $key ] ) && 'hub' === sanitize_key( wp_unslash( $_REQUEST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the page to return to
}

function kyf_team_back( $args ) {
	$member = isset( $args['view'] ) && 'member' === $args['view'];
	if ( function_exists( 'kyf_hub_url' ) && ( kyf_team_origin( 'back' ) || kyf_team_origin( 'from' ) ) ) {
		// a new member opens on their page (link, code, message); a member page stays a member page
		if ( $member && ( kyf_team_origin( 'from' ) || ( isset( $args['msg'] ) && 'added' === $args['msg'] ) ) ) {
			$args['from'] = 'hub';
		} else {
			$case = 0;
			if ( isset( $args['user'] ) ) {
				$case = kyf_user_case_id( get_userdata( (int) $args['user'] ) );
			} elseif ( isset( $_POST['kyf_role'] ) && preg_match( '/^kyf_case_(\d+)$/', sanitize_key( wp_unslash( $_POST['kyf_role'] ) ), $m ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the action
				$case = (int) $m[1];
			}
			$keep = array_intersect_key( $args, [ 'msg' => 1, 'err' => 1 ] );
			wp_safe_redirect( kyf_hub_url( $keep ) . ( $case ? '#case-' . $case : '' ) );
			exit;
		}
	}
	wp_safe_redirect( kyf_team_url( $args ) );
	exit;
}

function kyf_team_roles_for_current_user() {
	return array_intersect_key( kyf_member_roles(), get_editable_roles() );
}

add_action( 'admin_post_kyf_team_add', function () {
	if ( ! current_user_can( 'create_users' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	check_admin_referer( 'kyf_team_add' );
	$raw   = isset( $_POST['kyf_login'] ) ? trim( wp_unslash( $_POST['kyf_login'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below
	$login = sanitize_user( $raw, true );
	$role  = isset( $_POST['kyf_role'] ) ? sanitize_key( wp_unslash( $_POST['kyf_role'] ) ) : '';
	$err   = '';
	if ( '' === $raw ) {
		$err = 'empty';
	} elseif ( $login !== $raw || ! validate_username( $login ) ) {
		$err = 'bad';
	} elseif ( username_exists( $login ) ) {
		$err = 'exists';
	} elseif ( ! isset( kyf_team_roles_for_current_user()[ $role ] ) ) {
		$err = 'role';
	}
	if ( $err ) {
		kyf_team_back( [ 'view' => 'add', 'err' => $err, 'login' => rawurlencode( $login ), 'role' => $role ] );
	}
	$user_id = wp_insert_user( [
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 64, true, true ), // never used: members sign in by link + code
		'user_email'   => '',
		'display_name' => $login,
		'role'         => $role,
	] );
	if ( is_wp_error( $user_id ) ) {
		kyf_team_back( [ 'view' => 'add', 'err' => 'fail' ] );
	}
	kyf_access_new_code( $user_id );
	kyf_team_back( [ 'view' => 'member', 'user' => $user_id, 'msg' => 'added' ] );
} );

/** Common checks for actions on one member. Returns the user ID. */
function kyf_team_target( $cap, $nonce ) {
	$user_id = isset( $_POST['user'] ) ? absint( $_POST['user'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked right below
	check_admin_referer( $nonce . '_' . $user_id );
	if ( ! $user_id || ! kyf_is_member( $user_id ) || ! current_user_can( $cap, $user_id ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	return $user_id;
}

add_action( 'admin_post_kyf_team_code', function () {
	$user_id = kyf_team_target( 'edit_user', 'kyf_team_code' );
	kyf_access_new_code( $user_id );
	kyf_team_back( [ 'view' => 'member', 'user' => $user_id, 'msg' => 'code' ] );
} );

add_action( 'admin_post_kyf_team_role', function () {
	$user_id = kyf_team_target( 'promote_user', 'kyf_team_role' );
	$role    = isset( $_POST['kyf_role'] ) ? sanitize_key( wp_unslash( $_POST['kyf_role'] ) ) : '';
	if ( get_current_user_id() === $user_id || ! isset( kyf_team_roles_for_current_user()[ $role ] ) ) {
		kyf_team_back( [ 'view' => 'member', 'user' => $user_id, 'err' => 'role' ] );
	}
	$user = get_userdata( $user_id );
	$user->set_role( $role );
	// Sign them out, so the new permissions apply from their next sign-in.
	WP_Session_Tokens::get_instance( $user_id )->destroy_all();
	kyf_team_back( [ 'view' => 'member', 'user' => $user_id, 'msg' => 'role' ] );
} );

add_action( 'admin_post_kyf_team_delete', function () {
	$user_id = kyf_team_target( 'delete_user', 'kyf_team_delete' );
	if ( get_current_user_id() === $user_id ) {
		kyf_team_back( [ 'view' => 'member', 'user' => $user_id, 'err' => 'self' ] );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $user_id, get_current_user_id() ); // anything they wrote passes to you
	kyf_team_back( [ 'msg' => 'deleted' ] );
} );

/* ======================================================================
 * Screen
 * ==================================================================== */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'users_page_kyf-team' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'kyf-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap&subset=latin-ext', [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'kyf-team', KYF_URL . 'assets/team.css', [ 'kyf-inter' ], KYF_VERSION );
} );

function kyf_render_team() {
	if ( ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'Bu sayfa için yetkiniz yok.', 'kaihl-yf' ) );
	}
	$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msg  = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$err  = isset( $_GET['err'] ) ? sanitize_key( wp_unslash( $_GET['err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$messages = [
		'added'   => __( 'Ekip üyesi eklendi. Aşağıdaki mesajı kopyalayıp kişiye gönderin.', 'kaihl-yf' ),
		'code'    => __( 'Yeni kod oluşturuldu. Eski kod artık geçersiz.', 'kaihl-yf' ),
		'role'    => __( 'Rol değiştirildi. Kişi bir sonraki girişinden itibaren yeni rolle çalışır.', 'kaihl-yf' ),
		'deleted' => __( 'Hesap silindi.', 'kaihl-yf' ),
	];
	$errors = [
		'empty'  => __( 'Kullanıcı adı girin.', 'kaihl-yf' ),
		'bad'    => __( 'Kullanıcı adında Türkçe karakter kullanmayın; yalnızca İngilizce harf, rakam, nokta, tire ve alt çizgi kullanılabilir (ör. ahmet.yilmaz).', 'kaihl-yf' ),
		'exists' => __( 'Bu kullanıcı adı zaten kullanılıyor.', 'kaihl-yf' ),
		'role'   => __( 'Geçerli bir rol seçin. Kendi rolünüzü buradan değiştiremezsiniz.', 'kaihl-yf' ),
		'self'   => __( 'Kendi hesabınızı silemezsiniz.', 'kaihl-yf' ),
		'fail'   => __( 'Hesap oluşturulamadı.', 'kaihl-yf' ),
	];
	echo '<div class="kyf-team">';
	echo '<p class="kt-kicker">KAIHL Youth Forum</p>';
	if ( isset( $messages[ $msg ] ) ) {
		$notice = '<p class="kt-notice" role="status">' . esc_html( $messages[ $msg ] ) . '</p>';
	} elseif ( isset( $errors[ $err ] ) ) {
		$notice = '<p class="kt-notice kt-notice--err" role="alert">' . esc_html( $errors[ $err ] ) . '</p>';
	} else {
		$notice = '';
	}
	if ( 'add' === $view && current_user_can( 'create_users' ) ) {
		kyf_team_view_add( $notice );
	} elseif ( 'member' === $view ) {
		kyf_team_view_member( $notice );
	} else {
		kyf_team_view_list( $notice );
	}
	echo '</div>';
	?>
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
	document.querySelectorAll('tr[data-href]').forEach(function (r) {
		r.addEventListener('click', function (e) { if (!e.target.closest('a')) location.href = r.dataset.href; });
	});
	</script>
	<?php
}

function kyf_team_view_list( $notice ) {
	$members = kyf_team_members();
	?>
	<a class="kt-back" href="<?php echo esc_url( kyf_hub_url() ); ?>">← <?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></a>
	<div class="kt-head">
		<h1><?php esc_html_e( 'Tüm kullanıcılar', 'kaihl-yf' ); ?></h1>
		<?php if ( current_user_can( 'create_users' ) ) : ?>
			<a class="kt-btn" href="<?php echo esc_url( kyf_team_url( [ 'view' => 'add' ] ) ); ?>">+ <?php esc_html_e( 'Ekip üyesi ekle', 'kaihl-yf' ); ?></a>
		<?php endif; ?>
	</div>
	<span class="kt-rule" aria-hidden="true"></span>
	<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built ?>
	<?php if ( ! $members ) : ?>
		<p class="kt-empty"><?php esc_html_e( 'Henüz ekip üyesi yok.', 'kaihl-yf' ); ?></p>
	<?php else : ?>
		<table class="kt-table">
			<thead><tr>
				<th><?php esc_html_e( 'Kullanıcı adı', 'kaihl-yf' ); ?></th>
				<th><?php esc_html_e( 'Rol', 'kaihl-yf' ); ?></th>
				<th><?php esc_html_e( 'Giriş kodu', 'kaihl-yf' ); ?></th>
				<th><?php esc_html_e( 'Son giriş', 'kaihl-yf' ); ?></th>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $members as $m ) :
				$state = kyf_code_state( $m->ID );
				$used  = (int) get_user_meta( $m->ID, KYF_ACCESS_USED, true );
				?>
				<tr data-href="<?php echo esc_url( kyf_member_url( $m->ID ) ); ?>">
					<td class="kt-name"><a href="<?php echo esc_url( kyf_member_url( $m->ID ) ); ?>"><?php echo esc_html( $m->user_login ); ?></a><?php echo get_current_user_id() === $m->ID ? ' <span class="kt-muted">(' . esc_html__( 'siz', 'kaihl-yf' ) . ')</span>' : ''; ?></td>
					<td><?php echo esc_html( kyf_member_role_name( $m ) ); ?></td>
					<td><span class="kt-pill <?php echo $state[0] ? 'kt-pill--' . esc_attr( $state[0] ) : ''; ?>"><?php echo esc_html( $state[1] ); ?></span></td>
					<td class="kt-muted"><?php echo $used ? esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $used ) ) : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}

function kyf_team_view_add( $notice ) {
	$login = isset( $_GET['login'] ) ? sanitize_user( wp_unslash( $_GET['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$role  = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<a class="kt-back" href="<?php echo esc_url( kyf_hub_url() ); ?>">← <?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></a>
	<h1><?php esc_html_e( 'Kullanıcı ekle', 'kaihl-yf' ); ?></h1>
	<span class="kt-rule" aria-hidden="true"></span>
	<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built ?>
	<form class="kt-card kt-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="kyf_team_add">
		<?php wp_nonce_field( 'kyf_team_add' ); ?>
		<div class="kt-field">
			<label for="kyf_login"><?php esc_html_e( 'Kullanıcı adı', 'kaihl-yf' ); ?></label>
			<input type="text" id="kyf_login" name="kyf_login" value="<?php echo esc_attr( $login ); ?>" required autofocus autocomplete="off" placeholder="ahmet.yilmaz">
			<p class="kt-muted"><?php esc_html_e( 'Listede bu adla görünür. E-posta, ad soyad ve parola gerekmez.', 'kaihl-yf' ); ?></p>
		</div>
		<div class="kt-field">
			<label for="kyf_role"><?php esc_html_e( 'Rol', 'kaihl-yf' ); ?></label>
			<select id="kyf_role" name="kyf_role" required>
				<option value=""><?php esc_html_e( '— Rol seçin —', 'kaihl-yf' ); ?></option>
				<?php foreach ( kyf_team_roles_for_current_user() as $slug => $name ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $role, $slug ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="kt-muted"><?php esc_html_e( 'Üst Yönetici bütün siteyi ve ekibi yönetir. Case rolleri yalnızca kendi case\'lerini düzenler.', 'kaihl-yf' ); ?></p>
		</div>
		<button type="submit" id="submit" class="kt-btn"><?php esc_html_e( 'Ekle ve kod oluştur', 'kaihl-yf' ); ?></button>
	</form>
	<?php
}

function kyf_team_view_member( $notice ) {
	$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$user    = get_userdata( $user_id );
	if ( ! $user || ! kyf_is_member( $user ) ) {
		echo '<a class="kt-back" href="' . esc_url( kyf_hub_url() ) . '">← ' . esc_html__( 'Yönetim', 'kaihl-yf' ) . '</a><h1>' . esc_html__( 'Kullanıcı bulunamadı', 'kaihl-yf' ) . '</h1>';
		return;
	}
	$info     = kyf_access_info( $user_id );
	$is_self  = get_current_user_id() === $user_id;
	$can_code = current_user_can( 'edit_user', $user_id );
	$can_role = ! $is_self && current_user_can( 'promote_user', $user_id );
	$can_del  = ! $is_self && current_user_can( 'delete_user', $user_id );
	$current  = isset( $user->roles[0] ) ? $user->roles[0] : '';
	$fmt      = get_option( 'date_format' ) . ' H:i';
	$hub      = kyf_team_origin( 'from' ) && function_exists( 'kyf_hub_url' );
	$from     = $hub ? '<input type="hidden" name="from" value="hub">' : '';
	?>
	<?php if ( $hub ) : ?>
		<a class="kt-back" href="<?php echo esc_url( kyf_hub_url() ); ?>">← <?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></a>
	<?php else : ?>
		<a class="kt-back" href="<?php echo esc_url( kyf_team_url() ); ?>">← <?php esc_html_e( 'Tüm kullanıcılar', 'kaihl-yf' ); ?></a>
	<?php endif; ?>
	<h1><?php echo esc_html( $user->user_login ); ?></h1>
	<p class="kt-sub"><?php echo esc_html( kyf_member_role_name( $user ) ); ?></p>
	<span class="kt-rule" aria-hidden="true"></span>
	<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built ?>

	<div class="kt-grid">
		<section class="kt-card">
			<h2 class="kt-h2"><?php esc_html_e( 'Giriş bilgileri', 'kaihl-yf' ); ?></h2>
			<div class="kt-field">
				<label for="kyf-link"><?php esc_html_e( 'Giriş bağlantısı', 'kaihl-yf' ); ?></label>
				<div class="kt-row">
					<input type="text" id="kyf-link" readonly value="<?php echo esc_attr( $info['url'] ); ?>" onclick="this.select()">
					<button type="button" class="kt-btn kt-btn--ghost" data-kyf-copy="kyf-link"><?php esc_html_e( 'Kopyala', 'kaihl-yf' ); ?></button>
				</div>
			</div>
			<?php if ( '' !== $info['code'] ) : ?>
				<div class="kt-field">
					<label for="kyf-code"><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?></label>
					<div class="kt-row">
						<input type="text" id="kyf-code" class="kt-code" readonly value="<?php echo esc_attr( $info['code'] ); ?>" onclick="this.select()">
						<button type="button" class="kt-btn kt-btn--ghost" data-kyf-copy="kyf-code"><?php esc_html_e( 'Kopyala', 'kaihl-yf' ); ?></button>
					</div>
					<?php if ( $info['locked'] ) : ?>
						<p class="kt-warn"><?php esc_html_e( 'Çok sayıda hatalı kod girildiği için geçici olarak kilitli. Yeni kod oluşturmak kilidi kaldırır.', 'kaihl-yf' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="kt-field">
					<label for="kyf-message"><?php esc_html_e( 'Kişiye gönderilecek hazır mesaj', 'kaihl-yf' ); ?></label>
					<textarea id="kyf-message" rows="10" readonly onclick="this.select()"><?php echo esc_textarea( kyf_access_message( $user, $info ) ); ?></textarea>
				</div>
				<button type="button" class="kt-btn" data-kyf-copy="kyf-message"><?php esc_html_e( 'Mesajı kopyala', 'kaihl-yf' ); ?></button>
			<?php else : ?>
				<div class="kt-field">
					<span class="kt-label"><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?></span>
					<p class="kt-used"><?php
					if ( $info['used'] ) {
						/* translators: %s: date */
						printf( esc_html__( 'Kod kullanıldı (%s). Tekrar giriş için yeni kod oluşturun.', 'kaihl-yf' ), esc_html( wp_date( $fmt, $info['used'] ) ) );
					} else {
						esc_html_e( 'Henüz kod yok.', 'kaihl-yf' );
					}
					?></p>
				</div>
			<?php endif; ?>
		</section>

		<aside class="kt-side">
			<?php if ( $can_code ) : ?>
			<form class="kt-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<h2 class="kt-h2"><?php esc_html_e( 'Kod', 'kaihl-yf' ); ?></h2>
				<p class="kt-muted"><?php esc_html_e( 'Yeni kod oluşturunca mevcut kod geçersiz olur; bağlantı aynı kalır.', 'kaihl-yf' ); ?></p>
				<input type="hidden" name="action" value="kyf_team_code">
				<input type="hidden" name="user" value="<?php echo (int) $user_id; ?>">
				<?php wp_nonce_field( 'kyf_team_code_' . $user_id ); ?>
				<?php echo $from; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup ?>
				<button type="submit" id="kyf-new-code" class="kt-btn <?php echo '' !== $info['code'] ? 'kt-btn--ghost' : ''; ?>" <?php echo '' !== $info['code'] ? 'onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Yeni kod oluşturulsun mu? Mevcut kod geçersiz olur.', 'kaihl-yf' ) ) ) . ')"' : ''; ?>><?php esc_html_e( 'Yeni kod oluştur', 'kaihl-yf' ); ?></button>
			</form>
			<?php endif; ?>

			<?php if ( $can_role ) : ?>
			<form class="kt-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<h2 class="kt-h2"><?php esc_html_e( 'Rol', 'kaihl-yf' ); ?></h2>
				<input type="hidden" name="action" value="kyf_team_role">
				<input type="hidden" name="user" value="<?php echo (int) $user_id; ?>">
				<?php wp_nonce_field( 'kyf_team_role_' . $user_id ); ?>
				<?php echo $from; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup ?>
				<div class="kt-field">
					<label class="screen-reader-text" for="kyf-role"><?php esc_html_e( 'Rol', 'kaihl-yf' ); ?></label>
					<select id="kyf-role" name="kyf_role">
						<?php foreach ( kyf_team_roles_for_current_user() as $slug => $name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current, $slug ); ?>><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<button type="submit" id="kyf-save-role" class="kt-btn kt-btn--ghost"><?php esc_html_e( 'Rolü kaydet', 'kaihl-yf' ); ?></button>
			</form>
			<?php endif; ?>

			<?php if ( $can_del ) : ?>
			<form class="kt-card kt-card--danger" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( sprintf( /* translators: %s: user name */ __( '%s hesabı kalıcı olarak silinsin mi? Bu işlem geri alınamaz.', 'kaihl-yf' ), $user->user_login ) ) ); ?>)">
				<h2 class="kt-h2"><?php esc_html_e( 'Hesabı sil', 'kaihl-yf' ); ?></h2>
				<p class="kt-muted"><?php esc_html_e( 'Kişi artık giriş yapamaz. Bu işlem geri alınamaz.', 'kaihl-yf' ); ?></p>
				<input type="hidden" name="action" value="kyf_team_delete">
				<input type="hidden" name="user" value="<?php echo (int) $user_id; ?>">
				<?php wp_nonce_field( 'kyf_team_delete_' . $user_id ); ?>
				<?php echo $from; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup ?>
				<button type="submit" id="kyf-delete" class="kt-btn kt-btn--danger"><?php esc_html_e( 'Hesabı sil', 'kaihl-yf' ); ?></button>
			</form>
			<?php endif; ?>
		</aside>
	</div>
	<?php
}
