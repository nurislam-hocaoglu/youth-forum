<?php
/**
 * "Youth Forum" page: heading, about text (kicker, lead, further paragraphs).
 */

defined( 'ABSPATH' ) || exit;
?>

    <section class="intro-section" id="forum" aria-labelledby="intro-title">
      <div class="page-width section-grid">
        <div class="intro-content">
          <h2 id="intro-title"><?php echo esc_html( yf( 'forum_title_1' ) ); ?><br><span><?php echo esc_html( yf( 'forum_title_2' ) ); ?></span></h2>
          <?php if ( '' !== trim( yf( 'forum_kicker' ) ) ) : ?>
          <span class="intro-kicker"><?php echo esc_html( yf( 'forum_kicker' ) ); ?></span>
          <?php endif; ?>
          <?php if ( '' !== trim( yf( 'forum_question' ) ) ) : ?>
          <h3 class="intro-question"><?php echo esc_html( yf( 'forum_question' ) ); ?></h3>
          <?php endif; ?>
          <p class="intro-lead"><?php echo esc_html( yf( 'forum_lead' ) ); ?></p>
          <?php $yf_body = array_filter( array_map( 'trim', preg_split( '/\R\s*\R/', yf( 'forum_body' ) ) ), 'strlen' ); ?>
          <?php if ( $yf_body ) : ?>
          <div class="intro-body">
            <?php foreach ( $yf_body as $yf_p ) : ?>
            <p><?php echo esc_html( $yf_p ); ?></p>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="intro-logo" aria-hidden="true"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/yout-logo.webp' ) ); ?>" alt="" width="800" height="800" loading="eager" fetchpriority="low" decoding="async"></div>
      </div>
    </section>
