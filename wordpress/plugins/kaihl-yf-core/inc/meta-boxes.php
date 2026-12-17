<?php
/**
 * Extra fields for each content type, plus the read API the theme uses (kyf_items()).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', function ( $post_type ) {
	$types = kyf_post_types();
	if ( ! isset( $types[ $post_type ] ) ) {
		return;
	}
	$def = $types[ $post_type ];
	if ( $def['fields'] || ! empty( $def['editor'] ) ) {
		add_meta_box( 'kyf_fields', __( 'İçerik alanları', 'kaihl-yf' ), 'kyf_render_meta_box', $post_type, 'normal', 'high' );
	}
	if ( in_array( 'page-attributes', $def['supports'], true ) ) {
		// Rename WordPress' "Page Attributes" box to what it does here.
		add_filter( 'gettext', 'kyf_rename_order_box', 10, 3 );
	}
} );

function kyf_rename_order_box( $translation, $text, $domain ) {
	if ( 'default' === $domain && in_array( $text, [ 'Page Attributes', 'Attributes' ], true ) ) {
		return __( 'Sıralama', 'kaihl-yf' );
	}
	if ( 'default' === $domain && 'Order' === $text ) {
		return __( 'Sıra (küçük sayı önce gösterilir)', 'kaihl-yf' );
	}
	return $translation;
}

// Explain what the title box is for, in place of "Add title".
add_filter( 'enter_title_here', function ( $text, $post ) {
	$types = kyf_post_types();
	return isset( $types[ $post->post_type ] ) ? $types[ $post->post_type ]['title'] : $text;
}, 10, 2 );

function kyf_render_meta_box( $post ) {
	$def = kyf_post_types()[ $post->post_type ];
	wp_nonce_field( 'kyf_save_' . $post->ID, 'kyf_nonce' );
	if ( ! empty( $def['editor'] ) ) {
		echo '<p class="description">' . esc_html( $def['editor'] ) . '</p>';
	}
	if ( ! empty( $def['image'] ) && get_post_meta( $post->ID, '_kyf_asset', true ) && ! has_post_thumbnail( $post ) ) {
		echo '<p class="description">' . esc_html__( 'Şu an sitedeki orijinal görsel kullanılıyor. Değiştirmek için sağdaki görsel kutusundan yeni görsel seçin.', 'kaihl-yf' ) . '</p>';
	}
	if ( ! $def['fields'] ) {
		return;
	}
	echo '<table class="form-table" role="presentation">';
	foreach ( $def['fields'] as $key => $field ) {
		$value = get_post_meta( $post->ID, 'kyf_' . $key, true );
		$id    = 'kyf_' . $key;
		echo '<tr><th><label for="' . esc_attr( $id ) . '">' . esc_html( $field[1] ) . '</label></th><td>';
		if ( 'textarea' === $field[0] ) {
			printf( '<textarea class="large-text" rows="3" id="%1$s" name="%1$s">%2$s</textarea>', esc_attr( $id ), esc_textarea( $value ) );
		} elseif ( 'select' === $field[0] ) {
			printf( '<select id="%1$s" name="%1$s">', esc_attr( $id ) );
			foreach ( $field[3] as $opt => $label ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
			}
			echo '</select>';
		} else {
			printf( '<input type="text" class="large-text" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $id ), esc_attr( $value ) );
		}
		if ( $field[2] ) {
			echo '<p class="description">' . esc_html( $field[2] ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	$types = kyf_post_types();
	if ( ! isset( $types[ $post->post_type ] ) || ! isset( $_POST['kyf_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kyf_nonce'] ) ), 'kyf_save_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( $types[ $post->post_type ]['fields'] as $key => $field ) {
		$raw = isset( $_POST[ 'kyf_' . $key ] ) ? wp_unslash( $_POST[ 'kyf_' . $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below per type
		switch ( $field[0] ) {
			case 'textarea':
				$value = sanitize_textarea_field( $raw );
				break;
			case 'url':
				$value = esc_url_raw( trim( $raw ) );
				break;
			case 'select':
				$value = isset( $field[3][ $raw ] ) ? $raw : (string) array_key_first( $field[3] );
				break;
			default:
				$value = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, 'kyf_' . $key, $value );
	}
}, 10, 2 );

/* ---------- read API for the theme ---------- */

/**
 * Published items of a content type, in "Sıra" order, as plain arrays:
 * id, title, content (HTML), image (attachment ID or theme asset path) and every extra field.
 */
function kyf_items( $type, $args = [] ) {
	$types = kyf_post_types();
	if ( ! isset( $types[ $type ] ) ) {
		return [];
	}
	$posts = get_posts( array_merge( [
		'post_type'        => $type,
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'orderby'          => [ 'menu_order' => 'ASC', 'date' => 'ASC' ],
		'suppress_filters' => false,
	], $args ) );
	$items = [];
	foreach ( $posts as $post ) {
		$item = [
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'content' => $post->post_content,
			'image'   => get_post_thumbnail_id( $post ) ?: get_post_meta( $post->ID, '_kyf_asset', true ),
		];
		foreach ( $types[ $type ]['fields'] as $key => $field ) {
			$item[ $key ] = get_post_meta( $post->ID, 'kyf_' . $key, true );
		}
		$items[] = $item;
	}
	return $items;
}

/** Contact groups in order, each with its cards. */
function kyf_contact_groups() {
	$terms = get_terms( [ 'taxonomy' => 'kyf_contact_group', 'hide_empty' => false ] );
	if ( is_wp_error( $terms ) ) {
		return [];
	}
	usort( $terms, function ( $a, $b ) {
		return (int) get_term_meta( $a->term_id, 'kyf_order', true ) <=> (int) get_term_meta( $b->term_id, 'kyf_order', true );
	} );
	$groups = [];
	foreach ( $terms as $term ) {
		$items = kyf_items( 'kyf_contact', [ 'tax_query' => [ [ 'taxonomy' => 'kyf_contact_group', 'terms' => $term->term_id ] ] ] );
		if ( ! $items ) {
			continue;
		}
		list( , $cols ) = kyf_group_fields( $term );
		$groups[] = [ 'title' => $term->name, 'columns' => $cols, 'items' => $items ];
	}
	return $groups;
}
