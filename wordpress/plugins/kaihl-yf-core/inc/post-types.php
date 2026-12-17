<?php
/**
 * Repeating content of the site as standard WordPress content types.
 * Each list (committees, leaders, contact cards, FAQ, sponsors) can be added to, edited,
 * reordered ("Sıra" box) and deleted from the admin. None of them gets its own public page:
 * they only appear in their existing place on the one-page site.
 */

defined( 'ABSPATH' ) || exit;

/** Internal names of the content types (no translation, safe to call early). */
function kyf_post_type_names() {
	return [ 'kyf_committee', 'kyf_leader', 'kyf_contact', 'kyf_faq', 'kyf_partner' ];
}

/** Content types and the extra fields each one has (key => [type, label, help]). */
function kyf_post_types() {
	return [
		'kyf_committee' => [
			'plural'   => __( 'Komiteler', 'kaihl-yf' ),
			'singular' => __( 'Komite', 'kaihl-yf' ),
			'icon'     => 'dashicons-groups',
			'supports' => [ 'title', 'editor', 'thumbnail', 'page-attributes' ],
			'title'    => __( 'Komite adı (ör. Imperial Statecraft And Administrative Governance (1826))', 'kaihl-yf' ),
			'image'    => __( 'Komite illüstrasyonu', 'kaihl-yf' ),
			'editor'   => __( 'Aşağıdaki editöre komitenin açıklama paragraflarını yazın (İngilizce).', 'kaihl-yf' ),
			'fields'   => [
				'prefix' => [ 'text', __( 'Başlık öneki', 'kaihl-yf' ), __( 'Kart başlığının önünde görünür, ör. "Reframing".', 'kaihl-yf' ) ],
				'topic'  => [ 'textarea', __( 'Gündem konusu', 'kaihl-yf' ), __( 'Detay penceresinde açıklamanın üstünde vurgulu görünür.', 'kaihl-yf' ) ],
				'team'   => [ 'textarea', __( 'Ekip', 'kaihl-yf' ), __( 'Her satıra "Görev | İsimler" yazın. Örnek: UEG | Enes Talha Kurt', 'kaihl-yf' ) ],
			],
		],
		'kyf_leader'    => [
			'plural'   => __( 'Liderler', 'kaihl-yf' ),
			'singular' => __( 'Lider', 'kaihl-yf' ),
			'icon'     => 'dashicons-businessperson',
			'supports' => [ 'title', 'thumbnail', 'page-attributes' ],
			'title'    => __( 'Ad Soyad', 'kaihl-yf' ),
			'image'    => __( 'Fotoğraf (dikey, 4:5 oranı önerilir)', 'kaihl-yf' ),
			'fields'   => [
				'role' => [ 'text', __( 'Görev / unvan', 'kaihl-yf' ), '' ],
			],
		],
		'kyf_contact'   => [
			'plural'   => __( 'İletişim Kartları', 'kaihl-yf' ),
			'singular' => __( 'İletişim Kartı', 'kaihl-yf' ),
			'icon'     => 'dashicons-email',
			'supports' => [ 'title', 'page-attributes' ],
			'title'    => __( 'Kart etiketi (ör. Institutional, Executive Director, Instagram)', 'kaihl-yf' ),
			'fields'   => [
				'person'      => [ 'text', __( 'Kişi adı (isteğe bağlı)', 'kaihl-yf' ), '' ],
				'kind'        => [ 'select', __( 'Kart türü', 'kaihl-yf' ), '', [ 'email' => __( 'E-posta (Gmail ve Kopyala butonlu)', 'kaihl-yf' ), 'link' => __( 'Bağlantı (sosyal medya vb.)', 'kaihl-yf' ) ] ],
				'email'       => [ 'text', __( 'E-posta adresi', 'kaihl-yf' ), __( 'Kart türü E-posta ise doldurun.', 'kaihl-yf' ) ],
				'url'         => [ 'url', __( 'Bağlantı adresi', 'kaihl-yf' ), __( 'Kart türü Bağlantı ise doldurun.', 'kaihl-yf' ) ],
				'label'       => [ 'text', __( 'Bağlantı yazısı', 'kaihl-yf' ), __( 'Kart türü Bağlantı ise kartta görünen yazı, ör. @kaihlyouthforum', 'kaihl-yf' ) ],
				'icon'        => [ 'select', __( 'Buton simgesi', 'kaihl-yf' ), '', [ 'mail' => __( 'Zarf', 'kaihl-yf' ), 'instagram' => 'Instagram' ] ],
				'action_long' => [ 'text', __( 'Buton ön metni', 'kaihl-yf' ), __( 'Dar ekranlarda gizlenir, ör. "Write in " veya "Open " (sondaki boşluk dahil).', 'kaihl-yf' ) ],
				'action_text' => [ 'text', __( 'Buton metni', 'kaihl-yf' ), __( 'ör. Gmail, Instagram', 'kaihl-yf' ) ],
			],
		],
		'kyf_faq'       => [
			'plural'   => __( 'SSS', 'kaihl-yf' ),
			'singular' => __( 'Soru', 'kaihl-yf' ),
			'icon'     => 'dashicons-editor-help',
			'supports' => [ 'title', 'editor', 'page-attributes' ],
			'title'    => __( 'Soru', 'kaihl-yf' ),
			'editor'   => __( 'Aşağıdaki editöre cevabı yazın. Sayfa içi bağlantılar için #agenda, #location gibi adresler kullanılabilir.', 'kaihl-yf' ),
			'fields'   => [],
		],
		'kyf_partner'   => [
			'plural'   => __( 'Sponsorlar', 'kaihl-yf' ),
			'singular' => __( 'Sponsor', 'kaihl-yf' ),
			'icon'     => 'dashicons-awards',
			'supports' => [ 'title', 'thumbnail', 'page-attributes' ],
			'title'    => __( 'Kurum adı (logonun alternatif metni)', 'kaihl-yf' ),
			'image'    => __( 'Logo', 'kaihl-yf' ),
			'fields'   => [
				'url' => [ 'url', __( 'Web sitesi (isteğe bağlı)', 'kaihl-yf' ), __( 'Doldurulursa logo bu adrese bağlanır.', 'kaihl-yf' ) ],
			],
		],
	];
}

add_action( 'init', function () {
	foreach ( kyf_post_types() as $type => $def ) {
		register_post_type( $type, [
			'labels'              => [
				'name'               => $def['plural'],
				'singular_name'      => $def['singular'],
				'menu_name'          => $def['plural'],
				'all_items'          => $def['plural'],
				/* translators: %s: item name */
				'add_new'            => __( 'Yeni ekle', 'kaihl-yf' ),
				/* translators: %s: item name */
				'add_new_item'       => sprintf( __( 'Yeni %s ekle', 'kaihl-yf' ), $def['singular'] ),
				/* translators: %s: item name */
				'edit_item'          => sprintf( __( '%s düzenle', 'kaihl-yf' ), $def['singular'] ),
				'search_items'       => __( 'Ara', 'kaihl-yf' ),
				'not_found'          => __( 'Kayıt bulunamadı.', 'kaihl-yf' ),
				'not_found_in_trash' => __( 'Çöp kutusunda kayıt yok.', 'kaihl-yf' ),
				'featured_image'     => isset( $def['image'] ) ? $def['image'] : __( 'Görsel', 'kaihl-yf' ),
				'set_featured_image' => __( 'Görsel seç', 'kaihl-yf' ),
				'remove_featured_image' => __( 'Görseli kaldır', 'kaihl-yf' ),
			],
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'kyf',
			'show_in_rest'        => false, // classic editor: plain paragraphs, matching the site's markup
			'supports'            => $def['supports'],
			'hierarchical'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'menu_icon'           => $def['icon'],
		] + ( 'kyf_committee' === $type ? [
			// Own capabilities, so each case role can be allowed only its own committee (see roles.php).
			'capability_type' => [ 'kyf_committee', 'kyf_committees' ],
			'map_meta_cap'    => true,
			'capabilities'    => [ 'create_posts' => 'create_kyf_committees' ],
		] : [] ) );
	}

	register_taxonomy( 'kyf_contact_group', 'kyf_contact', [
		'labels'            => [
			'name'          => __( 'İletişim Grupları', 'kaihl-yf' ),
			'singular_name' => __( 'İletişim Grubu', 'kaihl-yf' ),
			'add_new_item'  => __( 'Yeni grup ekle', 'kaihl-yf' ),
			'edit_item'     => __( 'Grubu düzenle', 'kaihl-yf' ),
			'menu_name'     => __( 'İletişim Grupları', 'kaihl-yf' ),
		],
		'public'            => false,
		'show_ui'           => true,
		'show_in_menu'      => false,
		'show_admin_column' => true,
		'hierarchical'      => true, // checkbox list on the card screen
		'rewrite'           => false,
		'show_in_rest'      => false,
	] );
} );

/* ---------- admin list: order by "Sıra", show it as a column ---------- */

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	$type = $query->get( 'post_type' );
	if ( is_string( $type ) && in_array( $type, kyf_post_type_names(), true ) && ! $query->get( 'orderby' ) ) {
		$query->set( 'orderby', [ 'menu_order' => 'ASC', 'date' => 'ASC' ] );
	}
} );

foreach ( kyf_post_type_names() as $kyf_type ) {
	add_filter( "manage_{$kyf_type}_posts_columns", function ( $cols ) {
		$new = [];
		foreach ( $cols as $k => $v ) {
			if ( 'title' === $k ) {
				$new['kyf_order'] = __( 'Sıra', 'kaihl-yf' );
			}
			$new[ $k ] = $v;
		}
		unset( $new['date'] );
		return $new;
	} );
	add_action( "manage_{$kyf_type}_posts_custom_column", function ( $col, $post_id ) {
		if ( 'kyf_order' === $col ) {
			echo (int) get_post_field( 'menu_order', $post_id );
		}
	}, 10, 2 );
}
unset( $kyf_type );

/* ---------- contact groups: display order and number of columns ---------- */

function kyf_group_fields( $term = null ) {
	$order = $term ? (int) get_term_meta( $term->term_id, 'kyf_order', true ) : 0;
	$cols  = $term ? (int) get_term_meta( $term->term_id, 'kyf_columns', true ) : 2;
	$cols  = 3 === $cols ? 3 : 2;
	return [ $order, $cols ];
}

add_action( 'kyf_contact_group_add_form_fields', function () {
	?>
	<div class="form-field"><label for="kyf_order"><?php esc_html_e( 'Sıra', 'kaihl-yf' ); ?></label><input type="number" name="kyf_order" id="kyf_order" value="0"></div>
	<div class="form-field"><label for="kyf_columns"><?php esc_html_e( 'Sütun sayısı', 'kaihl-yf' ); ?></label><select name="kyf_columns" id="kyf_columns"><option value="2">2</option><option value="3">3</option></select></div>
	<?php
} );

add_action( 'kyf_contact_group_edit_form_fields', function ( $term ) {
	list( $order, $cols ) = kyf_group_fields( $term );
	?>
	<tr class="form-field"><th><label for="kyf_order"><?php esc_html_e( 'Sıra', 'kaihl-yf' ); ?></label></th><td><input type="number" name="kyf_order" id="kyf_order" value="<?php echo esc_attr( $order ); ?>"></td></tr>
	<tr class="form-field"><th><label for="kyf_columns"><?php esc_html_e( 'Sütun sayısı', 'kaihl-yf' ); ?></label></th><td><select name="kyf_columns" id="kyf_columns"><option value="2" <?php selected( $cols, 2 ); ?>>2</option><option value="3" <?php selected( $cols, 3 ); ?>>3</option></select></td></tr>
	<?php
} );

$kyf_save_group = function ( $term_id ) {
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	// Nonce is checked by WordPress core for the term add/edit forms before these hooks run.
	if ( isset( $_POST['kyf_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, 'kyf_order', (int) $_POST['kyf_order'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	if ( isset( $_POST['kyf_columns'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, 'kyf_columns', 3 === (int) $_POST['kyf_columns'] ? 3 : 2 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
};
add_action( 'created_kyf_contact_group', $kyf_save_group );
add_action( 'edited_kyf_contact_group', $kyf_save_group );
unset( $kyf_save_group );

add_filter( 'manage_edit-kyf_contact_group_columns', function ( $cols ) {
	unset( $cols['description'], $cols['slug'] );
	$cols['kyf_order'] = __( 'Sıra', 'kaihl-yf' );
	return $cols;
} );
add_filter( 'manage_kyf_contact_group_custom_column', function ( $out, $col, $term_id ) {
	return 'kyf_order' === $col ? (string) (int) get_term_meta( $term_id, 'kyf_order', true ) : $out;
}, 10, 3 );
