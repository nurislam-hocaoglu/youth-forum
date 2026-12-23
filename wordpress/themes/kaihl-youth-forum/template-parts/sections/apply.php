<?php
/**
 * Applications page, opened by "Apply now". While applications are open (Forum Ayarları → Başvuru):
 * a short guide on the left and the delegate form on the right, sent to the plugin's /kyf/v1/apply.
 * While they are closed: the "Stay Tuned" announcement.
 */

defined( 'ABSPATH' ) || exit;

$yf_open = function_exists( 'kyf_apply_is_open' ) && kyf_apply_is_open();

if ( ! $yf_open ) :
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

	<?php
	return;
endif;

$yf_cases    = function_exists( 'kyf_command_cases' ) ? kyf_command_cases() : [];
$yf_deadline = function_exists( 'kyf_apply_deadline_text' ) ? kyf_apply_deadline_text() : '';
$yf_contact  = trim( (string) yf( 'apply_contact' ) );
$yf_points   = array_filter( array_map( 'trim', explode( "\n", (string) yf( 'apply_points' ) ) ) );
$yf_options  = '';
foreach ( $yf_cases as $yf_id => $yf_c ) {
	$yf_options .= '<option value="' . (int) $yf_id . '">' . esc_html( sprintf( 'Case %02d — %s', $yf_c[0], $yf_c[1] ) ) . '</option>';
}
?>

    <section class="apply-page" id="apply" aria-labelledby="apply-title">
      <div class="page-width apply-layout">
        <div class="apply-info">
          <p class="stay-kicker"><?php echo esc_html( yf( 'apply_kicker' ) ); ?></p>
          <h2 id="apply-title" class="apply-title"><?php echo esc_html( yf( 'apply_open_title' ) ); ?> <span><?php echo esc_html( yf( 'apply_open_accent' ) ); ?></span></h2>
          <p class="apply-lead"><?php echo esc_html( yf( 'apply_open_lead' ) ); ?></p>
          <dl class="apply-facts">
            <div><dt>Dates</dt><dd><?php echo yf_date_text( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in yf_date_text() ?></dd></div>
            <div><dt>Venue</dt><dd><?php echo esc_html( yf( 'location_name' ) ?: 'Kartal Anadolu İmam Hatip High School' ); ?></dd></div>
            <?php if ( $yf_deadline ) : ?><div><dt>Deadline</dt><dd><?php echo esc_html( $yf_deadline ); ?></dd></div><?php endif; ?>
          </dl>
          <?php if ( $yf_points ) : ?>
          <ul class="apply-points">
            <?php foreach ( $yf_points as $yf_point ) : ?><li><?php echo esc_html( $yf_point ); ?></li><?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php if ( is_email( $yf_contact ) ) : ?>
          <p class="apply-help">Questions? <a href="mailto:<?php echo esc_attr( $yf_contact ); ?>"><?php echo esc_html( $yf_contact ); ?></a></p>
          <?php endif; ?>
        </div>

        <div class="apply-card">
          <form class="apply-form" novalidate data-endpoint="<?php echo esc_url( rest_url( 'kyf/v1/apply' ) ); ?>" data-success="<?php echo esc_attr( yf( 'apply_success' ) ); ?>">
            <fieldset>
              <legend>About you</legend>
              <label class="apply-field apply-field--wide"><span>Full name</span><input name="name" type="text" autocomplete="name" required maxlength="80"></label>
              <label class="apply-field apply-field--wide"><span>School</span><input name="school" type="text" autocomplete="organization" required maxlength="120"></label>
              <label class="apply-field"><span>Grade</span><select name="grade" required><option value="">Choose</option><option value="Prep">Prep</option><option value="9">9</option><option value="10">10</option><option value="11">11</option><option value="12">12</option></select></label>
              <label class="apply-field"><span>Phone</span><input name="phone" type="tel" autocomplete="tel" required placeholder="05xx xxx xx xx"></label>
              <label class="apply-field apply-field--wide"><span>E-mail</span><input name="email" type="email" autocomplete="email" required></label>
            </fieldset>
            <fieldset>
              <legend>Case preferences</legend>
              <?php foreach ( [ 1 => '1st choice', 2 => '2nd choice', 3 => '3rd choice' ] as $yf_n => $yf_label ) : ?>
              <label class="apply-field apply-field--wide apply-pref"><span><?php echo esc_html( $yf_label ); ?></span><select name="pref<?php echo (int) $yf_n; ?>" required><option value="">Choose a case</option><?php echo $yf_options; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></select></label>
              <?php endforeach; ?>
            </fieldset>
            <label class="apply-trap" aria-hidden="true">Website<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
            <label class="apply-consent"><input name="consent" type="checkbox" required> <span>I confirm that the information above is correct and agree to be contacted about KAIHL Youth Forum by e-mail and phone.</span></label>
            <p class="apply-error" role="alert" hidden></p>
            <button class="hero-btn hero-btn-primary apply-submit" type="submit">Submit application</button>
          </form>
          <div class="apply-done" hidden tabindex="-1">
            <span class="apply-done__mark" aria-hidden="true"></span>
            <h3>Application received</h3>
            <p></p>
          </div>
        </div>
      </div>
    </section>
