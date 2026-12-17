<?php
/**
 * Contact page: groups of cards (forum inboxes, social, organising team…).
 */

defined( 'ABSPATH' ) || exit;
?>

    <section class="contact-section" id="contact" aria-labelledby="contact-title">
      <div class="page-width">
        <div class="topics-heading contact-heading">
          <h2 id="contact-title"><?php echo esc_html( yf( 'contact_title' ) ); ?></h2>
          <p><?php echo esc_html( yf( 'contact_lead' ) ); ?></p>
        </div>
        <?php foreach ( kyf_contact_groups() as $group ) : ?>
        <h3 class="contact-group"><?php echo esc_html( $group['title'] ); ?></h3>
        <div class="contact-grid contact-grid--<?php echo 3 === $group['columns'] ? 'three' : 'two'; ?>">
          <?php
          foreach ( $group['items'] as $card ) :
				$is_email = 'link' !== $card['kind'];
				$email    = sanitize_email( $card['email'] );
				$icon     = yf_icon( $card['icon'] ?: ( $is_email ? 'mail' : 'instagram' ) );
				$action   = '<span class="g-long">' . esc_html( $card['action_long'] ) . '</span>' . esc_html( $card['action_text'] ) . ' <span class="g-arrow" aria-hidden="true">→</span>';
				?>
          <article class="contact-card<?php echo $is_email ? '' : ' contact-card--social'; ?>">
            <div class="contact-card__head">
              <span class="contact-card__role"><?php echo esc_html( $card['title'] ); ?></span>
              <?php if ( '' !== $card['person'] ) : ?>
              <p class="contact-card__name"><?php echo esc_html( $card['person'] ); ?></p>
              <?php endif; ?>
              <?php if ( $is_email ) : ?>
              <a class="contact-card__mail" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo yf_email_html( $email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
              <?php else : ?>
              <a class="contact-card__mail" href="<?php echo esc_url( $card['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $card['label'] ); ?></a>
              <?php endif; ?>
            </div>
            <div class="contact-card__actions">
              <?php if ( $is_email ) : ?>
              <a class="contact-card__gmail" href="<?php echo esc_url( 'https://mail.google.com/mail/?view=cm&fs=1&to=' . $email ); ?>" target="_blank" rel="noopener"><?php echo $icon . $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
              <button class="contact-card__copy" type="button" data-copy="<?php echo esc_attr( $email ); ?>" aria-label="<?php echo esc_attr( 'Copy ' . $email ); ?>"><?php echo yf_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="copy-label">Copy</span></button>
              <?php else : ?>
              <a class="contact-card__gmail" href="<?php echo esc_url( $card['url'] ); ?>" target="_blank" rel="noopener"><?php echo $icon . $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
              <?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <p class="contact-status" role="status" aria-live="polite"></p>
      </div>
    </section>
