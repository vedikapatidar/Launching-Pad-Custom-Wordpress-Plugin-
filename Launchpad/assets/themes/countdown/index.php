<?php
// Defensive: prepare background info via helper if available, else fallback
$bg = array(
    'body_attr' => '',
    'video_markup' => '',
    'bg_type' => '',
    'theme_default_bg' => '',
    'options' => isset( $data['options'] ) && is_array( $data['options'] ) ? (array) $data['options'] : array(),
);

if ( function_exists( 'glp_prepare_theme_background' ) ) {
    $bg = glp_prepare_theme_background( isset($data) ? $data : null );
} else {
    // fallback: reconstruct minimal values like original file expected
    $options = $bg['options'];
    $theme_default = isset( $data['theme_default_bg'] ) ? $data['theme_default_bg'] : '';
    $bg_url = ! empty( $options['background_id'] ) ? wp_get_attachment_url( intval( $options['background_id'] ) ) : '';
    if ( empty( $bg_url ) && ! empty( $theme_default ) ) {
        $bg_url = $theme_default;
    }
    if ( $bg_url ) {
        $bg['body_attr'] = 'style="background-image:url(\'' . esc_url( $bg_url ) . '\')"';
    }
    $bg['theme_default_bg'] = $theme_default;
    $bg['options'] = $options;
}

// Work with options from the resolved background data
$options = $bg['options'];

// Heading
$heading = $options['heading'] ?? 'Coming Soon';
$logo_type       = $options['logo_type'] ?? 'text';
$logo_text       = $options['logo_text'] ?? get_bloginfo('name');
$logo_url        = ! empty( $options['logo_id'] ) ? wp_get_attachment_url( $options['logo_id'] ) : '';
// Countdown toggle
$show_countdown = isset( $options['show_countdown'] ) ? $options['show_countdown'] : 'on';
$show_countdown_enabled = ( $show_countdown === 'on' || $show_countdown == 1 );

// Custom target (if admin set it)
$custom_target_js = '';
if ( ! empty( $options['countdown_target'] ) ) {
    // stored as "YYYY-MM-DD HH:MM:SS" — convert to "YYYY-MM-DDTHH:MM:SS"
    $custom_target_js = str_replace( ' ', 'T', $options['countdown_target'] );
}

// Default fallback target (3 days from now)
$default_ts = strtotime( '+3 days' );
$default_target_js = date( 'Y-m-d\TH:i:s', $default_ts );
?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?php echo esc_html( $options['seo_title'] ?? get_bloginfo( 'name' ) ); ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="stylesheet" href="<?php echo esc_url( GLP_URL . 'assets/css/front.css' ); ?>">
</head>
<body>
  <div class="glp-landing" <?php echo $bg['body_attr']; ?>>
    <?php echo $bg['video_markup']; ?>
    <div class="glp-inner">
      <?php if ( $logo_type === 'graphic' && $logo_url ) : ?>
          <img src="<?php echo esc_url( $logo_url ); ?>" alt="" style="max-width:240px; margin-bottom:20px;">
      <?php else: ?>
          <h2 style="font-size:20px; margin-bottom:10px;"><?php echo esc_html( $logo_text ); ?></h2>
      <?php endif; ?>
      <h1 class="glp-heading" style="font-size:36px;"><?php echo esc_html( $heading ); ?></h1>
      <p class="glp-sub"><?php echo wp_kses_post( $options['message'] ?? '' ); ?></p>
      <?php
      $show_notify = isset( $options['show_notify'] ) ? $options['show_notify'] : 'on';
      if ( $show_notify === 'on' || $show_notify === 1 ) :
      ?>
        <form class="glp-notify-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:20px;">
          <input type="hidden" name="action" value="glp_capture_lead">
          <input type="email" name="glp_email" placeholder="Enter your email" required style="padding:8px; max-width:260px; width:100%; margin-right:8px;">
          <button type="submit" style="padding:8px 16px; cursor:pointer;">Notify me</button>
        </form>
        <?php if ( isset( $_GET['glp_notified'] ) && $_GET['glp_notified'] === '1' ) : ?>
          <p class="glp-notify-success" style="margin-top:10px;">
              Thank you! We will notify you soon when the website is live.
          </p>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ( $show_countdown_enabled ) : ?>

        <?php if ( ! empty( $custom_target_js ) ) : ?>
          <div style="margin-top:20px;">
            <div style="margin-bottom:10px;"><strong>Primary (Custom) countdown</strong></div>
            <div id="glp-timer-custom" style="font-size:22px;"></div>
          </div>
          <div style="margin-top:20px;">
            <div style="margin-bottom:10px;"><strong>Secondary (Default 3-day fallback)</strong></div>
            <div id="glp-timer-default" style="font-size:18px; opacity:.9;"></div>
          </div>
        <?php else: // only default ?>
          <div style="margin-top:20px;">
            <div id="glp-timer-default-only" style="font-size:22px;"></div>
          </div>
        <?php endif; ?>

      <?php endif; ?>

    </div>
  </div>

<?php if ( $show_countdown_enabled ) : ?>
<script>
(function(){
  // parse ISO target(s):
  var customIso = '<?php echo esc_js( $custom_target_js ); ?>';
  var defaultIso = '<?php echo esc_js( $default_target_js ); ?>';

  function makeUpdater(targetDate, elId, doneText) {
    var tgt = new Date(targetDate);
    return function(){
      var now = new Date();
      var diff = tgt - now;
      var el = document.getElementById(elId);
      if (!el) return;
      if (diff <= 0) { el.innerText = doneText || 'Now live!'; return; }
      var d = Math.floor(diff/86400000);
      var h = Math.floor((diff%86400000)/3600000);
      var m = Math.floor((diff%3600000)/60000);
      var s = Math.floor((diff%60000)/1000);
      el.innerText = d+'d '+h+'h '+m+'m '+s+'s';
    };
  }

  if ( customIso ) {
    var updateCustom = makeUpdater(customIso, 'glp-timer-custom', 'Now live!');
    var updateDefault = makeUpdater(defaultIso, 'glp-timer-default', 'Now live!');
    updateCustom(); updateDefault();
    setInterval(updateCustom, 1000);
    setInterval(updateDefault, 1000);
  } else {
    var updateSingle = makeUpdater(defaultIso, 'glp-timer-default-only', 'Now live!');
    updateSingle();
    setInterval(updateSingle, 1000);
  }
})();
</script>
<?php endif; ?>
</body>
</html>
