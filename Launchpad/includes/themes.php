<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Safely prepare theme background data for use inside theme templates.
 *
 * This function DOES NOT echo/print anything. It returns an array with:
 *  - body_attr: string (to be placed as attributes on wrapper, e.g. style="...")
 *  - video_markup: string (markup for background <video> if applicable; empty otherwise)
 *  - bg_type: effective background type ('image','color','gradient','video','theme')
 *  - theme_default_bg: resolved theme default background URL (if available)
 *
 * Usage inside a theme index.php:
 *   $bg = glp_prepare_theme_background( $data ); // $data comes from plugin
 *   echo '<div class="glp-landing" ' . $bg['body_attr'] . '>';
 *   echo $bg['video_markup']; // if any
 *
 * Keep this function free of echoes so including this file never emits output.
 */
function glp_prepare_theme_background( $data = null ) {
    $options = array();
    $theme_default_bg = '';

    if ( isset( $data ) && is_array( $data ) ) {
        $options = isset( $data['options'] ) ? (array) $data['options'] : array();
        $theme_default_bg = isset( $data['theme_default_bg'] ) ? $data['theme_default_bg'] : '';
    } else {
        // Fallback: try to read from stored options and compute theme default if possible
        $options = get_option( 'glp_options', array() );
        if ( function_exists( 'glp_get_available_themes' ) ) {
            $themes = glp_get_available_themes();
            $theme_slug = isset( $options['theme'] ) ? $options['theme'] : '';
            if ( ! empty( $theme_slug ) && isset( $themes[ $theme_slug ] ) ) {
                $theme_default_bg = isset( $themes[ $theme_slug ]['default_bg'] )
                    ? $themes[ $theme_slug ]['default_bg']
                    : ( isset( $themes[ $theme_slug ]['screenshot'] ) ? $themes[ $theme_slug ]['screenshot'] : '' );
            }
        }
    }

    // normalize options keys
    $bg_type    = isset( $options['background_type'] ) ? $options['background_type'] : '';
    $bg_id      = ! empty( $options['background_id'] ) ? intval( $options['background_id'] ) : 0;
    $bg_color   = isset( $options['background_color'] ) ? $options['background_color'] : '';
    $bg_grad    = isset( $options['background_gradient'] ) ? $options['background_gradient'] : '';
    $bg_video   = isset( $options['background_video_url'] ) ? $options['background_video_url'] : '';

    // Decide effective background type when not explicitly set
    if ( empty( $bg_type ) ) {
        if ( $bg_id ) $bg_type = 'image';
        elseif ( $bg_color ) $bg_type = 'color';
        elseif ( $bg_grad ) $bg_type = 'gradient';
        elseif ( $bg_video ) $bg_type = 'video';
        else $bg_type = 'theme';
    }

    $bg_style = '';
    $video_markup = '';

    // IMAGE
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
            $bg_style = "style=\"background-image:url('" . esc_url( $url ) . "');\"";
        }

    // COLOR
    } elseif ( $bg_type === 'color' ) {
        if ( $bg_color ) {
            $bg_style = "style=\"background-color:" . esc_attr( $bg_color ) . ";\"";
        }

    // GRADIENT
    } elseif ( $bg_type === 'gradient' ) {
        if ( $bg_grad ) {
            $bg_style = "style=\"background-image: " . esc_attr( $bg_grad ) . ";\"";
        }

    // VIDEO
    } elseif ( $bg_type === 'video' ) {
        if ( $bg_video ) {
            $mp4 = esc_url( $bg_video );
            $video_markup = '<div class="glp-bg-video-wrap" aria-hidden="true"><video autoplay muted loop playsinline class="glp-bg-video"><source src="' . $mp4 . '" type="video/mp4">Your browser does not support the background video.</video></div>';
            if ( ! empty( $theme_default_bg ) ) {
                $bg_style = "style=\"background-image:url('" . esc_url( $theme_default_bg ) . "');\"";
            }
        } else {
            if ( ! empty( $theme_default_bg ) ) {
                $bg_style = "style=\"background-image:url('" . esc_url( $theme_default_bg ) . "');\"";
            }
        }

    // THEME FALLBACK
    } else {
        if ( ! empty( $theme_default_bg ) ) {
            $bg_style = "style=\"background-image:url('" . esc_url( $theme_default_bg ) . "');\"";
        }
    }

    $body_attr = $bg_style ? $bg_style : '';

    return array(
        'body_attr' => $body_attr,
        'video_markup' => $video_markup,
        'bg_type' => $bg_type,
        'theme_default_bg' => $theme_default_bg,
        'options' => $options,
    );
}

/**
 * Scan built-in themes directory and return available theme slugs + metadata.
 *
 * This function is unchanged from prior behaviour but kept here for completeness.
 * It returns an array keyed by theme slug with keys:
 *  - slug, name, screenshot, desc, defaults (font/color defaults), default_bg (url)
 */
function glp_get_available_themes() {
    $dir = GLP_DIR . 'assets/themes/';
    $themes = array();
    if ( ! is_dir( $dir ) ) return $themes;
    $folders = scandir( $dir );
    foreach ( $folders as $f ) {
        if ( $f === '.' || $f === '..' ) continue;
        $meta_file = $dir . $f . '/metadata.json';
        $screenshot = GLP_URL . 'assets/themes/' . $f . '/screenshot.jpg';
        $index = $dir . $f . '/index.php';
        if ( file_exists( $index ) ) {
            $meta = array(
                'slug' => $f,
                'name' => ucfirst( str_replace( '-', ' ', $f ) ),
                'screenshot' => file_exists( $dir . $f . '/screenshot.jpg' ) ? $screenshot : '',
                'desc' => '',
            );
            if ( file_exists( $meta_file ) ) {
                $j = json_decode( file_get_contents( $meta_file ), true );
                // If metadata provides defaults, use/normalize them
                $def_src = is_array( $j['defaults'] ?? null ) ? $j['defaults'] : array();
                $meta['defaults'] = array(
                    'font_color'    => isset( $def_src['font_color'] ) ? $def_src['font_color'] : '#ffffff',
                    'heading_font'  => isset( $def_src['heading_font'] ) ? $def_src['heading_font'] : '',
                    'heading_size'  => isset( $def_src['heading_size'] ) ? intval( $def_src['heading_size'] ) : 40,
                    'content_font'  => isset( $def_src['content_font'] ) ? $def_src['content_font'] : '',
                    'content_size'  => isset( $def_src['content_size'] ) ? intval( $def_src['content_size'] ) : 17,
                );
                if ( is_array( $j ) ) $meta = array_merge( $meta, $j );
            } else {
                $meta['defaults'] = array(
                    'font_color'    => '#ffffff',
                    'heading_font'  => '',
                    'heading_size'  => 40,
                    'content_font'  => '',
                    'content_size'  => 17,
                );
            }

            // Normalize default_bg into full URL if necessary
            if ( ! empty( $meta['default_bg'] ) && ! preg_match( '#^https?://#', $meta['default_bg'] ) ) {
                $meta['default_bg'] = GLP_URL . 'assets/themes/' . $f . '/' . ltrim( $meta['default_bg'], '/' );
            }

            $themes[ $f ] = $meta;
        }
    }
    return $themes;
}
