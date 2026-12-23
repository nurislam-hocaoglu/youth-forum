<?php
/**
 * Home page: hero with the countdown, then the leadership block (they slide in and out together).
 */

defined( 'ABSPATH' ) || exit;

$yf_date = yf_date_text( true );
?>
    <!-- the home page: hero plus the leadership block, so they slide in and out together -->
    <section class="home-page" aria-labelledby="hero-title">
    <section class="hero hero-countdown-focus" aria-labelledby="hero-title">
<?php get_template_part( 'template-parts/svg/hero-eagle' ); ?>
      <div class="eagle-3d" aria-hidden="true"></div>
      <div class="hero-counter-veil" aria-hidden="true"></div>
      <div class="hero-vignette" aria-hidden="true"></div>
      <div class="hero-focus-content">
        <p class="hero-eyebrow hx" style="--hx:0"><?php echo esc_html( yf( 'hero_eyebrow' ) ); ?></p>
        <h1 id="hero-title" class="hero-title hx" style="--hx:1"><?php echo esc_html( yf( 'hero_title' ) ); ?> <span class="hero-year"><?php echo esc_html( yf( 'hero_year' ) ); ?></span></h1>
        <span class="hero-rule" aria-hidden="true"></span>
        <p class="hero-sub hero-slogan hx" style="--hx:2"><span><?php echo esc_html( yf( 'hero_slogan_1' ) ); ?></span> <span><?php echo esc_html( yf( 'hero_slogan_2' ) ); ?></span></p>
        <p class="hero-date hx" style="--hx:3"><?php echo $yf_date; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in yf_date_text() ?></p>
        <div class="hero-focus-countdown hx" style="--hx:3" aria-label="Time until the event">
          <div class="countdown" data-countdown>
            <div class="time-unit hx" style="--hx:4"><strong data-days>000</strong><span><?php echo esc_html( yf( 'countdown_days' ) ); ?></span></div>
            <div class="time-unit hx" style="--hx:5"><strong data-hours>00</strong><span><?php echo esc_html( yf( 'countdown_hours' ) ); ?></span></div>
            <div class="time-unit hx" style="--hx:6"><strong data-minutes>00</strong><span><?php echo esc_html( yf( 'countdown_minutes' ) ); ?></span></div>
            <div class="time-unit hx" style="--hx:7"><strong data-seconds>00</strong><span><?php echo esc_html( yf( 'countdown_seconds' ) ); ?></span></div>
          </div>
        </div>
        <?php if ( yf( 'hero_button_text' ) ) : ?>
        <div class="hero-actions hx" style="--hx:8">
          <a class="hero-btn hero-btn-primary" href="<?php echo esc_url( yf( 'hero_button_url' ) ); ?>"><?php echo esc_html( yf( 'hero_button_text' ) ); ?></a>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Leadership: shown under the countdown, part of the home page -->
    <div class="home-leaders" aria-labelledby="leaders-title">
      <div class="page-width">
        <?php if ( '' !== trim( yf( 'home_about_text' ) ) ) : ?>
        <div class="home-about">
          <?php if ( '' !== trim( yf( 'home_about_title' ) ) ) : ?><h2 class="home-about__title"><?php echo esc_html( yf( 'home_about_title' ) ); ?></h2><?php endif; ?>
          <p><?php echo esc_html( yf( 'home_about_text' ) ); ?></p>
          <?php if ( '' !== trim( yf( 'home_about_link' ) ) ) : ?><a class="home-about__link" href="#forum"><?php echo esc_html( yf( 'home_about_link' ) ); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php
        // The cases at a glance: illustration and name of every committee; a click opens the Agenda.
        $yf_cases = yf_items( 'kyf_committee' );
        if ( $yf_cases ) :
			?>
        <div class="home-cases" aria-labelledby="home-cases-title">
          <h2 id="home-cases-title" class="home-cases__title"><?php echo esc_html( yf( 'home_cases_title' ) ); ?></h2>
          <ul class="home-cases__list">
            <?php
            foreach ( $yf_cases as $i => $c ) :
				$src  = $c['image'] ?: 'assets/agenda-' . sprintf( '%02d', $i + 1 ) . '.webp';
				$logo = yf_img( $src );
				?>
            <li><a class="home-case" href="#agenda"><span class="home-case__logo"><?php if ( $logo ) : ?><img src="<?php echo esc_url( yf_img_small( $src, $logo ) ); ?>" alt=""<?php echo yf_img_size_attrs( $logo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> loading="lazy" decoding="async"><?php endif; ?></span><span class="home-case__name"><?php echo esc_html( $c['title'] ); ?></span></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
        <?php if ( '' !== trim( yf( 'home_contact_title' ) ) ) : ?>
        <div class="home-contact" aria-labelledby="home-contact-title">
          <?php if ( '' !== trim( yf( 'home_contact_kicker' ) ) ) : ?><p class="home-contact__kicker"><?php echo esc_html( yf( 'home_contact_kicker' ) ); ?></p><?php endif; ?>
          <h2 id="home-contact-title" class="home-contact__title"><?php echo esc_html( yf( 'home_contact_title' ) ); ?></h2>
          <?php if ( '' !== trim( yf( 'home_contact_text' ) ) ) : ?><p class="home-contact__text"><?php echo esc_html( yf( 'home_contact_text' ) ); ?></p><?php endif; ?>
          <div class="home-contact__actions">
            <a class="hero-btn hero-btn-primary" href="#contact"><?php echo esc_html( yf( 'home_contact_button' ) ); ?> <span aria-hidden="true">→</span></a>
            <?php if ( is_email( yf( 'nav_email' ) ) ) : ?><a class="hero-btn" href="<?php echo esc_url( 'mailto:' . yf( 'nav_email' ) ); ?>"><?php echo esc_html( yf( 'nav_email' ) ); ?></a><?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
        <h2 id="leaders-title" class="leaders-kicker"><?php echo esc_html( yf( 'leaders_title' ) ); ?></h2>
        <?php
        foreach ( yf_items( 'kyf_leader' ) as $i => $leader ) :
			$photo = yf_img( $leader['image'] );
			?>
        <article class="leader<?php echo $i % 2 ? ' leader--flip' : ''; ?>">
          <figure class="leader__photo"><?php if ( $photo ) : ?><img src="<?php echo esc_url( $photo[0] ); ?>" alt="<?php echo esc_attr( $leader['title'] ); ?>"<?php echo yf_img_size_attrs( $photo, 720, 900 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> loading="eager" decoding="async"><?php endif; ?></figure>
          <div class="leader__text">
            <h3 class="leader__name"><span class="leader__name-in"><?php echo esc_html( $leader['title'] ); ?></span></h3>
            <span class="leader__rule" aria-hidden="true"></span>
            <p class="leader__role"><?php echo esc_html( $leader['role'] ); ?></p>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
    </section>
