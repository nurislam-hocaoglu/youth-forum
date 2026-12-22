<?php
/**
 * "Yönetim" — Üst Yönetici's home screen, in the site's look. Opens right after sign-in.
 *
 * One page for people and cases:
 * - every published case as a card: logo, number, its members (code state, move to another case,
 *   remove from the case), a one-field "add member" form, links to YF Command and the case content;
 * - the Üst Yönetici accounts, with their own add form;
 * - members without a case (removed from one, or their case was unpublished), to assign again.
 *
 * Adding, moving and deleting reuse the "Ekip" actions (team.php), so the same capability checks,
 * nonces and rules apply (administrators are never shown or changed; nobody changes their own role).
 */

defined( 'ABSPATH' ) || exit;

function kyf_hub_url( $args = [] ) {
	return add_query_arg( array_merge( [ 'page' => 'kyf-hub' ], $args ), admin_url( 'admin.php' ) );
}

/** True for Üst Yönetici accounts (administrators are not). */
function kyf_is_super( $user ) {
	return $user instanceof WP_User && in_array( KYF_SUPER_ROLE, (array) $user->roles, true ) && ! user_can( $user, 'manage_options' );
}

/** Logo URL of a case: its own image, or the illustration shipped with the theme. */
function kyf_hub_case_logo( $case_id, $number ) {
	$image = get_post_thumbnail_id( $case_id ) ?: get_post_meta( $case_id, '_kyf_asset', true );
	if ( is_numeric( $image ) && (int) $image > 0 ) {
		$url = wp_get_attachment_image_url( (int) $image, 'medium' );
		if ( $url ) {
			return $url;
		}
	}
	foreach ( array_filter( [ is_string( $image ) ? $image : '', sprintf( 'assets/agenda-%02d.webp', $number ) ] ) as $path ) {
		if ( file_exists( get_theme_file_path( $path ) ) ) {
			return get_theme_file_uri( $path );
		}
	}
	return '';
}

/* ---------- menu, landing ---------- */

add_action( 'admin_menu', function () {
	add_menu_page( __( 'Yönetim', 'kaihl-yf' ), __( 'Yönetim', 'kaihl-yf' ), 'list_users', 'kyf-hub', 'kyf_render_hub', 'dashicons-groups', 2 );
	if ( kyf_is_super( wp_get_current_user() ) ) {
		remove_menu_page( 'index.php' ); // the Yönetim page is their home
	}
}, 20 );

// The WordPress dashboard sends Üst Yönetici to their home screen.
add_action( 'load-index.php', function () {
	if ( kyf_is_super( wp_get_current_user() ) ) {
		wp_safe_redirect( kyf_hub_url() );
		exit;
	}
} );

// Signing in with a password (e.g. from wp-login.php) lands there too.
add_filter( 'login_redirect', function ( $to, $requested, $user ) {
	return kyf_is_super( $user ) ? kyf_hub_url() : $to;
}, 20, 3 );

/* ---------- remove from a case ---------- */

add_action( 'admin_post_kyf_hub_unassign', function () {
	$user_id = kyf_team_target( 'promote_user', 'kyf_hub_unassign' );
	if ( get_current_user_id() === $user_id ) {
		wp_safe_redirect( kyf_hub_url( [ 'err' => 'self' ] ) );
		exit;
	}
	$user = get_userdata( $user_id );
	$case = kyf_user_case_id( $user );
	$user->set_role( '' ); // keeps the account and its link; no access until given a case again
	WP_Session_Tokens::get_instance( $user_id )->destroy_all();
	wp_safe_redirect( kyf_hub_url( [ 'msg' => 'removed' ] ) . ( $case ? '#case-' . $case : '' ) );
	exit;
} );

/* ---------- screen ---------- */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_kyf-hub' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'kyf-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap&subset=latin-ext', [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'kyf-team', KYF_URL . 'assets/team.css', [ 'kyf-inter' ], KYF_VERSION );
	wp_enqueue_style( 'kyf-hub', KYF_URL . 'assets/hub.css', [ 'kyf-team' ], KYF_VERSION );
} );

/** Hidden fields + nonce for a form that posts a team action and comes back here. */
function kyf_hub_fields( $action, $user_id = 0 ) {
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="back" value="hub">';
	if ( $user_id ) {
		echo '<input type="hidden" name="user" value="' . (int) $user_id . '">';
		wp_nonce_field( $action . '_' . $user_id );
	} else {
		wp_nonce_field( $action );
	}
}

/** Small add-member form: just a user name, the role is fixed by where it sits. */
function kyf_hub_add_form( $role, $id, $label ) {
	if ( ! current_user_can( 'create_users' ) || ! isset( kyf_team_roles_for_current_user()[ $role ] ) ) {
		return;
	}
	?>
	<form class="kh-add" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php kyf_hub_fields( 'kyf_team_add' ); ?>
		<input type="hidden" name="kyf_role" value="<?php echo esc_attr( $role ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<input type="text" id="<?php echo esc_attr( $id ); ?>" name="kyf_login" required autocomplete="off" placeholder="<?php esc_attr_e( 'kullanici.adi', 'kaihl-yf' ); ?>">
		<button type="submit" class="kt-btn"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/** One member line: name, code state, move to another case, remove. */
function kyf_hub_member( $m, $cases, $current_role, $removable = true ) {
	$state    = kyf_code_state( $m->ID );
	$is_self  = get_current_user_id() === $m->ID;
	$can_move = ! $is_self && current_user_can( 'promote_user', $m->ID );
	$editable = kyf_team_roles_for_current_user();
	?>
	<li class="kh-member">
		<a class="kh-member__name" href="<?php echo esc_url( add_query_arg( 'from', 'hub', kyf_member_url( $m->ID ) ) ); ?>"><?php echo esc_html( $m->user_login ); ?></a><?php echo $is_self ? ' <span class="kt-muted">(' . esc_html__( 'siz', 'kaihl-yf' ) . ')</span>' : ''; ?>
		<span class="kt-pill <?php echo $state[0] ? 'kt-pill--' . esc_attr( $state[0] ) : ''; ?>"><?php echo esc_html( $state[1] ); ?></span>
		<?php if ( $can_move ) : ?>
			<span class="kh-member__tools">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php kyf_hub_fields( 'kyf_team_role', $m->ID ); ?>
					<label class="screen-reader-text" for="kh-move-<?php echo (int) $m->ID; ?>"><?php esc_html_e( 'Case\'e taşı', 'kaihl-yf' ); ?></label>
					<select id="kh-move-<?php echo (int) $m->ID; ?>" name="kyf_role" class="kh-move" data-kh-autosubmit>
						<?php if ( ! isset( $editable[ $current_role ] ) ) : ?>
							<option value="" selected><?php esc_html_e( 'Case seçin…', 'kaihl-yf' ); ?></option>
						<?php endif; ?>
						<?php foreach ( $cases as $cid => $c ) : ?>
							<?php $slug = kyf_case_role( $cid ); ?>
							<?php if ( isset( $editable[ $slug ] ) ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current_role, $slug ); ?>><?php printf( 'Case %02d · %s', (int) $c[0], esc_html( $c[1] ) ); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ( isset( $editable[ KYF_SUPER_ROLE ] ) ) : ?>
							<option value="<?php echo esc_attr( KYF_SUPER_ROLE ); ?>" <?php selected( $current_role, KYF_SUPER_ROLE ); ?>><?php echo esc_html( $editable[ KYF_SUPER_ROLE ] ); ?></option>
						<?php endif; ?>
					</select>
					<noscript><button type="submit" class="kt-btn kt-btn--ghost kh-small"><?php esc_html_e( 'Taşı', 'kaihl-yf' ); ?></button></noscript>
				</form>
				<?php if ( $removable ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( sprintf( /* translators: %s: user name */ __( '%s bu case\'den çıkarılsın mı? Hesap silinmez; yeniden bir case\'e atanana kadar giriş yapamaz.', 'kaihl-yf' ), $m->user_login ) ) ); ?>)">
					<?php kyf_hub_fields( 'kyf_hub_unassign', $m->ID ); ?>
					<button type="submit" class="kh-x" title="<?php esc_attr_e( 'Case\'den çıkar', 'kaihl-yf' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: user name */ __( '%s kişisini case\'den çıkar', 'kaihl-yf' ), $m->user_login ) ); ?>">×</button>
				</form>
				<?php endif; ?>
			</span>
		<?php endif; ?>
	</li>
	<?php
}

function kyf_render_hub() {
	if ( ! current_user_can( 'list_users' ) ) {
		wp_die( esc_html__( 'Bu sayfa için yetkiniz yok.', 'kaihl-yf' ) );
	}
	$cases   = kyf_command_cases();
	$members = kyf_team_members();
	$by_case = array_fill_keys( array_keys( $cases ), [] );
	$supers  = [];
	$loose   = [];
	$waiting = 0;
	foreach ( $members as $m ) {
		if ( 'ok' === kyf_code_state( $m->ID )[0] ) {
			++$waiting;
		}
		$case = kyf_user_case_id( $m );
		if ( in_array( KYF_SUPER_ROLE, (array) $m->roles, true ) ) {
			$supers[] = $m;
		} elseif ( $case && isset( $by_case[ $case ] ) ) {
			$by_case[ $case ][] = $m;
		} else {
			$loose[] = $m;
		}
	}

	$msg      = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$err      = isset( $_GET['err'] ) ? sanitize_key( wp_unslash( $_GET['err'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$messages = [
		'role'    => __( 'Üye taşındı. Kişi bir sonraki girişinden itibaren yeni case\'inde çalışır.', 'kaihl-yf' ),
		'removed' => __( 'Üye case\'den çıkarıldı. Hesabı "Case\'i olmayanlar" bölümünde duruyor.', 'kaihl-yf' ),
		'deleted' => __( 'Hesap silindi.', 'kaihl-yf' ),
	];
	$errors   = [
		'empty'  => __( 'Kullanıcı adı girin.', 'kaihl-yf' ),
		'bad'    => __( 'Kullanıcı adında Türkçe karakter kullanmayın; yalnızca İngilizce harf, rakam, nokta, tire ve alt çizgi kullanılabilir (ör. ahmet.yilmaz).', 'kaihl-yf' ),
		'exists' => __( 'Bu kullanıcı adı zaten kullanılıyor.', 'kaihl-yf' ),
		'role'   => __( 'Geçerli bir case seçin. Kendi rolünüzü değiştiremezsiniz.', 'kaihl-yf' ),
		'self'   => __( 'Kendi hesabınızı buradan değiştiremezsiniz.', 'kaihl-yf' ),
		'fail'   => __( 'Hesap oluşturulamadı.', 'kaihl-yf' ),
	];
	$me = wp_get_current_user();
	?>
	<div class="wrap kyf-team-wrap"><h1 class="screen-reader-text"><?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></h1>
	<div class="kyf-team kyf-hub">
		<p class="kt-kicker">KAIHL Youth Forum</p>
		<div class="kt-head">
			<div>
				<h1><?php esc_html_e( 'Yönetim', 'kaihl-yf' ); ?></h1>
				<?php /* translators: %s: user name */ ?>
				<p class="kt-sub"><?php printf( esc_html__( 'Hoş geldiniz, %s. Kullanıcıları ve case ekiplerini buradan yönetin.', 'kaihl-yf' ), esc_html( $me->user_login ) ); ?></p>
			</div>
			<div class="kh-actions">
				<?php if ( current_user_can( 'create_users' ) ) : ?>
					<a class="kt-btn" href="<?php echo esc_url( kyf_team_url( [ 'view' => 'add' ] ) ); ?>">+ <?php esc_html_e( 'Kullanıcı ekle', 'kaihl-yf' ); ?></a>
				<?php endif; ?>
				<a class="kt-btn kt-btn--ghost" href="<?php echo esc_url( kyf_team_url() ); ?>"><?php esc_html_e( 'Tüm kullanıcılar', 'kaihl-yf' ); ?></a>
			</div>
		</div>
		<span class="kt-rule" aria-hidden="true"></span>
		<?php if ( isset( $messages[ $msg ] ) ) : ?>
			<p class="kt-notice" role="status"><?php echo esc_html( $messages[ $msg ] ); ?></p>
		<?php elseif ( isset( $errors[ $err ] ) ) : ?>
			<p class="kt-notice kt-notice--err" role="alert"><?php echo esc_html( $errors[ $err ] ); ?></p>
		<?php endif; ?>

		<dl class="kh-stats">
			<div><dt><?php esc_html_e( 'Kullanıcı', 'kaihl-yf' ); ?></dt><dd><?php echo (int) count( $members ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Case', 'kaihl-yf' ); ?></dt><dd><?php echo (int) count( $cases ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Kodu hazır', 'kaihl-yf' ); ?></dt><dd><?php echo (int) $waiting; ?></dd></div>
			<div><dt><?php esc_html_e( 'Case\'i olmayan', 'kaihl-yf' ); ?></dt><dd><?php echo (int) count( $loose ); ?></dd></div>
		</dl>

		<h2 class="kt-h2 kh-section"><?php esc_html_e( 'Case ekipleri', 'kaihl-yf' ); ?></h2>
		<?php if ( ! $cases ) : ?>
			<p class="kt-empty"><?php esc_html_e( 'Yayında case yok.', 'kaihl-yf' ); ?></p>
		<?php endif; ?>
		<div class="kh-cases">
			<?php
			foreach ( $cases as $cid => $c ) :
				$logo = kyf_hub_case_logo( $cid, $c[0] );
				$list = $by_case[ $cid ];
				?>
				<section class="kt-card kh-case" id="case-<?php echo (int) $cid; ?>">
					<header class="kh-case__head">
						<span class="kh-case__logo"><?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" decoding="async"><?php endif; ?></span>
						<span class="kh-case__titles">
							<span class="kh-case__no"><?php printf( 'Case %02d', (int) $c[0] ); ?></span>
							<span class="kh-case__title"><?php echo esc_html( $c[1] ); ?></span>
						</span>
						<?php /* translators: %d: number of members */ ?>
						<span class="kt-pill kh-case__count"><?php printf( esc_html( _n( '%d üye', '%d üye', count( $list ), 'kaihl-yf' ) ), (int) count( $list ) ); ?></span>
					</header>
					<?php if ( $list ) : ?>
						<ul class="kh-members">
							<?php
							foreach ( $list as $m ) {
								kyf_hub_member( $m, $cases, kyf_case_role( $cid ) );
							}
							?>
						</ul>
					<?php else : ?>
						<p class="kt-muted kh-none"><?php esc_html_e( 'Henüz üye yok.', 'kaihl-yf' ); ?></p>
					<?php endif; ?>
					<?php kyf_hub_add_form( kyf_case_role( $cid ), 'kh-add-' . $cid, __( 'Üye ekle', 'kaihl-yf' ) ); ?>
					<footer class="kh-case__links">
						<a href="<?php echo esc_url( kyf_command_url( $cid ) ); ?>">YF Command →</a>
						<a href="<?php echo esc_url( kyf_case_edit_url( $cid ) ); ?>"><?php esc_html_e( 'Case içeriği', 'kaihl-yf' ); ?></a>
					</footer>
				</section>
			<?php endforeach; ?>
		</div>

		<div class="kh-pair">
			<section class="kt-card" id="supers">
				<h2 class="kt-h2"><?php esc_html_e( 'Üst Yöneticiler', 'kaihl-yf' ); ?></h2>
				<p class="kt-muted"><?php esc_html_e( 'Bütün siteyi, kullanıcıları ve case\'leri yönetir.', 'kaihl-yf' ); ?></p>
				<?php if ( $supers ) : ?>
					<ul class="kh-members">
						<?php
						foreach ( $supers as $m ) {
							kyf_hub_member( $m, $cases, KYF_SUPER_ROLE, false );
						}
						?>
					</ul>
				<?php endif; ?>
				<?php kyf_hub_add_form( KYF_SUPER_ROLE, 'kh-add-super', __( 'Üst Yönetici ekle', 'kaihl-yf' ) ); ?>
			</section>

			<section class="kt-card" id="loose">
				<h2 class="kt-h2"><?php esc_html_e( 'Case\'i olmayanlar', 'kaihl-yf' ); ?></h2>
				<?php if ( $loose ) : ?>
					<p class="kt-muted"><?php esc_html_e( 'Bir case seçin; kişi o case\'in ekibine katılır. Hesabı tamamen kaldırmak için adına tıklayın.', 'kaihl-yf' ); ?></p>
					<ul class="kh-members">
						<?php
						foreach ( $loose as $m ) {
							kyf_hub_member( $m, $cases, isset( $m->roles[0] ) ? $m->roles[0] : '', false );
						}
						?>
					</ul>
				<?php else : ?>
					<p class="kt-muted"><?php esc_html_e( 'Herkes bir case\'te ya da Üst Yönetici. Case\'den çıkarılan kişiler burada görünür.', 'kaihl-yf' ); ?></p>
				<?php endif; ?>
			</section>
		</div>
	</div></div>
	<script>
	document.querySelectorAll('[data-kh-autosubmit]').forEach(function (s) {
		var start = s.value;
		s.addEventListener('change', function () {
			if (!s.value || s.value === start) { return; }
			var name = s.options[s.selectedIndex].text;
			if (confirm(<?php echo wp_json_encode( __( 'Kişi şu role taşınsın mı?', 'kaihl-yf' ) ); ?> + '\n' + name)) { s.form.submit(); } else { s.value = start; }
		});
	});
	</script>
	<?php
}
