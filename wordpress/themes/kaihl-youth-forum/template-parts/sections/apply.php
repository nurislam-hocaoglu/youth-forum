<?php
/**
 * Applications page, opened by "Apply now" and the menu. While applications are open (Forum Ayarları →
 * Başvuru): a short guide on the left and, on the right, the button that opens the Google Form.
 * While they are closed: the "Stay Tuned" announcement.
 */

defined( 'ABSPATH' ) || exit;

$yf_open = function_exists( 'kyf_apply_is_open' ) && kyf_apply_is_open();

if ( ! $yf_open ) :
	?>

    <section class="stay-section" id="apply" aria-labelledby="apply-title">
      <div class="page-width stay-inner">
        <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
        <h2 id="apply-title" class="stay-title"><?php echo esc_html( yf( 'apply_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_title_accent' ) ); ?></span></h2>
        <span class="stay-rule" aria-hidden="true"></span>
        <p class="stay-lead"><?php echo esc_html( yf( 'apply_lead' ) ); ?></p>
        <p class="stay-date"><?php echo yf_date_text( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in yf_date_text() ?></p>
        <?php if ( yf( 'apply_button_text' ) ) : ?>
        <a class="hero-btn stay-back" href="<?php echo esc_url( yf( 'apply_button_url' ) ); ?>"><?php echo esc_html( yf( 'apply_button_text' ) ); ?></a>
        <?php endif; ?>
      </div>
    </section>

	<?php
	return;
endif;

$yf_form     = trim( (string) yf( 'apply_form_url' ) );
$yf_deadline = function_exists( 'kyf_apply_deadline_text' ) ? kyf_apply_deadline_text() : '';
$yf_contact  = trim( (string) yf( 'apply_contact' ) );
$yf_points   = array_filter( array_map( 'trim', explode( "\n", (string) yf( 'apply_points' ) ) ) );
?>

    <section class="apply-page" id="apply" aria-labelledby="apply-title">
      <div class="page-width apply-layout">
        <div class="apply-info">
          <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
          <h2 id="apply-title" class="apply-title"><?php echo esc_html( yf( 'apply_open_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_open_accent' ) ); ?></span></h2>
          <p class="apply-lead"><?php echo esc_html( yf( 'apply_open_lead' ) ); ?></p>
          <dl class="apply-facts">
            <div><dt>Dates</dt><dd><?php echo yf_date_text( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in yf_date_text() ?></dd></div>
            <div><dt>Venue</dt><dd><?php echo esc_html( yf( 'location_name' ) ?: 'Kartal Anadolu İmam Hatip High School' ); ?></dd></div>
            <?php if ( $yf_deadline ) : ?><div><dt>Deadline</dt><dd><?php echo esc_html( $yf_deadline ); ?></dd></div><?php endif; ?>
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
          <?php if ( $yf_deadline ) : ?><p class="apply-card__deadline">Applications close on <strong><?php echo esc_html( $yf_deadline ); ?></strong>.</p><?php endif; ?>
          <a class="apply-card__link" href="#agenda">Explore the ten cases <span aria-hidden="true">→</span></a>
        </div>
      </div>
    </section>
