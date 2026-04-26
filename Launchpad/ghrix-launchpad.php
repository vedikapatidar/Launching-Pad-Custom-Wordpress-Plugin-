<?php
/**
 * Plugin Name: GhrixLaunchPad : Coming Soon & Landing pages
 * Description: Simple Coming Soon / Maintenance / Landing mode with theme selection, exclusions, logo/background, SEO, preview.
 * Version: 1.0
 * Author: Ghrix
 * Text Domain: ghrix-launchpad
 */

// === GLP: temporary debug wrapper to capture unexpected output during admin upload ===
// Add only while debugging — remove after we find the offender.
if ( ! function_exists( 'glp_debug_capture_output' ) ) {
    function glp_debug_capture_output() {
        // Run only for admin upload points we care about (async-upload/admin-ajax),
        // so we don't log every single request.
        $req = isset($_SERVER['REQUEST_URI']) ? strtolower($_SERVER['REQUEST_URI']) : '';
        $script = isset($_SERVER['SCRIPT_NAME']) ? strtolower($_SERVER['SCRIPT_NAME']) : '';
        $phpself = isset($_SERVER['PHP_SELF']) ? strtolower($_SERVER['PHP_SELF']) : '';

        if ( strpos($req, 'async-upload.php') === false && strpos($script, 'async-upload.php') === false && strpos($phpself, 'async-upload.php') === false
            && strpos($req, 'admin-ajax.php') === false && strpos($script, 'admin-ajax.php') === false && strpos($phpself, 'admin-ajax.php') === false ) {
            return; // not an upload/ajax request — skip heavy logging
        }

        // start buffering
        @ob_start();
        // register shutdown to capture any output
        register_shutdown_function( function() {
            $out = @ob_get_clean();
            if ( empty($out) ) return;
            // if the output contains HTML style or starts with non-JSON, log it (limit length)
            $snippet = trim( preg_replace("/\s+/", " ", substr($out,0,1000)) );
            if ( stripos($snippet, '<style') !== false || substr($snippet,0,1) !== '{' ) {
                // backtrace for where plugin files were included from
                $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 20);
                // sanitize backtrace to file/line pairs (avoid dumping huge data)
                $bt_slim = array();
                foreach ($bt as $b) {
                    $bt_slim[] = (isset($b['file']) ? basename($b['file']) : '') . ':' . (isset($b['line']) ? $b['line'] : '');
                }
                error_log( 'GLP_EXTRA_OUTPUT: request=' . (isset($_SERVER['REQUEST_URI'])? $_SERVER['REQUEST_URI'] : '') . ' snippet=' . $snippet );
                error_log( 'GLP_EXTRA_OUTPUT_BT: ' . implode(' <- ', $bt_slim) );
            }
        } );
    }
    // call immediately
    glp_debug_capture_output();
}

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* define constants only if not defined */
if ( ! defined( 'GLP_DIR' ) ) define( 'GLP_DIR', plugin_dir_path( __FILE__ ) );
if ( ! defined( 'GLP_URL' ) ) define( 'GLP_URL', plugin_dir_url( __FILE__ ) );
if ( ! defined( 'GLP_VERSION' ) ) define( 'GLP_VERSION', '1.0' );

/**
 * Configure SMTP for wp_mail() based on plugin settings.
 * This is optional: if smtp_mode != 'custom', we don't change WordPress mail.
 */
add_action( 'phpmailer_init', 'glp_maybe_configure_smtp' );

function glp_maybe_configure_smtp( $phpmailer ) {
    // Get plugin options
    $o = get_option( 'glp_options', array() );
    $mode = isset( $o['smtp_mode'] ) ? $o['smtp_mode'] : 'default';

    // If not using custom SMTP, do nothing – use WordPress / host defaults
    if ( $mode !== 'custom' ) {
        return;
    }

    // If host or user is missing, don't break mail
    if ( empty( $o['smtp_host'] ) || empty( $o['smtp_user'] ) ) {
        return;
    }

    // Optional: don't override if some other plugin already set a custom host
    if ( ! empty( $phpmailer->Host ) && $phpmailer->Host !== 'localhost' && $phpmailer->Host !== '127.0.0.1' ) {
        return;
    }

    // --- BASIC SMTP CONFIG ---
    $phpmailer->isSMTP();
    $phpmailer->Host       = $o['smtp_host'];
    $phpmailer->Port       = ! empty( $o['smtp_port'] ) ? (int) $o['smtp_port'] : 587;
    $phpmailer->SMTPAuth   = ! empty( $o['smtp_auth'] );
    $phpmailer->Username   = $o['smtp_user'];
    $phpmailer->Password   = isset( $o['smtp_pass'] ) ? $o['smtp_pass'] : '';

    $secure = isset( $o['smtp_secure'] ) ? $o['smtp_secure'] : 'tls';
    if ( $secure === 'ssl' || $secure === 'tls' ) {
        $phpmailer->SMTPSecure = $secure;
    } else {
        $phpmailer->SMTPSecure = '';
    }

    // --- FROM ADDRESS / NAME ---
    $from_email = ! empty( $o['smtp_from'] ) ? $o['smtp_from'] : get_option( 'admin_email' );
    $from_name  = ! empty( $o['smtp_from_name'] ) ? $o['smtp_from_name'] : get_bloginfo( 'name' );

    $phpmailer->setFrom( $from_email, $from_name, false );
    $phpmailer->Sender   = $from_email;

    // Optional debug (0 = off)
    $phpmailer->SMTPDebug  = 0;
    $phpmailer->Debugoutput = function( $str, $level ) {
        error_log( 'GLP SMTP DEBUG: ' . $str );
    };
}

/* require includes (use require_once for safety) */
require_once GLP_DIR . 'includes/themes.php';
require_once GLP_DIR . 'includes/controller.php';
require_once GLP_DIR . 'includes/admin.php';

// Ensure old installs get the new default for apply_to_logged_in
add_action( 'admin_init', 'glp_ensure_apply_to_logged_in_default' );
function glp_ensure_apply_to_logged_in_default() {
    $o = get_option( 'glp_options', false );
    if ( $o === false ) return; // nothing stored
    // If key not present, set to 1 and update option
    if ( ! isset( $o['apply_to_logged_in'] ) ) {
        $o['apply_to_logged_in'] = 1;
        update_option( 'glp_options', $o );
    }
}

// Handle reset action (admin side)
add_action( 'admin_post_glp_reset_options', 'glp_handle_reset_options' );
function glp_handle_reset_options() {
    // Capability and nonce check
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'Permission denied', 'ghrix-launchpad' ) );
    }
    check_admin_referer( 'glp_reset_options' );

    // Optional explicit confirmation field (redundant because of nonce + JS)
    if ( empty( $_POST['glp_reset_confirm'] ) ) {
        wp_die( __( 'Reset not confirmed', 'ghrix-launchpad' ) );
    }

    // Get defaults and write them to option
    $defaults = glp_get_default_options();
    update_option( 'glp_options', $defaults );

    // Clear object cache if present (helps remove cached rendered CMP)
    if ( function_exists( 'wp_cache_flush' ) ) {
        wp_cache_flush();
    }

    // If you use transients you might want to delete them here, e.g.:
    // delete_transient('glp_some_transient');

    // Add an admin notice via redirect param
    $redirect = add_query_arg( 'glp_reset', '1', admin_url( 'admin.php?page=glp-launchpad' ) );
    wp_safe_redirect( $redirect );
    exit;
}

/**
 * Return canonical default options for GhrixLaunchPad.
 * Keep this single source of truth and use it in activation, admin UI defaults, migrations and reset.
 */
function glp_get_default_options() {
    return array(
        'enabled' => 'off',
        'mode' => 'coming',
        'scope' => 'whole',
        'theme' => 'hardwork',
        'redirect_url' => '',
        'exclusions' => '',
        'logo_type' => 'text',
        'logo_text' => get_bloginfo( 'name' ),
        'logo_id' => 0,
        'heading' => 'Coming Soon',
        'message' => 'Something is Happening....',
        'background_id' => 0,
        'background_type' => 'theme',        // explicit keys included for clarity
        'background_color' => '',
        'background_gradient' => '',
        'background_video_url' => '',
        'font_color' => '#000000',
        'heading_font' => 'Playfair Display',
        'heading_size' => 60,
        'content_font' => 'Montserrat',
        'content_size' => 30,
        'seo_title' => get_bloginfo( 'name' ),
        'seo_description' => '',
        'favicon_id' => 0,
        'leads' => array(),
        'discourage' => 0,
        'apply_to_logged_in' => 1, // your requested default
        'countdown_target' => '',
        'show_countdown'     => 'on',
        'show_notify'        => 'on',
    );
}

/* Activation routine - guard so it won't be redeclared */
if ( ! function_exists( 'glp_activate' ) ) {
    function glp_activate() {
        $defaults = array(
            'enabled' => 'off',
            'mode' => 'coming',
            'scope' => 'whole',
            'theme' => 'hardwork',
            'redirect_url' => '',
            'exclusions' => '',
            'logo_type' => 'text',
            'logo_text' => get_bloginfo( 'name' ),
            'logo_id' => 0,
            'heading' => 'Coming Soon',
            'message' => 'Something is happening....',
            'background_id' => 0,
            'background_type' => 'theme',
            'font_color' => '#000000',
            'heading_font' => 'Playfair Display',
            'heading_size' => 60,
            'content_font' => 'Montserrat',
            'content_size' => 30,
            'seo_title' => get_bloginfo( 'name' ),
            'seo_description' => '',
            'favicon_id' => 0,
            'leads' => array(),
            'discourage' => 0,
            'apply_to_logged_in' => 1,
            'show_countdown'     => 'on',
            'show_notify'        => 'on',
        );

        $existing = get_option( 'glp_options' );
        if ( $existing === false ) {
            add_option( 'glp_options', $defaults );
        } else {
            $merged = wp_parse_args( $existing, $defaults );
            update_option( 'glp_options', $merged );
        }
    }
}

/* Register activation hook if not already registered */
if ( ! did_action( 'glp_activation_registered' ) ) {
    register_activation_hook( __FILE__, 'glp_activate' );
    do_action( 'glp_activation_registered' );
}