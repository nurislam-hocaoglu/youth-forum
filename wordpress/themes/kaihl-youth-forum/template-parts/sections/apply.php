<?php
/**
 * Applications page, opened by "Apply now" and the menu. It follows the dates in Forum Ayarları → Başvuru:
 * - before the opening day: "Stay Tuned" with the opening date;
 * - while open: a short guide on the left and, on the right, the five Google Forms to choose from;
 * - after the closing day: "Applications Closed" with the results day.
 */

defined( 'ABSPATH' ) || exit;

$yf_phase  = function_exists( 'kyf_apply_phase' ) ? kyf_apply_phase() : 'soon';
$yf_text   = function ( $key ) {
	return function_exists( 'kyf_apply_text' ) ? kyf_apply_text( yf( $key ) ) : yf( $key );
};
$yf_day    = function ( $key ) {
	return function_exists( 'kyf_apply_date_text' ) ? kyf_apply_date_text( $key ) : '';
};
$yf_opens  = function_exists( 'kyf_apply_day' ) ? kyf_apply_day( 'apply_opens' ) : null;
$yf_ends   = function_exists( 'kyf_apply_day' ) ? kyf_apply_day( 'apply_deadline' ) : null;
$yf_window = '';
if ( $yf_opens && $yf_ends ) {
	$yf_window = $yf_opens->format( 'Y' ) === $yf_ends->format( 'Y' )
		? $yf_opens->format( 'j F' ) . ' – ' . $yf_ends->format( 'j F Y' )
		: $yf_opens->format( 'j F Y' ) . ' – ' . $yf_ends->format( 'j F Y' );
}
?>

    <section class="apply-page apply-page--<?php echo esc_attr( $yf_phase ); ?>" id="apply" aria-label="<?php echo esc_attr( yf( 'apply_kicker' ) ); ?>">
<?php if ( 'open' !== $yf_phase ) : ?>
      <div class="page-width stay-inner apply-notice">
        <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
        <?php if ( 'soon' === $yf_phase ) : ?>
        <h2 class="stay-title"><?php echo esc_html( yf( 'apply_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_title_accent' ) ); ?></span></h2>
        <span class="stay-rule" aria-hidden="true"></span>
        <p class="stay-lead"><?php echo esc_html( $yf_text( 'apply_lead' ) ); ?></p>
        <?php if ( $yf_window ) : ?><p class="stay-date">Applications · <?php echo esc_html( $yf_window ); ?></p><?php endif; ?>
        <?php else : ?>
        <h2 class="stay-title"><?php echo esc_html( yf( 'apply_ended_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_ended_accent' ) ); ?></span></h2>
        <span class="stay-rule" aria-hidden="true"></span>
        <p class="stay-lead"><?php echo esc_html( $yf_text( function_exists( 'kyf_apply_results_out' ) && kyf_apply_results_out() ? 'apply_results_lead' : 'apply_ended_lead' ) ); ?></p>
        <?php if ( $yf_day( 'apply_results' ) ) : ?><p class="stay-date">Results · <?php echo esc_html( $yf_day( 'apply_results' ) ); ?></p><?php endif; ?>
        <?php endif; ?>
        <?php if ( yf( 'apply_button_text' ) ) : ?>
        <a class="hero-btn stay-back" href="<?php echo esc_url( yf( 'apply_button_url' ) ); ?>"><?php echo esc_html( yf( 'apply_button_text' ) ); ?></a>
        <?php endif; ?>
      </div>
<?php
else :
	$yf_contact = trim( (string) yf( 'apply_contact' ) );
	$yf_points  = array_filter( array_map( 'trim', explode( "\n", (string) yf( 'apply_points' ) ) ) );
	?>
      <div class="page-width apply-layout">
        <div class="apply-info">
          <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
          <h2 class="apply-title"><?php echo esc_html( yf( 'apply_open_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_open_accent' ) ); ?></span></h2>
          <p class="apply-lead"><?php echo esc_html( $yf_text( 'apply_open_lead' ) ); ?></p>
          <dl class="apply-facts">
            <?php if ( $yf_window ) : ?><div><dt>Open</dt><dd><?php echo esc_html( $yf_window ); ?></dd></div><?php endif; ?>
            <?php if ( $yf_day( 'apply_results' ) ) : ?><div><dt>Results</dt><dd><?php echo esc_html( $yf_day( 'apply_results' ) ); ?></dd></div><?php endif; ?>
            <div><dt>Forum</dt><dd><?php echo yf_date_text( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in yf_date_text() ?></dd></div>
            <div><dt>Venue</dt><dd><?php echo esc_html( yf( 'location_name' ) ?: 'Kartal Anadolu İmam Hatip Lisesi' ); ?></dd></div>
          </dl>
          <?php if ( $yf_points ) : ?>
          <ul class="apply-points">
            <?php foreach ( $yf_points as $yf_point ) : ?><li><?php echo esc_html( $yf_point ); ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php if ( is_email( $yf_contact ) ) : ?>
          <p class="apply-help">Questions? <a href="mailto:<?php echo esc_attr( $yf_contact ); ?>"><?php echo esc_html( $yf_contact ); ?></a></p>
          <?php endif; ?>
        </div>

        <ul class="apply-forms" aria-label="Application forms">
          <?php
          foreach ( kyf_apply_forms() as $yf_key => $yf_name ) :
          	$yf_url  = trim( (string) yf( 'apply_url_' . $yf_key ) );
          	$yf_desc = trim( (string) yf( 'apply_text_' . $yf_key ) );
          	$yf_tag  = $yf_url ? 'a' : 'div';
          	?>
          <li><<?php echo $yf_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ?> class="apply-form-row<?php echo $yf_url ? '' : ' is-waiting'; ?>"<?php if ( $yf_url ) : ?> href="<?php echo esc_url( $yf_url ); ?>" target="_blank" rel="noopener"<?php endif; ?>>
            <span class="apply-form-row__text"><strong><?php echo esc_html( $yf_name ); ?></strong><?php if ( $yf_desc ) : ?><span><?php echo esc_html( $yf_desc ); ?></span><?php endif; ?></span>
            <span class="apply-form-row__go"><?php echo $yf_url ? 'Open form <i aria-hidden="true">↗</i>' : 'Coming soon'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text ?></span>
          </<?php echo $yf_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ?>></li>
          <?php endforeach; ?>
        </ul>
      </div>
<?php endif; ?>
    </section>
