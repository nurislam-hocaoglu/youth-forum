<?php
/**
 * "Youth Forum" page: heading, lead, principles and the side note.
 */

defined( 'ABSPATH' ) || exit;
?>

    <section class="intro-section" id="forum" aria-labelledby="intro-title">
      <div class="page-width section-grid">
        <div class="intro-content">
          <h2 id="intro-title"><?php echo esc_html( yf( 'forum_title_1' ) ); ?><br><span><?php echo esc_html( yf( 'forum_title_2' ) ); ?></span></h2>
          <p class="intro-lead"><?php echo esc_html( yf( 'forum_lead' ) ); ?></p>
          <div class="principles" aria-label="Our approach">
            <?php foreach ( yf_lines( 'forum_principles' ) as $i => $principle ) : ?>
            <div><span><?php echo esc_html( sprintf( '%02d /', $i + 1 ) ); ?></span><strong><?php echo esc_html( $principle ); ?></strong></div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="intro-note">
          <span class="note-rule"></span>
          <p><?php echo esc_html( yf( 'forum_note' ) ); ?></p>
          <span class="note-sign"><?php echo esc_html( yf( 'forum_note_sign' ) ); ?></span>
        </div>
      </div>
    </section>
