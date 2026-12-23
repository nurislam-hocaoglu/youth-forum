<?php
/**
 * Delegate applications.
 *
 * Applications are collected with a Google Form. The site's "Applications" page shows a short guide
 * and a button that opens the form (Forum Ayarları → Başvuru: open or closed, form address, closing
 * date, texts). Answers are read in Google Forms, under the form's "Responses" tab.
 */

defined( 'ABSPATH' ) || exit;

/** Applications are open when "Açık" is chosen and the closing date (if any) has not passed. */
function kyf_apply_is_open() {
	if ( 'open' !== kyf_get( 'apply_state' ) ) {
		return false;
	}
	$deadline = trim( (string) kyf_get( 'apply_deadline' ) );
	if ( '' === $deadline ) {
		return true;
	}
	$end = date_create_immutable( $deadline . ' 23:59:59', wp_timezone() );
	return ! $end || current_datetime() <= $end;
}

/** "31 January 2027", or '' when no closing date is set. */
function kyf_apply_deadline_text() {
	$deadline = trim( (string) kyf_get( 'apply_deadline' ) );
	$date     = $deadline ? date_create_immutable( $deadline, wp_timezone() ) : false;
	return $date ? $date->format( 'j F Y' ) : '';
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
