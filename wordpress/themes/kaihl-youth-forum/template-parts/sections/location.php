<?php
/**
 * Location page: venue, address, transport, two buttons and the map card.
 */

defined( 'ABSPATH' ) || exit;

$yf_map = yf( 'location_map_image' ) ? yf_img( yf( 'location_map_image' ) ) : null;
?>

    <section class="location-section" id="location" aria-labelledby="location-title">
      <div class="page-width">
        <div class="topics-heading location-heading">
          <h2 id="location-title"><?php echo esc_html( yf( 'location_title' ) ); ?></h2>
          <p><?php echo esc_html( yf( 'location_lead' ) ); ?></p>
        </div>
        <div class="location-layout">
          <div class="location-info">
            <span class="location-kicker"><?php echo esc_html( yf( 'location_kicker' ) ); ?></span>
            <h3 class="location-name"><?php echo esc_html( yf( 'location_name' ) ); ?></h3>
            <address class="location-address"><?php echo implode( '<br>', array_map( 'esc_html', yf_lines( 'location_address' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></address>
            <div class="location-transit">
              <h4><?php echo esc_html( yf( 'location_transit_title' ) ); ?></h4>
              <p><?php echo esc_html( yf( 'location_transit_text' ) ); ?></p>
            </div>
            <div class="location-actions">
              <?php if ( yf( 'location_btn1_text' ) ) : ?><a class="location-btn location-btn--primary" href="<?php echo esc_url( yf( 'location_btn1_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( yf( 'location_btn1_text' ) ); ?></a><?php endif; ?>

              <?php if ( yf( 'location_btn2_text' ) ) : ?><a class="location-btn" href="<?php echo esc_url( yf( 'location_btn2_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( yf( 'location_btn2_text' ) ); ?></a><?php endif; ?>

            </div>
          </div>
          <div class="location-map">
            <a class="location-mapcard" href="<?php echo esc_url( yf( 'location_map_url' ) ); ?>" target="_blank" rel="noopener" aria-label="Open the venue in Google Maps">
              <?php if ( $yf_map ) : ?><img class="campus-map" src="<?php echo esc_url( $yf_map[0] ); ?>" alt="" style="object-fit:cover" loading="lazy" decoding="async"><?php else : get_template_part( 'template-parts/svg/campus-map' ); endif; ?>

              <span class="location-mapcard__label location-mapcard__label--name"><strong><?php echo esc_html( yf( 'location_map_label' ) ); ?></strong></span>
            </a>
          </div>
        </div>
      </div>
    </section>
