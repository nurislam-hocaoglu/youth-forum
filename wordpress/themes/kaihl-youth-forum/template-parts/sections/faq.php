<?php
/**
 * FAQ page: native <details> disclosures, animated by chamber.js.
 */

defined( 'ABSPATH' ) || exit;
?>

    <section class="faq-section" id="faq" aria-labelledby="faq-title">
      <div class="page-width faq-layout">
        <div>
          <h2 id="faq-title"><?php echo esc_html( yf( 'faq_title' ) ); ?></h2>
        </div>
        <div class="faq-list">
          <?php foreach ( yf_items( 'kyf_faq' ) as $q ) : ?>
          <details>
            <summary><?php echo esc_html( $q['title'] ); ?><span>+</span></summary>
            <?php echo yf_rich( $q['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post ?>
          </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
