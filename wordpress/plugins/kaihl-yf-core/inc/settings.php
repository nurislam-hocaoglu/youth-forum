<?php
/**
 * "Forum Ayarları" page: every single text and image of the site, grouped in tabs.
 * Stored in one option (kyf_settings). Fields never saved fall back to the original content.
 */

defined( 'ABSPATH' ) || exit;

const KYF_OPTION = 'kyf_settings';

/** Value of a setting: saved value, or the original site content if never saved. */
function kyf_get( $key ) {
	$saved  = get_option( KYF_OPTION, [] );
	$fields = kyf_settings_fields();
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		// An image left empty means "use the original image".
		if ( '' === $saved[ $key ] && isset( $fields[ $key ] ) && 'image' === $fields[ $key ][0] ) {
			return $fields[ $key ][2];
		}
		return $saved[ $key ];
	}
	return isset( $fields[ $key ] ) ? $fields[ $key ][2] : '';
}

add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Youth Forum', 'kaihl-yf' ),
		__( 'Youth Forum', 'kaihl-yf' ),
		'edit_pages',
		'kyf',
		'kyf_render_settings_page',
		'dashicons-groups',
		3
	);
	add_submenu_page( 'kyf', __( 'Forum Ayarları', 'kaihl-yf' ), __( 'Forum Ayarları', 'kaihl-yf' ), 'edit_pages', 'kyf', 'kyf_render_settings_page' );
}, 9 );

// After the content types, so it sits right under "İletişim Kartları".
add_action( 'admin_menu', function () {
	global $submenu;
	add_submenu_page( 'kyf', __( 'İletişim Grupları', 'kaihl-yf' ), __( 'İletişim Grupları', 'kaihl-yf' ), 'manage_categories', 'edit-tags.php?taxonomy=kyf_contact_group&post_type=kyf_contact' );
	if ( empty( $submenu['kyf'] ) ) {
		return;
	}
	$items = $submenu['kyf'];
	$group = array_pop( $items );
	$pos   = 0;
	foreach ( $items as $i => $item ) {
		if ( 'edit.php?post_type=kyf_contact' === $item[2] ) {
			$pos = $i + 1;
		}
	}
	array_splice( $items, $pos ?: count( $items ), 0, [ $group ] );
	$submenu['kyf'] = array_values( $items ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}, 20 );

// Keep "Youth Forum" highlighted while editing contact groups.
add_filter( 'parent_file', function ( $parent ) {
	$screen = get_current_screen();
	return ( $screen && 'kyf_contact_group' === $screen->taxonomy ) ? 'kyf' : $parent;
} );

// Editors (not only administrators) may save these settings.
add_filter( 'option_page_capability_kyf_settings_group', function () {
	return 'edit_pages';
} );

add_action( 'admin_init', function () {
	register_setting( 'kyf_settings_group', KYF_OPTION, [
		'type'              => 'array',
		'sanitize_callback' => 'kyf_sanitize_settings',
		'default'           => [],
	] );
} );

/** Only the submitted tab is replaced; other tabs keep their saved values. */
function kyf_sanitize_settings( $input ) {
	$saved  = get_option( KYF_OPTION, [] );
	$saved  = is_array( $saved ) ? $saved : [];
	$tab    = isset( $_POST['kyf_tab'] ) ? sanitize_key( wp_unslash( $_POST['kyf_tab'] ) ) : '';
	$schema = kyf_settings_schema();
	if ( ! isset( $schema[ $tab ] ) || ! is_array( $input ) ) {
		return $saved;
	}
	foreach ( $schema[ $tab ]['fields'] as $key => $field ) {
		$value = isset( $input[ $key ] ) ? $input[ $key ] : '';
		switch ( $field[0] ) {
			case 'image':
				$saved[ $key ] = absint( $value ) ?: '';
				break;
			case 'url':
				$saved[ $key ] = esc_url_raw( trim( $value ), [ 'http', 'https', 'mailto', 'tel' ] );
				if ( '' === $saved[ $key ] && 0 === strpos( trim( $value ), '#' ) ) {
					$saved[ $key ] = '#' . sanitize_title( substr( trim( $value ), 1 ) );
				}
				break;
			case 'textarea':
			case 'lines':
				$saved[ $key ] = sanitize_textarea_field( $value );
				break;
			case 'date':
				$saved[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : $field[2];
				break;
			case 'time':
				$saved[ $key ] = preg_match( '/^\d{2}:\d{2}$/', $value ) ? $value : $field[2];
				break;
			case 'select':
				$saved[ $key ] = isset( $field[3][ $value ] ) ? $value : $field[2];
				break;
			default:
				$saved[ $key ] = sanitize_text_field( $value );
		}
	}
	if ( isset( $saved['event_utc_offset'] ) && ! preg_match( '/^[+-]\d{2}:\d{2}$/', $saved['event_utc_offset'] ) ) {
		$saved['event_utc_offset'] = '+03:00';
		add_settings_error( KYF_OPTION, 'kyf-offset', __( 'Saat dilimi +03:00 biçiminde olmalı; varsayılan değer kullanıldı.', 'kaihl-yf' ), 'warning' );
	}
	return $saved;
}

function kyf_render_settings_page() {
	$schema = kyf_settings_schema();
	$tabs   = array_keys( $schema );
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $tabs[0];
	if ( 'tools' !== $tab && ! isset( $schema[ $tab ] ) ) {
		$tab = $tabs[0];
	}
	?>
	<div class="wrap kyf-settings">
		<h1><?php esc_html_e( 'Forum Ayarları', 'kaihl-yf' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Sitede görünen metinler İngilizce girilmelidir; ziyaretçiler siteyi İngilizce görür. Tasarım değişmez, yalnızca içerik güncellenir.', 'kaihl-yf' ); ?></p>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $schema as $id => $def ) : ?>
				<a class="nav-tab <?php echo $id === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=kyf&tab=' . $id ) ); ?>"><?php echo esc_html( $def['title'] ); ?></a>
			<?php endforeach; ?>
			<a class="nav-tab <?php echo 'tools' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=kyf&tab=tools' ) ); ?>"><?php esc_html_e( 'Araçlar', 'kaihl-yf' ); ?></a>
		</nav>
		<?php settings_errors(); ?>
		<?php if ( 'tools' === $tab ) : kyf_render_tools_tab(); else : ?>
			<?php if ( ! empty( $schema[ $tab ]['note'] ) ) : ?>
				<div class="notice notice-info inline"><p><?php echo esc_html( $schema[ $tab ]['note'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( 'apply' === $tab ) { kyf_apply_preview_links(); } ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'kyf_settings_group' ); ?>
				<input type="hidden" name="kyf_tab" value="<?php echo esc_attr( $tab ); ?>">
				<table class="form-table" role="presentation">
					<?php foreach ( $schema[ $tab ]['fields'] as $key => $field ) : kyf_render_field( $key, $field ); endforeach; ?>
				</table>
				<?php submit_button( __( 'Değişiklikleri kaydet', 'kaihl-yf' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

function kyf_render_field( $key, $field ) {
	list( $type, $label, $default ) = $field;
	$value = kyf_get( $key );
	$name  = KYF_OPTION . '[' . $key . ']';
	$id    = 'kyf-' . $key;
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
	switch ( $type ) {
		case 'image':
			kyf_image_picker( $name, $id, $value, $default );
			break;
		case 'textarea':
		case 'lines':
			printf( '<textarea class="large-text" rows="%d" id="%s" name="%s">%s</textarea>', 'lines' === $type ? 4 : 3, esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
			break;
		case 'date':
		case 'time':
			printf( '<input type="%s" id="%s" name="%s" value="%s">', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			break;
		case 'select':
			printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
			foreach ( $field[3] as $opt => $opt_label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $opt_label ) );
			}
			echo '</select>';
			break;
		default:
			printf( '<input type="text" class="large-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
	}
	if ( '' !== $default && ! in_array( $type, [ 'image', 'select' ], true ) && $value !== $default ) {
		echo '<p class="description">' . esc_html__( 'Orijinal metin:', 'kaihl-yf' ) . ' <code>' . esc_html( $default ) . '</code></p>';
	}
	echo '</td></tr>';
}

/** Media-library picker. Value: attachment ID, or empty to use the original image shipped with the theme. */
function kyf_image_picker( $name, $id, $value, $default ) {
	$url = $value ? wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
	if ( ! $url && $default && function_exists( 'get_theme_file_uri' ) ) {
		$url = get_theme_file_uri( $default );
	}
	?>
	<div class="kyf-image" data-default="<?php echo esc_attr( $default ? get_theme_file_uri( $default ) : '' ); ?>">
		<img class="kyf-image__preview" src="<?php echo esc_url( $url ); ?>" alt="" <?php echo $url ? '' : 'hidden'; ?>>
		<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<p>
			<button type="button" class="button kyf-image__pick"><?php esc_html_e( 'Görsel seç', 'kaihl-yf' ); ?></button>
			<button type="button" class="button-link kyf-image__reset"><?php esc_html_e( 'Orijinal görsele dön', 'kaihl-yf' ); ?></button>
		</p>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_kyf' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'kyf-admin', KYF_URL . 'assets/admin.js', [ 'jquery' ], KYF_VERSION, true );
	wp_localize_script( 'kyf-admin', 'kyfAdmin', [ 'choose' => __( 'Görsel seç', 'kaihl-yf' ) ] );
	wp_enqueue_style( 'kyf-admin', KYF_URL . 'assets/admin.css', [], KYF_VERSION );
} );
