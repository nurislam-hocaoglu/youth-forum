<?php
/**
 * Applications page ("Stay Tuned"): the announcement the "Apply now" button opens.
 */

defined( 'ABSPATH' ) || exit;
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

