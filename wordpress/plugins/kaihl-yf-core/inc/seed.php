<?php
/**
 * First-run import: fills the admin with the original site's content, so a fresh install
 * shows exactly the current site. Only empty lists are filled; nothing is ever overwritten.
 */

defined( 'ABSPATH' ) || exit;

/** Original navigation (used for the first menus and when no menu is assigned). */
function kyf_default_menu( $location ) {
	if ( 'footer' === $location ) {
		return [
			[ 'Forum', '#forum', '' ],
			[ 'Agenda', '#agenda', '' ],
			[ 'Location', '#location', '' ],
			[ 'Contact', '#contact', '' ],
			[ 'FAQ', '#faq', '' ],
		];
	}
	return [
		[ 'Home', '#top', 'Countdown' ],
		[ 'Youth Forum', '#forum', 'About the forum' ],
		[ 'Agenda', '#agenda', 'Ten cases' ],
		[ 'Location', '#location', 'Getting here' ],
		[ 'Contact', '#contact', 'Write to the team' ],
		[ 'FAQ', '#faq', 'Questions' ],
		[ 'Applications', '#apply', 'Delegate application' ],
	];
}

function kyf_seed_data() {
	return require KYF_DIR . 'data/seed.php';
}

function kyf_type_is_empty( $type ) {
	return ! get_posts( [ 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
}

function kyf_insert( $type, $order, $title, $content = '', $meta = [] ) {
	$id = wp_insert_post( [
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => $content,
		'menu_order'   => $order,
	], true );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, '_kyf_asset' === $key ? $key : 'kyf_' . $key, $value );
	}
	return $id;
}

/** Fills every empty list. Returns how many items were created. */
function kyf_seed_content() {
	$data    = kyf_seed_data();
	$created = 0;

	if ( kyf_type_is_empty( 'kyf_committee' ) ) {
		foreach ( $data['committees'] as $i => $c ) {
			$created += (bool) kyf_insert( 'kyf_committee', $i + 1, $c['title'], $c['content'], [
				'prefix' => $c['prefix'],
				'topic'  => $c['topic'],
				'team'   => $c['team'],
			] );
		}
	}
	if ( kyf_type_is_empty( 'kyf_leader' ) ) {
		foreach ( $data['leaders'] as $i => $l ) {
			$created += (bool) kyf_insert( 'kyf_leader', $i + 1, $l['title'], '', [ 'role' => $l['role'], '_kyf_asset' => $l['asset'] ] );
		}
	}
	if ( kyf_type_is_empty( 'kyf_faq' ) ) {
		foreach ( $data['faq'] as $i => $f ) {
			$created += (bool) kyf_insert( 'kyf_faq', $i + 1, $f['title'], $f['content'] );
		}
	}
	if ( kyf_type_is_empty( 'kyf_partner' ) ) {
		foreach ( $data['partners'] as $i => $p ) {
			$created += (bool) kyf_insert( 'kyf_partner', $i + 1, $p['title'], '', [ 'url' => '', '_kyf_asset' => $p['asset'] ] );
		}
	}
	if ( kyf_type_is_empty( 'kyf_contact' ) ) {
		$n = 0;
		foreach ( $data['contact_groups'] as $g => $group ) {
			$term = term_exists( $group['title'], 'kyf_contact_group' );
			if ( ! $term ) {
				$term = wp_insert_term( $group['title'], 'kyf_contact_group' );
			}
			if ( is_wp_error( $term ) ) {
				continue;
			}
			$term_id = (int) $term['term_id'];
			update_term_meta( $term_id, 'kyf_order', $g + 1 );
			update_term_meta( $term_id, 'kyf_columns', $group['columns'] );
			foreach ( $group['items'] as $item ) {
				$id = kyf_insert( 'kyf_contact', ++$n, $item['title'], '', [
					'person'      => $item['person'],
					'kind'        => $item['kind'],
					'email'       => isset( $item['email'] ) ? $item['email'] : '',
					'url'         => isset( $item['url'] ) ? $item['url'] : '',
					'label'       => isset( $item['label'] ) ? $item['label'] : '',
					'icon'        => $item['icon'],
					'action_long' => $item['action_long'],
					'action_text' => $item['action_text'],
				] );
				if ( $id ) {
					wp_set_object_terms( $id, $term_id, 'kyf_contact_group' );
					$created++;
				}
			}
		}
	}
	update_option( 'kyf_seeded', KYF_VERSION );
	return $created;
}

/** Creates the two menus with the original links and assigns them, if the theme has no menus yet. */
function kyf_seed_menus() {
	$registered = get_registered_nav_menus();
	if ( ! isset( $registered['primary'], $registered['footer'] ) ) {
		return; // the Youth Forum theme is not active
	}
	$locations = get_theme_mod( 'nav_menu_locations', [] );
	$names     = [ 'primary' => __( 'Ana Menü', 'kaihl-yf' ), 'footer' => __( 'Footer Menü', 'kaihl-yf' ) ];
	foreach ( $names as $location => $name ) {
		if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
			continue;
		}
		$menu = wp_get_nav_menu_object( $name );
		$menu_id = $menu ? $menu->term_id : wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			continue;
		}
		if ( ! $menu ) {
			foreach ( kyf_default_menu( $location ) as $i => $item ) {
				wp_update_nav_menu_item( $menu_id, 0, [
					'menu-item-title'       => $item[0],
					'menu-item-url'         => $item[1],
					'menu-item-description' => $item[2],
					'menu-item-type'        => 'custom',
					'menu-item-status'      => 'publish',
					'menu-item-position'    => $i + 1,
				] );
			}
		}
		$locations[ $location ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );
}
add_action( 'kyf_theme_activated', 'kyf_seed_menus' );

/* ---------- Araçlar tab ---------- */

function kyf_render_tools_tab() {
	$labels = [];
	foreach ( kyf_post_types() as $type => $def ) {
		$count    = wp_count_posts( $type );
		$labels[] = sprintf( '%s: %d', $def['plural'], (int) $count->publish );
	}
	?>
	<h2><?php esc_html_e( 'Orijinal içeriği içe aktar', 'kaihl-yf' ); ?></h2>
	<p><?php esc_html_e( 'Mevcut statik sitedeki komiteleri, liderleri, iletişim kartlarını, SSS\'yi, sponsorları ve menüleri yönetim paneline aktarır. Yalnızca boş listeler doldurulur; var olan hiçbir kayıt değiştirilmez veya silinmez.', 'kaihl-yf' ); ?></p>
	<p><strong><?php esc_html_e( 'Şu anki kayıtlar:', 'kaihl-yf' ); ?></strong> <?php echo esc_html( implode( ' · ', $labels ) ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="kyf_seed">
		<?php wp_nonce_field( 'kyf_seed' ); ?>
		<?php submit_button( __( 'Eksik içeriği içe aktar', 'kaihl-yf' ), 'secondary' ); ?>
	</form>
	<?php
}

add_action( 'admin_post_kyf_seed', function () {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'kaihl-yf' ) );
	}
	check_admin_referer( 'kyf_seed' );
	$created = kyf_seed_content();
	if ( current_user_can( 'edit_theme_options' ) ) {
		kyf_seed_menus();
	}
	add_settings_error( KYF_OPTION, 'kyf-seeded', sprintf( /* translators: %d: number of items */ __( '%d kayıt içe aktarıldı.', 'kaihl-yf' ), $created ), 'success' );
	set_transient( 'settings_errors', get_settings_errors(), 30 );
	wp_safe_redirect( admin_url( 'admin.php?page=kyf&tab=tools&settings-updated=1' ) );
	exit;
} );

/**
 * One-time fix: the "Applications & other" card was imported with a placeholder address.
 * Sites that still show it get the real application address; a changed address is left alone.
 */
add_action( 'init', function () {
	if ( get_option( 'kyf_fix_application_email' ) ) {
		return;
	}
	$old = 'applications@kaihlyouthforum.example';
	$ids = get_posts( [
		'post_type'      => 'kyf_contact',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => 'kyf_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'     => $old,        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	] );
	foreach ( $ids as $id ) {
		update_post_meta( $id, 'kyf_email', 'kaihlyfapplication@gmail.com' );
	}
	update_option( 'kyf_fix_application_email', 1, false );
}, 20 );

/**
 * One-time update: the ten cases are replaced with the 2027 Academy Document (titles, agenda items,
 * briefs, suggested roles and teams). Posts keep their IDs, so case accounts and YF Command sessions stay linked.
 */
add_action( 'init', function () {
	// v2: the suggested roles were taken out of the briefs, so sites updated once get the new text again
	if ( get_option( 'kyf_cases_2027_doc' ) === '2' ) {
		return;
	}
	$ids = get_posts( [
		'post_type'      => 'kyf_committee',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'orderby'        => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
		'fields'         => 'ids',
	] );
	$data = kyf_seed_data();
	if ( 10 === count( $ids ) && 10 === count( $data['committees'] ) ) {
		foreach ( $ids as $i => $id ) {
			$c = $data['committees'][ $i ];
			wp_update_post( [ 'ID' => $id, 'post_title' => $c['title'], 'post_content' => $c['content'] ] );
			update_post_meta( $id, 'kyf_prefix', $c['prefix'] );
			update_post_meta( $id, 'kyf_topic', $c['topic'] );
			update_post_meta( $id, 'kyf_team', $c['team'] );
		}
	}
	update_option( 'kyf_cases_2027_doc', '2', false );
}, 21 );

/**
 * One-time update: FAQ answers imported with earlier wording get today's text. Only an answer that
 * still reads exactly like one of the earlier imports is replaced; edited, added and deleted ones stay as they are.
 */
add_action( 'init', function () {
	if ( '2' === (string) get_option( 'kyf_faq_final_answers' ) ) {
		return;
	}
	$old = [
		'Are meals and refreshments included? Are special dietary needs taken into account?' => [
			'Catering details will be shared with delegates before the conference. If you have a dietary requirement or an allergy, let us know at kaihlyouthforum@gmail.com.',
			'Yes. Meals and refreshments are served at breakfast and during the lunch breaks on all three days, and special dietary preferences are taken into account.',
		],
		'Who can attend? (high school, university, graduates, professionals)' => [
			'The forum is designed for high-school students. Full eligibility details will be shared with the application announcement.',
			'Our event is aimed at high-school students.',
		],
		'Is previous diplomacy or MUN experience required?' => [
			'Any experience requirements will be set out in the application announcement. Each case has its own brief on the Agenda page to help you get started.',
			'No, previous conference experience is not required. Committee allocations will be made according to the number of conferences each applicant has attended.',
		],
		'Will there be training or preparatory sessions?' => [
			'Any training or preparatory sessions will be announced to delegates ahead of the conference.',
			'Yes. At the start of the conference, every delegate will attend a workshop for their own committee.',
		],
		'Is there a dress code for the event?' => [
			'Dress code details will be shared with delegates before the conference.',
			'Yes, formal attire is required. Details will be announced on our social media accounts as the process continues: follow us on Instagram at @kaihlyouthforum.',
		],
		'Will participants receive a certificate?' => [
			'Certificate details will be announced together with the conference programme.',
			'Yes. All of our delegates and participants will receive a certificate of participation, and delegates who stand out in their committees will also receive a certificate of achievement.',
		],
		'How do I get to the venue?' => [
			'The forum takes place at Kartal Anadolu İmam Hatip Lisesi, Pamuk Sk. No:3, Kartal / İstanbul. There is an İETT bus stop right behind the school: from Kartal Marmaray station take the KM34 bus, or from Başak Marmaray station take the Esenkent minibus. See the Location page for the map and directions.',
			'The event takes place at our school, Kartal Anadolu İmam Hatip Lisesi. You can reach it via Soğanlık station on the M4 metro line, Başak station on the Marmaray line, and the Kartal Anadolu İmam Hatip Lisesi stop of the KM34 bus. See the Location page for the map.',
		],
		'Can I attend from outside Istanbul? Will accommodation be provided?' => [
			'Details on participation from other cities and accommodation will be shared with the application announcement. For specific questions, write to kaihlyouthforum@gmail.com.',
			'Yes, participants from outside Istanbul are welcome, and dormitory accommodation will be provided for a limited number of places. The dormitory application form will be shared on our social media accounts at a later date (@kaihlyouthforum).',
		],
		'How can we prepare for the committee topics?' => [
			'Start with the case briefs on the Agenda page: read your committee’s brief, research the background and the main actors, and prepare your position before the sessions.',
			'You can prepare with the study guides that will be sent to you, together with the academic references listed in their bibliography sections.',
		],
		'How will application results be announced?' => [
			'Applicants will be contacted using the details given in their application, and announcements are also shared on Instagram at @kaihlyouthforum.',
			'Acceptance or rejection emails will be sent to the email address you give in the application form, on dates that will be announced.',
		],
	];
	$plain = function ( $html ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	$new = array_column( kyf_seed_data()['faq'], 'content', 'title' );
	foreach ( get_posts( [ 'post_type' => 'kyf_faq', 'post_status' => 'any', 'posts_per_page' => -1 ] ) as $post ) {
		$title = html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
		if ( isset( $old[ $title ], $new[ $title ] ) && in_array( $plain( $post->post_content ), $old[ $title ], true ) ) {
			wp_update_post( [ 'ID' => $post->ID, 'post_content' => wp_slash( $new[ $title ] ) ] );
		}
	}
	update_option( 'kyf_faq_final_answers', '2', false );
}, 22 );

/**
 * One-time update: "Applications" is added as the last item of the main menu on sites whose menu
 * was created before it existed. A menu that already links to #apply keeps its item; only the first
 * label it had ("Apply") is renamed to "Applications".
 */
add_action( 'init', function () {
	if ( '2' === (string) get_option( 'kyf_menu_apply_added' ) ) {
		return;
	}
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary'] ) || ! wp_get_nav_menu_object( $locations['primary'] ) ) {
		return; // no saved menu yet: the default menu (with Apply) is used, or created later
	}
	$items = wp_get_nav_menu_items( $locations['primary'] ) ?: [];
	foreach ( $items as $item ) {
		if ( '#apply' === strstr( (string) $item->url, '#' ) ) {
			if ( 'Apply' === $item->title ) {
				wp_update_nav_menu_item( $locations['primary'], $item->ID, [
					'menu-item-title'       => 'Applications',
					'menu-item-url'         => $item->url,
					'menu-item-description' => $item->description,
					'menu-item-type'        => 'custom',
					'menu-item-status'      => 'publish',
					'menu-item-position'    => $item->menu_order,
				] );
			}
			update_option( 'kyf_menu_apply_added', '2', false );
			return;
		}
	}
	wp_update_nav_menu_item( $locations['primary'], 0, [
		'menu-item-title'       => 'Applications',
		'menu-item-url'         => '#apply',
		'menu-item-description' => 'Delegate application',
		'menu-item-type'        => 'custom',
		'menu-item-status'      => 'publish',
		'menu-item-position'    => count( $items ) + 1,
	] );
	update_option( 'kyf_menu_apply_added', '2', false );
}, 30 );
