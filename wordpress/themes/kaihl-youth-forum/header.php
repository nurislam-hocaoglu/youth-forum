<?php
/**
 * Document head, fixed header with the main menu, and the phone dial menu.
 */

defined( 'ABSPATH' ) || exit;

$yf_emblem  = yf_img( yf( 'emblem' ) );
$yf_primary = yf_menu( 'primary' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#191329">
  <meta name="description" content="<?php echo esc_attr( yf( 'meta_description' ) ); ?>">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
  <?php wp_body_open(); ?>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header" id="top">
    <div class="header-inner">
      <a class="brand" href="#top" aria-label="KAIHL Youth Forum home">
        <?php if ( $yf_emblem ) : ?><img class="brand-emblem" src="<?php echo esc_url( $yf_emblem[0] ); ?>" alt=""<?php echo yf_img_size_attrs( $yf_emblem, 240, 163 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> decoding="async"><?php endif; ?>
        <span class="brand-wordmark"><strong><?php echo esc_html( yf( 'wordmark_strong' ) ); ?></strong><span><?php echo esc_html( yf( 'wordmark_rest' ) ); ?></span></span>
      </a>

      <a class="header-logo" href="#top" aria-label="KAIHL Youth Forum: home page">
        <?php if ( $yf_emblem ) : ?><img src="<?php echo esc_url( $yf_emblem[0] ); ?>" alt=""<?php echo yf_img_size_attrs( $yf_emblem, 240, 163 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> decoding="async"><?php endif; ?>
      </a>

      <button class="theme-toggle" type="button" aria-label="Switch to light mode">
        <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M5.3 18.7 7 17M17 7l1.7-1.7"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.6A8.2 8.2 0 0 1 9.4 4a8.2 8.2 0 1 0 10.6 10.6Z"/></svg>
      </button>

      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open menu">
        <span></span><span></span>
      </button>

      <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
        <span class="nav-heading"><span><?php echo esc_html( yf( 'nav_heading' ) ); ?></span></span>
        <div class="route-switcher" role="group" aria-label="Choose a page">
          <?php foreach ( $yf_primary as $i => $item ) : ?>
          <a href="<?php echo esc_url( $item[1] ); ?>" style="--i:<?php echo (int) $i; ?>"><span class="nav-no"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><span class="nav-label"><?php echo esc_html( $item[0] ); ?></span><span class="nav-meta"><?php echo esc_html( $item[2] ); ?></span></a>
          <?php endforeach; ?>
        </div>
        <div class="nav-foot"><span><b data-nav-days>—</b> <?php echo esc_html( yf( 'nav_days_suffix' ) ); ?></span><span><?php echo esc_html( yf( 'nav_email' ) ); ?></span></div>
      </nav>
    </div>
  </header>

  <nav class="side-rail dial-nav" aria-label="Pages">
    <div class="dial-items" id="dial-items">
      <?php foreach ( $yf_primary as $i => $item ) : ?>
      <a href="<?php echo esc_url( $item[1] ); ?>" style="--i:<?php echo (int) $i; ?>"><span class="dial-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?php echo yf_dial_icon( $item[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></svg></span><span class="dial-label"><?php echo esc_html( $item[0] ); ?></span></a>
      <?php endforeach; ?>
    </div>
    <button class="dial-toggle" type="button" aria-expanded="false" aria-controls="dial-items" aria-label="Open pages menu">
      <span class="dial-current" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10"/></svg></span>
      <svg class="dial-close" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
  </nav>

  <main id="main">
