<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Global lead capture handler for "Notify me" forms
add_action( 'admin_post_nopriv_glp_capture_lead', 'glp_capture_lead' );
add_action( 'admin_post_glp_capture_lead', 'glp_capture_lead' );

function glp_capture_lead() {
    if ( isset( $_POST['glp_email'] ) ) {
        $em = sanitize_email( wp_unslash( $_POST['glp_email'] ) );

        if ( $em ) {
            $o = get_option( 'glp_options', array() );

            if ( ! isset( $o['leads'] ) || ! is_array( $o['leads'] ) ) {
                $o['leads'] = array();
            }

            // Check if email already exists (case-insensitive)
            $exists = false;
            foreach ( $o['leads'] as $lead ) {
                if ( isset( $lead['email'] ) && strtolower( trim( $lead['email'] ) ) === strtolower( trim( $em ) ) ) {
                    $exists = true;
                    break;
                }
            }

            // Add only if not already in list
            if ( ! $exists ) {
                $o['leads'][] = array(
                    'email' => $em,
                    'time'  => current_time( 'mysql' ),
                );
                update_option( 'glp_options', $o );
            }
        }
    }

    // Redirect back (you can keep your glp_notified logic here too if you already added it)
    $ref = wp_get_referer() ? wp_get_referer() : home_url( '/' );
    wp_redirect( $ref );
    exit;
}

/**
 * Front-end handling: decide whether to show CMP page.
 * VERY defensive: never run or emit output for admin/ajax/upload/rest/cron requests.
 */
add_action( 'template_redirect', 'glp_maybe_show_launchpad' );
function glp_maybe_show_launchpad() {

    error_log( 'GLP_DEBUG: entering glp_maybe_show_launchpad for REQUEST_URI=' . ( isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '' ) );

    // ---------- 0) Ultra-early guards (no output at all) ----------
    // If headers already sent (do not output anything)
    if ( headers_sent() ) {
        return;
    }

    // CLI / Unit tests
    if ( defined( 'WP_CLI' ) && WP_CLI ) return;
    if ( php_sapi_name() === 'cli' ) return;

    // ---------- 1) Programmatic requests we must NEVER block ----------
    // AJAX / Cron / REST / Admin endpoints / WP-JSON / XML-RPC / Async upload
    if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) return;
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
    if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) return;
    if ( defined( 'DOING_CRON' ) && DOING_CRON ) return;
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;

    $req = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( $_SERVER['REQUEST_URI'] ) : '';
    $script = isset( $_SERVER['SCRIPT_NAME'] ) ? strtolower( $_SERVER['SCRIPT_NAME'] ) : '';
    $php_self = isset( $_SERVER['PHP_SELF'] ) ? strtolower( $_SERVER['PHP_SELF'] ) : '';
    $all = $req . ' ' . $script . ' ' . $php_self;

    // If the request looks like any admin endpoint or wp-json or xmlrpc, bail
    if ( strpos( $all, '/wp-admin/' ) !== false ) return;
    if ( strpos( $all, 'async-upload.php' ) !== false ) return;
    if ( strpos( $all, 'admin-ajax.php' ) !== false ) return;
    if ( strpos( $all, '/wp-json/' ) !== false ) return;
    if ( strpos( $all, 'xmlrpc.php' ) !== false ) return;
    if ( strpos( $all, 'wp-login.php' ) !== false ) return;
    if ( strpos( $all, 'wp-cron.php' ) !== false ) return;

    // Also respect is_admin() as a last safety net
    if ( function_exists( 'is_admin' ) && is_admin() ) return;

    // ---------- 2) Load options and preview handling ----------
    $o = get_option( 'glp_options', array() );

    // Admin preview: allow preview only when explicitly requested by an admin.
    if ( isset( $_GET['glp_preview'] ) && current_user_can( 'manage_options' ) ) {
        // explicitly cast to array to avoid notices
        $o = (array) $o;
        glp_render_front( $o, true );
        exit;
    }

    // If CMP disabled or no options — do nothing for normal public requests
    if ( empty( $o ) || ! isset( $o['enabled'] ) || $o['enabled'] !== 'on' ) {
        return;
    }

    // If CMP is NOT meant to apply to logged-in users, let them bypass CMP
    if ( is_user_logged_in() && empty( $o['apply_to_logged_in'] ) ) {
        return;
    }

    // ---------- 3) Extra programmatic guards (double-check) ----------
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
    if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || strpos( $req, 'xmlrpc.php' ) !== false ) return;

    // ---------- 4) Scope & exclusions ----------
    $current_uri = $req;
    if ( false !== $q = strpos( $current_uri, '?' ) ) {
        $current_uri = substr( $current_uri, 0, $q );
    }
    if ( $current_uri !== '' && $current_uri[0] !== '/' ) $current_uri = '/' . ltrim( $current_uri, '/' );

    $apply = false;
    $scope = isset( $o['scope'] ) ? $o['scope'] : 'whole';

    if ( $scope === 'whole' ) {
        $apply = true;
    } elseif ( $scope === 'homepage' ) {
        if ( is_front_page() || is_home() ) $apply = true;
    } elseif ( $scope === 'whitelist' ) {
        $patterns = isset( $o['exclusions'] ) ? explode( "\n", $o['exclusions'] ) : array();
        foreach ( $patterns as $p ) {
            $p = trim( $p );
            if ( empty( $p ) ) continue;
            if ( glp_match_pattern( $p, $current_uri ) ) {
                $apply = true;
                break;
            }
        }
    }

    if ( ! $apply ) return;

    $exclude_patterns = array();
    if ( ! empty( $o['exclusions_exclude'] ) ) {
        $exclude_patterns = explode( "\n", $o['exclusions_exclude'] );
    } elseif ( ! empty( $o['exclusions'] ) ) {
        if ( $scope !== 'whitelist' ) {
            $exclude_patterns = explode( "\n", $o['exclusions'] );
        }
    }

    foreach ( $exclude_patterns as $p ) {
        $p = trim( $p );
        if ( empty( $p ) ) continue;
        if ( glp_match_pattern( $p, $current_uri ) ) {
            return;
        }
    }

    // ---------- 5) Modes: render or redirect ----------
    if ( isset( $o['mode'] ) && $o['mode'] === 'maintenance' ) {
        status_header( 503 );
        header( 'Retry-After: 3600' );
        header( 'X-Robots-Tag: noindex, nofollow', true );
        glp_render_front( $o );
        exit;
    } elseif ( isset( $o['mode'] ) && $o['mode'] === 'redirect' ) {
        $to = isset( $o['redirect_url'] ) ? esc_url_raw( $o['redirect_url'] ) : '';
        if ( ! empty( $to ) ) {
            wp_redirect( $to );
            exit;
        } else {
            glp_render_front( $o );
            exit;
        }
    } else {
        header( 'X-Robots-Tag: noindex, nofollow', true );
        glp_render_front( $o );
        exit;
    }
}

/**
 * ---------------------------------------------------------
 * UPDATED: Robust pattern matcher (fixes whitelist/exclusion)
 * ---------------------------------------------------------
 */
function glp_match_pattern( $pattern, $uri ) {

    if ( empty( $pattern ) ) return false;

    // Normalize URI: remove ?query
    if ( strpos( $uri, '?' ) !== false ) {
        $uri = strstr( $uri, '?', true );
    }

    // Ensure leading slash
    if ( $uri !== '' && $uri[0] !== '/' ) $uri = '/' . $uri;

    $pattern = trim( $pattern );

    // If full URL → extract path
    if ( preg_match( '#^https?://#i', $pattern ) ) {
        $parts = parse_url( $pattern );
        $pattern = isset( $parts['path'] ) ? $parts['path'] : '/';
    }

    if ( $pattern !== '' && $pattern[0] !== '/' && strpos( $pattern, '*' ) === false ) {
        $pattern = '/' . $pattern;
    }

    // Wildcard patterns
    if ( strpos( $pattern, '*' ) !== false ) {
        $regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#i';
        return preg_match( $regex, $uri ) === 1;
    }

    // No wildcard → substring check
    return ( stripos( $uri, $pattern ) !== false );
}



/**
 * ---------------------------------------------------------
 * GOOGLE FONT LOADER
 * ---------------------------------------------------------
 */
function glp_get_google_fonts_link( $fonts = array() ) {

    if ( empty( $fonts ) ) return '';

    $map = array(
        'Playfair Display' => 'Playfair+Display:wght@400;700',
        'Montserrat'       => 'Montserrat:wght@300;400;600;700',
        'Roboto'           => 'Roboto:wght@300;400;500;700',
        'Lora'             => 'Lora:wght@400;700',
    );

    $use = array();

    foreach ( $fonts as $f ) {
        if ( isset( $map[$f] ) ) {
            $use[] = $map[$f];
        } else {
            $use[] = str_replace( ' ', '+', rawurlencode( $f ) );
        }
    }

    $use = array_unique( $use );
    if ( empty( $use ) ) return '';

    return 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', $use ) . '&display=swap';
}



/**
 * ---------------------------------------------------------
 * INLINE FONT, COLOR & BACKGROUND STYLES
 * ---------------------------------------------------------
 */
function glp_print_front_inline_styles( $options = array(), $theme_default_bg = '' ) {

    // --- SAFETY GUARD: do NOT print inline styles during admin/ajax/upload/REST/cron ---
    // These requests must return pure JSON / non-HTML — printing CSS here breaks them.
    if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
        || ( defined( 'DOING_AJAX' ) && DOING_AJAX )
        || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
        || ( defined( 'DOING_CRON' ) && DOING_CRON )
        || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
    ) {
        // Optional debug log (remove after testing)
        error_log( 'GLP_DEBUG: glp_print_front_inline_styles blocked for REQUEST_URI=' . ( isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '' ) );
        return; // don't output CSS in programmatic requests
    }

    // Also block common admin upload endpoints just in case they slip through
    $req = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( $_SERVER['REQUEST_URI'] ) : '';
    $script = isset( $_SERVER['SCRIPT_NAME'] ) ? strtolower( $_SERVER['SCRIPT_NAME'] ) : '';
    $php_self = isset( $_SERVER['PHP_SELF'] ) ? strtolower( $_SERVER['PHP_SELF'] ) : '';
    $combined = $req . ' ' . $script . ' ' . $php_self;

    if ( strpos( $combined, 'async-upload.php' ) !== false
        || strpos( $combined, 'admin-ajax.php' ) !== false
        || strpos( $combined, 'wp-cron.php' ) !== false
        || strpos( $combined, '/wp-json/' ) !== false
    ) {
        error_log( 'GLP_DEBUG: glp_print_front_inline_styles explicitly blocked by URI for ' . $combined );
        return;
    }

    // -------- original code starts here (fonts, colors, background logic) --------
    $font_color    = isset( $options['font_color'] ) ? $options['font_color'] : '#ffffff';
    $heading_font  = isset( $options['heading_font'] ) ? $options['heading_font'] : '';
    $content_font  = isset( $options['content_font'] ) ? $options['content_font'] : '';
    $heading_size  = isset( $options['heading_size'] ) ? intval( $options['heading_size'] ) : 40;
    $content_size  = isset( $options['content_size'] ) ? intval( $options['content_size'] ) : 17;

    $heading_family = $heading_font ? "'" . esc_attr( $heading_font ) . "', serif" : 'inherit';
    $content_family = $content_font ? "'" . esc_attr( $content_font ) . "', sans-serif" : 'inherit';

    // determine background choice
    $bg_type  = isset( $options['background_type'] ) ? $options['background_type'] : '';
    $bg_id    = ! empty( $options['background_id'] ) ? intval( $options['background_id'] ) : 0;
    $bg_color = isset( $options['background_color'] ) ? $options['background_color'] : '';
    $bg_grad  = isset( $options['background_gradient'] ) ? $options['background_gradient'] : '';
    $bg_video = isset( $options['background_video_url'] ) ? $options['background_video_url'] : '';

    // infer when not explicitly set
    if ( empty( $bg_type ) ) {
        if ( $bg_id ) $bg_type = 'image';
        elseif ( $bg_color ) $bg_type = 'color';
        elseif ( $bg_grad ) $bg_type = 'gradient';
        elseif ( $bg_video ) $bg_type = 'video';
        else $bg_type = 'theme';
    }

    $bg_css = '';

    if ( $bg_type === 'image' ) {
        $url = '';
        if ( $bg_id ) {
            $att = wp_get_attachment_url( $bg_id );
            if ( $att ) $url = $att;
        }
        if ( empty( $url ) && ! empty( $theme_default_bg ) ) {
            $url = $theme_default_bg;
        }
        if ( $url ) {
            $bg_css = "background-image: url('" . esc_url( $url ) . "');";
        }
    } elseif ( $bg_type === 'color' ) {
        if ( $bg_color ) {
            $bg_css = "background-color: " . esc_attr( $bg_color ) . ";";
        }
    } elseif ( $bg_type === 'gradient' ) {
        if ( $bg_grad ) {
            $bg_css = "background-image: " . esc_attr( $bg_grad ) . ";";
        }
    } elseif ( $bg_type === 'video' ) {
        if ( ! empty( $theme_default_bg ) ) {
            $bg_css = "background-image: url('" . esc_url( $theme_default_bg ) . "');";
        }
    } else { // theme
        if ( ! empty( $theme_default_bg ) ) {
            $bg_css = "background-image: url('" . esc_url( $theme_default_bg ) . "');";
        }
    }

    $bg_css .= ' background-size: cover !important; background-position: center center !important; background-repeat: no-repeat !important;';

    echo "<style id='glp-inline-styles'>
        /* Typography */
        .glp-landing, .glp-landing * { color: " . esc_attr( $font_color ) . " !important; }
        .glp-landing .glp-heading { font-family: {$heading_family} !important; font-size: {$heading_size}px !important; }
        .glp-landing .glp-sub { font-family: {$content_family} !important; font-size: {$content_size}px !important; }

        /* Background */
        body, html, .glp-landing {
            height: 100vh !important;
            width: 100vw !important;
            margin: 0 !important;
            padding: 0 !important;
            {$bg_css}
        }

        /* Video wrapper helpers (if used by theme) */
        .glp-bg-video-wrap { position: absolute; inset: 0; width: 100%; height: 100%; overflow: hidden; z-index: 0; pointer-events: none; }
        .glp-bg-video { min-width: 100%; min-height: 100%; width: auto; height: auto; object-fit: cover; z-index: 0; }
        .glp-landing > .glp-content, .glp-landing .glp-inner { position: relative; z-index: 2; }
    </style>";
}


/**
 * ---------------------------------------------------------
 * FINAL UPDATED RENDER FUNCTION
 * ---------------------------------------------------------
 */
function glp_render_front( $options = array(), $is_preview = false ) {

    $theme = isset( $options['theme'] ) ? $options['theme'] : 'hardwork';
    $theme_file = GLP_DIR . 'assets/themes/' . $theme . '/index.php';

    if ( ! file_exists( $theme_file ) ) {
        echo '<h1>GhrixLaunchPad</h1><p>No theme found.</p>';
        return;
    }

    // Load fonts
    $fonts_to_load = array();
    if ( ! empty( $options['heading_font'] ) )  $fonts_to_load[] = $options['heading_font'];
    if ( ! empty( $options['content_font'] ) ) $fonts_to_load[] = $options['content_font'];

    $fonts_link = glp_get_google_fonts_link( $fonts_to_load );

    if ( ! empty( $fonts_link ) ) {
        echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
        echo '<link href="' . esc_url( $fonts_link ) . '" rel="stylesheet">';
    }

    // Determine theme default background (if available)
    $theme_default_bg = '';
    if ( function_exists( 'glp_get_available_themes' ) ) {
        $available = glp_get_available_themes();
        if ( isset( $available[ $theme ] ) ) {
            $theme_default_bg = isset( $available[ $theme ]['default_bg'] ) && $available[ $theme ]['default_bg']
                ? $available[ $theme ]['default_bg']
                : ( isset( $available[ $theme ]['screenshot'] ) ? $available[ $theme ]['screenshot'] : '' );
        }
    }

    // Inline font/color/background styles (pass theme default for fallbacks)
    glp_print_front_inline_styles( $options, $theme_default_bg );

    // Provide data to themes
    $data = array(
        'options' => $options,
        'is_preview' => $is_preview,
        'plugin_url' => GLP_URL,
        'theme_default_bg' => $theme_default_bg,
    );

    include $theme_file;
}
