<?php
$options    = isset( $data['options'] ) ? (array) $data['options'] : array();
$heading    = $options['heading'] ?? 'We will be back soon!';
$font_color = $options['font_color'] ?? '#fff';
$seo_title  = $options['seo_title'] ?? get_bloginfo('name');
$logo_type       = $options['logo_type'] ?? 'text';
$logo_text       = $options['logo_text'] ?? get_bloginfo('name');
$logo_url        = ! empty( $options['logo_id'] ) ? wp_get_attachment_url( $options['logo_id'] ) : '';
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $seo_title ); ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="<?php echo GLP_URL . 'assets/css/front.css'; ?>">
<style>
body { margin:0; background:#222; color:<?php echo esc_attr( $font_color ); ?>; }

/* IMPORTANT: do NOT set background-image here.
   Let the plugin set the background via inline styles (glp_print_front_inline_styles()). */
.glp-landing { background-size:cover; background-position:center; padding:120px 20px; }
</style>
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
    <h1 class="glp-heading" style="font-size:44px;"><?php echo wp_kses_post( $heading ); ?></h1>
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
  </div>
</div>
</body>
</html>
