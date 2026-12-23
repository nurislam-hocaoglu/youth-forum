<?php
/**
 * Applications page, opened by "Apply now" and the menu. It follows the dates in Forum Ayarları → Başvuru:
 * - before the opening day: "Stay Tuned" with the opening date;
 * - while open: a short guide on the left and, on the right, the button that opens the Google Form;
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
	$yf_form    = trim( (string) yf( 'apply_form_url' ) );
	$yf_contact = trim( (string) yf( 'apply_contact' ) );
	$yf_points  = array_filter( array_map( 'trim', explode( "\n", (string) yf( 'apply_points' ) ) ) );
	?>
      <div class="page-width apply-layout">
        <div class="apply-info">
          <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
          <h2 class="apply-title"><?php echo esc_html( yf( 'apply_open_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_open_accent' ) ); ?></span></h2>
          <p class="apply-lead"><?php echo esc_html( $yf_text( 'apply_open_lead' ) ); ?></p>
          <dl class="apply-facts">
            <?php if ( $yf_window ) : ?><div><dt>Applications</dt><dd><?php echo esc_html( $yf_window ); ?></dd></div><?php endif; ?>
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

        <div class="apply-card apply-card--form">
          <p class="apply-card__kicker">Application form</p>
          <h3 class="apply-card__title">Ready to apply?</h3>
          <?php if ( $yf_form ) : ?>
          <p class="apply-card__text">The application form opens in Google Forms, in a new tab. Take a look at the cases first, so you know which ones you would like to join.</p>
          <a class="hero-btn hero-btn-primary apply-cta" href="<?php echo esc_url( $yf_form ); ?>" target="_blank" rel="noopener"><?php echo esc_html( yf( 'apply_form_button' ) ); ?> <span aria-hidden="true">↗</span></a>
          <?php else : ?>
          <p class="apply-card__text">The application form will be available here soon. In the meantime, take a look at the cases.</p>
          <span class="hero-btn apply-cta is-waiting" aria-disabled="true">Form coming soon</span>
          <?php endif; ?>
          <?php if ( $yf_day( 'apply_deadline' ) ) : ?><p class="apply-card__deadline">Applications close on <strong><?php echo esc_html( $yf_day( 'apply_deadline' ) ); ?></strong>.</p><?php endif; ?>
          <a class="apply-card__link" href="#agenda">Explore the ten cases <span aria-hidden="true">→</span></a>
        </div>
      </div>
<?php endif; ?>
    </section>
