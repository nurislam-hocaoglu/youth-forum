<?php
/**
 * Closes <main>, then the footer: brand, links, conference facts, Instagram, sponsors.
 */

defined( 'ABSPATH' ) || exit;

$yf_emblem = yf_img( yf( 'emblem' ) );
?>
  </main>



  <footer class="site-footer">
    <div class="page-width footer-grid">
      <a class="footer-brand" href="#top" aria-label="KAIHL Youth Forum home">
        <span class="footer-brand__tile footer-brand__mark"><?php if ( $yf_emblem ) : ?><img class="brand-logo brand-logo-footer" src="<?php echo esc_url( $yf_emblem[0] ); ?>" loading="eager" decoding="async" alt=""<?php echo yf_img_size_attrs( $yf_emblem, 240, 162 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php endif; ?></span>
        <span class="footer-brand__text"><strong><?php echo esc_html( yf( 'footer_title' ) ); ?></strong><span><?php echo esc_html( yf( 'footer_tagline' ) ); ?></span></span>
      </a>
      <nav class="footer-col" aria-label="Footer">
        <span class="footer-kicker"><?php echo esc_html( yf( 'footer_explore' ) ); ?></span>
        <?php foreach ( yf_menu( 'footer' ) as $item ) : ?><a href="<?php echo esc_url( $item[1] ); ?>"><?php echo esc_html( $item[0] ); ?></a><?php endforeach; ?>

      </nav>
      <div class="footer-col">
        <span class="footer-kicker"><?php echo esc_html( yf( 'footer_conference' ) ); ?></span>
        <?php foreach ( yf_lines( 'footer_conf_lines' ) as $line ) : ?>
        <p><?php echo esc_html( $line ); ?></p>
        <?php endforeach; ?>
        <span class="footer-kicker footer-kicker--follow"><?php echo esc_html( yf( 'footer_follow' ) ); ?></span>
        <a class="footer-ig" href="<?php echo esc_url( yf( 'instagram_url' ) ); ?>" target="_blank" rel="noopener"><?php echo yf_icon( 'instagram' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( yf( 'instagram_handle' ) ); ?></span></a>
      </div>
    </div>
    <div class="page-width footer-partners" aria-labelledby="partners-title">
      <span class="footer-kicker" id="partners-title"><?php echo esc_html( yf( 'footer_partners' ) ); ?></span>
      <ul class="partner-logos">
        <?php
        foreach ( yf_items( 'kyf_partner' ) as $partner ) :
			$logo = yf_img( $partner['image'] );
			if ( ! $logo ) {
				continue;
			}
			$img = '<img src="' . esc_url( $logo[0] ) . '" loading="eager" decoding="async" alt="' . esc_attr( $partner['title'] ) . '"' . yf_img_size_attrs( $logo ) . '>';
			if ( ! empty( $partner['url'] ) ) {
				$img = '<a href="' . esc_url( $partner['url'] ) . '" target="_blank" rel="noopener" style="display:block;width:100%;height:100%">' . $img . '</a>';
			}
			?>
        <li class="partner"><span class="partner__mark"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="page-width footer-bottom"><span><?php echo esc_html( yf( 'footer_bottom' ) ); ?></span></div>
  </footer>

  <?php wp_footer(); ?>
</body>
</html>
