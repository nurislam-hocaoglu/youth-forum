<?php
/**
 * Delegate applications.
 *
 * Applications are collected with a Google Form. The site's "Applications" page follows the dates in
 * Forum Ayarları → Başvuru:
 * - before the opening day:      "Stay Tuned" with the opening date        (phase "soon")
 * - opening day to closing day:  a short guide and the list of forms       (phase "open")
 * - after the closing day:       "Applications Closed" and the results day (phase "ended")
 * "Her zaman Stay Tuned" keeps the first page whatever the dates. Days start and end in the site's
 * time zone (Ayarlar → Genel). Answers are read in Google Forms, under the form's "Responses" tab.
 */

defined( 'ABSPATH' ) || exit;

/** The five Google Forms, in the order they are listed: key => title. */
function kyf_apply_forms() {
	return [
		'individual' => 'Individual',
		'delegation' => 'Delegation',
		'chairboard' => 'Chairboard Member',
		'visitor' => 'Visitor Attendance',
		'accommodation' => 'Accommodation',
	];
}

/** A date setting at the start (or, with $end_of_day, the end) of that day; null when empty. */
function kyf_apply_day( $key, $end_of_day = false ) {
	$value = trim( (string) kyf_get( $key ) );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}
	$day = date_create_immutable( $value . ( $end_of_day ? ' 23:59:59' : ' 00:00:00' ), wp_timezone() );
	return $day ?: null;
}

/**
 * Today, or the day in ?yf_date=2027-02-09 while trying the page out. The address only works for
 * administrators and on a local copy of the site; visitors always get the real date.
 */
function kyf_apply_now() {
	$day = isset( $_GET['yf_date'] ) && is_string( $_GET['yf_date'] ) ? sanitize_text_field( wp_unslash( $_GET['yf_date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) && ( current_user_can( 'manage_options' ) || kyf_is_local_copy() ) ) {
		$date = date_create_immutable( $day . ' 12:00:00', wp_timezone() );
		if ( $date ) {
			return $date;
		}
	}
	return current_datetime();
}

/**
 * A copy on this computer (LocalWP's *.local, localhost). The environment type alone is not enough:
 * a site moved to hosting can keep "local" in wp-config.php, and visitors must not set the date there.
 */
function kyf_is_local_copy() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return 'local' === wp_get_environment_type() && ( 'localhost' === $host || '127.0.0.1' === $host || '.local' === substr( $host, -6 ) || '.test' === substr( $host, -5 ) );
}

/** Links on the Başvuru tab that open the page as it will look on a given day. */
function kyf_apply_preview_links() {
	$opens   = kyf_apply_day( 'apply_opens' );
	$ends    = kyf_apply_day( 'apply_deadline' );
	$results = kyf_apply_day( 'apply_results' );
	$days    = array_filter( [
		__( 'Açılmadan önce', 'kaihl-yf' )   => $opens ? $opens->modify( '-1 day' ) : null,
		__( 'Başvurular açıkken', 'kaihl-yf' ) => $opens ? $opens->modify( '+1 day' ) : null,
		__( 'Kapandıktan sonra', 'kaihl-yf' ) => $ends ? $ends->modify( '+1 day' ) : null,
		__( 'Sonuç günü', 'kaihl-yf' )        => $results,
	] );
	if ( ! $days ) {
		return;
	}
	echo '<p><strong>' . esc_html__( 'Sayfayı dene:', 'kaihl-yf' ) . '</strong> ';
	foreach ( $days as $label => $day ) {
		$url = add_query_arg( 'yf_date', $day->format( 'Y-m-d' ), home_url( '/' ) ) . '#apply';
		echo '<a class="button" target="_blank" href="' . esc_url( $url ) . '">' . esc_html( $label . ' (' . $day->format( 'd.m.Y' ) . ')' ) . '</a> ';
	}
	echo '</p><p class="description">' . esc_html__( 'Bu tuşlar siteyi o gündeymiş gibi açar. Yalnızca yöneticiler görür; ziyaretçiler için hiçbir şey değişmez.', 'kaihl-yf' ) . '</p>';
}

/** "soon", "open" or "ended". */
function kyf_apply_phase() {
	if ( 'closed' === kyf_get( 'apply_state' ) ) {
		return 'soon';
	}
	$now   = kyf_apply_now();
	$opens = kyf_apply_day( 'apply_opens' );
	$ends  = kyf_apply_day( 'apply_deadline', true );
	if ( $opens && $now < $opens ) {
		return 'soon';
	}
	if ( $ends && $now > $ends ) {
		return 'ended';
	}
	return 'open';
}

function kyf_apply_is_open() {
	return 'open' === kyf_apply_phase();
}

/** True from the results day on. */
function kyf_apply_results_out() {
	$day = kyf_apply_day( 'apply_results' );
	return $day && kyf_apply_now() >= $day;
}

/** "8 February 2027" for a date setting, or ''. */
function kyf_apply_date_text( $key ) {
	$day = kyf_apply_day( $key );
	return $day ? $day->format( 'j F Y' ) : '';
}

/** The closing day as text. */
function kyf_apply_deadline_text() {
	return kyf_apply_date_text( 'apply_deadline' );
}

/** Replaces {opens}, {deadline} and {results} in a text with the dates. */
function kyf_apply_text( $text ) {
	return strtr( (string) $text, [
		'{opens}'    => kyf_apply_date_text( 'apply_opens' ),
		'{deadline}' => kyf_apply_date_text( 'apply_deadline' ),
		'{results}'  => kyf_apply_date_text( 'apply_results' ),
	] );
}

/**
 * One-time update for the move to Google Forms: texts that still read as they did for the old on-site
 * form ("choose the three cases…") return to the new wording. Texts someone changed are left alone.
 */
add_action( 'init', function () {
	if ( get_option( 'kyf_apply_gform' ) ) {
		return;
	}
	$saved = get_option( KYF_OPTION, [] );
	if ( is_array( $saved ) ) {
		$old = [
			'apply_open_accent' => 'Application',
			'apply_open_lead'   => "Apply as a delegate for KAIHL Youth Forum '27. Fill in your details and choose the three cases you would most like to join. The organizing team assigns every delegate to a case and lets you know by e-mail.",
			'apply_points'      => "Open to high school students\nOne application per person\nChoose three different cases, in order of preference\nCase assignments are announced by e-mail",
		];
		foreach ( $old as $key => $text ) {
			if ( isset( $saved[ $key ] ) && str_replace( "\r", '', $saved[ $key ] ) === $text ) {
				unset( $saved[ $key ] );
			}
		}
		unset( $saved['apply_success'] );
		update_option( KYF_OPTION, $saved );
	}
	update_option( 'kyf_apply_gform', 1, false );
}, 25 );

/**
 * One-time update for the application dates (8 February – 10 March 2027, results 21 March): values
 * saved before the dates existed (an empty closing day, the old "open soon" announcement, the old
 * "Açık" choice) go back to the new defaults. Anything else someone saved is left alone.
 */
add_action( 'init', function () {
	if ( get_option( 'kyf_apply_dates_2027' ) ) {
		return;
	}
	$saved = get_option( KYF_OPTION, [] );
	if ( is_array( $saved ) ) {
		if ( isset( $saved['apply_deadline'] ) && '' === trim( (string) $saved['apply_deadline'] ) ) {
			unset( $saved['apply_deadline'] );
		}
		if ( isset( $saved['apply_state'] ) && 'open' === $saved['apply_state'] ) {
			unset( $saved['apply_state'] );
		}
		if ( isset( $saved['apply_lead'] ) && "Applications for KAIHL Youth Forum '27 will open soon. The application form and requirements will be shared here." === str_replace( "\r", '', $saved['apply_lead'] ) ) {
			unset( $saved['apply_lead'] );
		}
		update_option( KYF_OPTION, $saved );
	}
	update_option( 'kyf_apply_dates_2027', 1, false );
}, 26 );

/**
 * One-time update for the five separate forms: texts still written for the single delegate form go
 * back to the new defaults. Texts someone changed are left alone.
 */
add_action( 'init', function () {
	if ( get_option( 'kyf_apply_five_forms' ) ) {
		return;
	}
	$saved = get_option( KYF_OPTION, [] );
	if ( is_array( $saved ) ) {
		$old = [
			'apply_lead'        => "Applications for KAIHL Youth Forum '27 open on {opens} and stay open until {deadline}. The application form will be shared here.",
			'apply_open_title'  => 'Delegate',
			'apply_open_accent' => 'Applications',
			'apply_open_lead'   => "Apply as a delegate for KAIHL Youth Forum '27. Applications are made through our online form; the organizing team assigns every delegate to a case and lets you know by e-mail.",
			'apply_points'      => "Open to high school students\nOne application per person\nCase assignments are announced by e-mail",
		];
		foreach ( $old as $key => $text ) {
			if ( isset( $saved[ $key ] ) && str_replace( "\r", '', $saved[ $key ] ) === $text ) {
				unset( $saved[ $key ] );
			}
		}
		update_option( KYF_OPTION, $saved );
	}
	update_option( 'kyf_apply_five_forms', 1, false );
}, 27 );

/** One-time update: the five form links now ship as defaults, so a link field saved empty before that uses them. */
add_action( 'init', function () {
	if ( get_option( 'kyf_apply_form_links' ) ) {
		return;
	}
	$saved = get_option( KYF_OPTION, [] );
	if ( is_array( $saved ) ) {
		foreach ( array_keys( kyf_apply_forms() ) as $key ) {
			if ( isset( $saved[ 'apply_url_' . $key ] ) && '' === trim( (string) $saved[ 'apply_url_' . $key ] ) ) {
				unset( $saved[ 'apply_url_' . $key ] );
			}
		}
		update_option( KYF_OPTION, $saved );
	}
	update_option( 'kyf_apply_form_links', 1, false );
}, 28 );
