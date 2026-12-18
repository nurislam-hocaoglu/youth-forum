<?php
/**
 * Agenda page: the committees seated in the chamber. The card markup (including the hidden
 * <template> with the brief and the team) is read by chamber.js and agenda-sheet.js.
 */

defined( 'ABSPATH' ) || exit;

$yf_committees = yf_items( 'kyf_committee' );
?>

    <section class="topics-section" id="agenda" aria-labelledby="topics-title">
      <div class="page-width">
        <div class="topics-heading">
          <h2 id="topics-title"><?php echo esc_html( yf( 'agenda_title' ) ); ?></h2>
          <p><?php echo esc_html( yf( 'agenda_lead' ) ); ?></p>
        </div>
        <div class="agenda-chamber">
          <svg class="chamber-arcs" viewBox="0 0 1060 452" preserveAspectRatio="none" aria-hidden="true"><path d="M0 452 A530 400 0 0 1 1060 452"/><path d="M200 452 A330 250 0 0 1 860 452"/></svg>
          <div class="chamber-chair" aria-hidden="true"><span class="chair-no" data-chair-no><?php echo esc_html( (string) count( $yf_committees ) ); ?></span><span class="chair-title" data-chair-title><?php echo esc_html( yf( 'agenda_chair_title' ) ); ?></span></div>
        <div class="agenda-grid">
          <?php
          foreach ( $yf_committees as $i => $c ) :
				$no   = sprintf( '%02d', $i + 1 );
				$art  = $c['image'] ? yf_img( $c['image'] ) : yf_img( 'assets/agenda-' . $no . '.webp' ); // theme illustration by case order when none is uploaded
				$team = array_filter( array_map( 'trim', preg_split( '/\R/', (string) $c['team'] ) ), 'strlen' );
				?>
          <article class="agenda-card">
            <div class="agenda-art" data-art="<?php echo esc_attr( $no ); ?>" aria-hidden="true"><?php if ( $art ) : ?><img src="<?php echo esc_url( $art[0] ); ?>" alt=""<?php echo yf_img_size_attrs( $art ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> loading="eager" decoding="async"><?php endif; ?></div>
            <div class="agenda-card__body">
              <span class="agenda-no"><?php echo esc_html( $no ); ?></span>
              <h3 class="agenda-card__title"><?php if ( '' !== trim( (string) $c['prefix'] ) ) : ?><span class="title-pre"><?php echo esc_html( trim( $c['prefix'] ) ); ?> </span><?php endif; ?><?php echo esc_html( $c['title'] ); ?></h3>
            </div>
            <template class="agenda-brief"><?php if ( '' !== trim( (string) $c['topic'] ) ) : ?><p class="agenda-topic"><?php echo esc_html( $c['topic'] ); ?></p><?php endif; ?><?php echo yf_rich( $c['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post ?><?php if ( $team ) : ?><div class="agenda-team"><?php
			foreach ( $team as $row ) {
				$pair = array_map( 'trim', explode( '|', $row, 2 ) );
				echo '<span>' . esc_html( $pair[0] ) . '</span><strong>' . esc_html( isset( $pair[1] ) ? $pair[1] : '' ) . '</strong>';
			}
			?></div><?php endif; ?></template>
          </article>
          <?php endforeach; ?>
        </div>
        </div>
        <div class="topics-bottom"><span><?php echo esc_html( yf( 'agenda_bottom_left' ) ); ?></span><span><?php echo esc_html( yf( 'agenda_bottom_right' ) ); ?></span></div>
      </div>
    </section>


