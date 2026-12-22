<?php
/**
 * Roller:
 * - "Üst Yönetici" (kyf_super): sitenin bütün içeriğini yönetir (Forum Ayarları, bütün listeler,
 *   menüler), ekip üyesi ekler, kod verir ve rol atar. Eklenti, tema ve WordPress ayarlarına erişemez;
 *   Administrator hesaplarını düzenleyemez.
 * - Her case (komite) için bir rol (kyf_case_{ID}, ör. "Case 03 · …"): yalnızca kendi case'inin
 *   kaydını düzenler. Yeni case ekleyemez, silemez, sırasını veya yayın durumunu değiştiremez.
 *
 * WordPress'in Editör, Yazar, Katkıda Bulunan ve Abone rolleri kaldırılır; yalnızca Administrator,
 * Üst Yönetici ve case rolleri kalır.
 *
 * Case rolleri komitelerden otomatik oluşur: komite eklenince rolü açılır, adı/sırası değişince rol
 * adı güncellenir, komite kalıcı silinince rolü de kaldırılır.
 */

defined( 'ABSPATH' ) || exit;

const KYF_SUPER_ROLE = 'kyf_super';
const KYF_ROLES_REV  = '3'; // bump when role capabilities change, so they are rewritten

function kyf_committee_caps() {
	return [
		'edit_kyf_committees', 'edit_others_kyf_committees', 'edit_published_kyf_committees', 'edit_private_kyf_committees',
		'publish_kyf_committees', 'read_private_kyf_committees', 'create_kyf_committees',
		'delete_kyf_committees', 'delete_others_kyf_committees', 'delete_published_kyf_committees', 'delete_private_kyf_committees',
	];
}

function kyf_case_role( $post_id ) {
	return 'kyf_case_' . (int) $post_id;
}

/** ID of the committee a user is responsible for, or 0. */
function kyf_user_case_id( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	if ( ! $user instanceof WP_User ) {
		return 0;
	}
	foreach ( (array) $user->roles as $role ) {
		if ( preg_match( '/^kyf_case_(\d+)$/', $role, $m ) ) {
			return (int) $m[1];
		}
	}
	return 0;
}

/** Roles that can be given to team members, in display order: Üst Yönetici, then Case 01, 02 … */
function kyf_member_roles() {
	$out   = [];
	$names = wp_roles()->get_names();
	if ( isset( $names[ KYF_SUPER_ROLE ] ) ) {
		$out[ KYF_SUPER_ROLE ] = translate_user_role( $names[ KYF_SUPER_ROLE ] );
	}
	$cases = [];
	foreach ( $names as $slug => $name ) {
		if ( 0 === strpos( $slug, 'kyf_case_' ) ) {
			$cases[ $slug ] = $name;
		}
	}
	natcasesort( $cases );
	return $out + $cases;
}

function kyf_put_role( $slug, $name, $caps ) {
	$roles = wp_roles()->roles;
	if ( isset( $roles[ $slug ] ) ) {
		if ( $roles[ $slug ]['name'] === $name && $roles[ $slug ]['capabilities'] == $caps ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- order-independent array compare
			return;
		}
		remove_role( $slug ); // users keep the role slug, so they keep their access
	}
	add_role( $slug, $name, $caps );
}

/** Creates/updates the Üst Yönetici role and one role per committee; removes roles of deleted committees. */
function kyf_sync_roles() {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( kyf_committee_caps() as $cap ) {
			if ( ! $admin->has_cap( $cap ) ) {
				$admin->add_cap( $cap );
			}
		}
	}

	// Üst Yönetici: what a WordPress editor can do with content, plus team members and menus.
	$caps = [];
	foreach ( array_merge( [
		'read', 'upload_files', 'unfiltered_html', 'moderate_comments', 'manage_categories', 'manage_links',
		'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts', 'publish_posts', 'read_private_posts',
		'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts',
		'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages', 'publish_pages', 'read_private_pages',
		'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages',
		'list_users', 'create_users', 'edit_users', 'promote_users', 'delete_users', 'remove_users', 'edit_theme_options',
	], kyf_committee_caps() ) as $cap ) {
		$caps[ $cap ] = true;
	}
	kyf_put_role( KYF_SUPER_ROLE, 'Üst Yönetici', $caps );

	// Only Administrator, Üst Yönetici and the case roles remain.
	foreach ( [ 'editor', 'author', 'contributor', 'subscriber' ] as $slug ) {
		if ( get_role( $slug ) ) {
			remove_role( $slug );
		}
	}
	// No role is given automatically (registration is closed; every member gets a role when added).
	if ( ! get_role( (string) get_option( 'default_role' ) ) ) {
		update_option( 'default_role', '' );
	}

	$posts = get_posts( [
		'post_type'   => 'kyf_committee',
		'post_status' => [ 'publish', 'draft', 'pending', 'private', 'future', 'trash' ],
		'numberposts' => -1,
		'orderby'     => [ 'menu_order' => 'ASC', 'date' => 'ASC' ],
	] );
	$keep = [];
	$n    = 0;
	foreach ( $posts as $post ) {
		$title = wp_strip_all_tags( $post->post_title ) ?: '#' . $post->ID;
		if ( 'publish' === $post->post_status ) {
			$name = sprintf( 'Case %02d · %s', ++$n, $title ); // same number as on the site
		} else {
			$name = sprintf( 'Case · %s (%s)', $title, 'trash' === $post->post_status ? 'çöpte' : 'yayında değil' );
		}
		$slug          = kyf_case_role( $post->ID );
		$keep[ $slug ] = true;
		// "others/published" are needed to save a committee someone else created. Which committee a case
		// user may open is decided per post in map_meta_cap below: only their own.
		kyf_put_role( $slug, $name, [
			'read'                          => true,
			'upload_files'                  => true,
			'edit_kyf_committees'           => true,
			'edit_others_kyf_committees'    => true,
			'edit_published_kyf_committees' => true,
		] );
	}
	foreach ( array_keys( wp_roles()->roles ) as $slug ) {
		if ( 0 === strpos( $slug, 'kyf_case_' ) && ! isset( $keep[ $slug ] ) ) {
			remove_role( $slug );
		}
	}
	update_option( 'kyf_roles_version', KYF_VERSION . '-' . KYF_ROLES_REV );
}

add_action( 'init', function () {
	if ( get_option( 'kyf_roles_version' ) !== KYF_VERSION . '-' . KYF_ROLES_REV ) {
		kyf_sync_roles();
	}
}, 30 );

// Keep the case roles in step with the committees.
add_action( 'save_post_kyf_committee', 'kyf_sync_roles', 20 );
$kyf_resync = function ( $post_id ) {
	if ( 'kyf_committee' === get_post_type( $post_id ) ) {
		add_action( 'shutdown', 'kyf_sync_roles' );
	}
};
add_action( 'trashed_post', $kyf_resync );
add_action( 'untrashed_post', $kyf_resync );
add_action( 'before_delete_post', $kyf_resync );
unset( $kyf_resync );

/* ---------- permissions ---------- */

add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
	// A case role may open and save only its own committee.
	if ( in_array( $cap, [ 'edit_post', 'read_post', 'delete_post', 'publish_post' ], true ) && ! empty( $args[0] ) ) {
		$post = get_post( $args[0] );
		if ( $post && 'kyf_committee' === $post->post_type ) {
			$case = kyf_user_case_id( get_userdata( $user_id ) );
			if ( $case ) {
				$own = $case === (int) $post->ID && in_array( $cap, [ 'edit_post', 'read_post' ], true );
				return $own ? [ 'edit_kyf_committees' ] : [ 'do_not_allow' ];
			}
		}
	}
	// Only administrators can change administrator accounts.
	if ( in_array( $cap, [ 'edit_user', 'delete_user', 'remove_user', 'promote_user' ], true ) && ! empty( $args[0] ) && (int) $args[0] !== (int) $user_id ) {
		if ( user_can( (int) $args[0], 'manage_options' ) && ! user_can( $user_id, 'manage_options' ) ) {
			return [ 'do_not_allow' ];
		}
	}
	return $caps;
}, 10, 4 );

// Üst Yönetici can give only the team roles (never Administrator).
add_filter( 'editable_roles', function ( $roles ) {
	if ( current_user_can( 'manage_options' ) ) {
		return $roles;
	}
	return array_intersect_key( $roles, kyf_member_roles() );
} );

// A case user cannot hide, reorder or rename the address of their committee — only its content.
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( 'kyf_committee' !== $data['post_type'] || empty( $postarr['ID'] ) || ! kyf_user_case_id() ) {
		return $data;
	}
	$old = get_post( $postarr['ID'] );
	if ( $old ) {
		$data['post_status'] = $old->post_status;
		$data['menu_order']  = $old->menu_order;
		$data['post_name']   = $old->post_name;
	}
	return $data;
}, 10, 2 );

/* ---------- admin screens for case users ---------- */

function kyf_case_edit_url( $case_id ) {
	return admin_url( 'post.php?post=' . (int) $case_id . '&action=edit' );
}

/** Where a team member lands after signing in. */
function kyf_landing_url( $user ) {
	$case = kyf_user_case_id( $user );
	if ( $case ) {
		return kyf_command_url( $case ); // case teams start in YF Command
	}
	if ( function_exists( 'kyf_is_super' ) && kyf_is_super( $user ) ) {
		return kyf_hub_url(); // Üst Yönetici starts on the Yönetim page
	}
	return user_can( $user, 'edit_pages' ) ? admin_url( 'admin.php?page=kyf' ) : admin_url();
}

add_action( 'admin_menu', function () {
	$case = kyf_user_case_id();
	if ( ! $case ) {
		return;
	}
	foreach ( [ 'index.php', 'upload.php', 'edit-comments.php', 'tools.php', 'kyf' ] as $slug ) {
		remove_menu_page( $slug );
	}
	add_menu_page( __( 'Case içeriği', 'kaihl-yf' ), __( 'Case içeriği', 'kaihl-yf' ), 'edit_kyf_committees', 'post.php?post=' . $case . '&action=edit', '', 'dashicons-portfolio', 2 );
}, 999 );

add_action( 'admin_init', function () {
	global $pagenow;
	$case = kyf_user_case_id();
	if ( ! $case || wp_doing_ajax() ) {
		return;
	}
	$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'index.php' === $pagenow ) {
		wp_safe_redirect( kyf_command_url( $case ) );
		exit;
	}
	if ( 'edit.php' === $pagenow && 'kyf_committee' === $type ) {
		wp_safe_redirect( kyf_case_edit_url( $case ) );
		exit;
	}
} );

add_action( 'add_meta_boxes_kyf_committee', function () {
	if ( kyf_user_case_id() ) {
		remove_meta_box( 'pageparentdiv', 'kyf_committee', 'side' );
		remove_meta_box( 'slugdiv', 'kyf_committee', 'normal' );
	}
}, 99 );

// After saving, stay on the committee (not the list they cannot use).
add_filter( 'redirect_post_location', function ( $location, $post_id ) {
	return kyf_user_case_id() ? add_query_arg( 'message', 1, kyf_case_edit_url( $post_id ) ) : $location;
}, 10, 2 );
