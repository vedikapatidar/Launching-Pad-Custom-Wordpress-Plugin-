<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers admin menu, enqueues scripts, renders admin UI
 */
add_action( 'admin_menu', 'glp_admin_menu' );
add_action( 'admin_enqueue_scripts', 'glp_admin_assets' );
add_action( 'admin_post_glp_save_options', 'glp_handle_save' );

if ( isset( $_GET['glp_reset'] ) && $_GET['glp_reset'] == '1' ) {
    echo '<div class="notice notice-success is-dismissible"><p>GhrixLaunchPad settings were reset to defaults.</p></div>';
}

function glp_admin_menu() {
    add_menu_page( 'GhrixLaunchPad', 'GhrixLaunchPad', 'manage_options', 'glp-launchpad', 'glp_admin_page', 'dashicons-rocket', 61 );
}

function glp_admin_assets( $hook ) {
    if ( $hook !== 'toplevel_page_glp-launchpad' ) return;
    wp_enqueue_style( 'glp-admin-css', GLP_URL . 'assets/css/admin.css', array(), GLP_VERSION );
    wp_enqueue_script( 'glp-admin-js', GLP_URL . 'assets/js/admin.js', array( 'jquery' ), GLP_VERSION, true );
    wp_enqueue_media();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker' );
}

function glp_admin_page() {

    if ( isset( $_GET['glp_sent'] ) ) {
        $cnt = (int) $_GET['glp_sent'];
        if ( $cnt > 0 ) {
            echo '<div class="notice notice-success is-dismissible"><p>'
               . esc_html( $cnt ) . ' launch email(s) sent to subscriber(s).'
               . '</p></div>';
        } else {
            echo '<div class="notice notice-warning is-dismissible"><p>'
               . 'No emails were sent. Please check your mail configuration.'
               . '</p></div>';
        }
    }

    $o = get_option( 'glp_options', array() );
    $themes = glp_get_available_themes();
    // ensure defaults to avoid notices
    $defaults = array(
        'enabled'=>'off','mode'=>'coming','scope'=>'whole','theme'=>'hardwork',
        'redirect_url'=>'','exclusions'=>'','logo_type'=>'text','logo_text'=>'',
        'logo_id'=>0,'heading'=>'','message'=>'','background_id'=>0,'font_color'=>'#ffffff',
        'heading_font'=>'Playfair Display','heading_size'=>40,'content_font'=>'Montserrat',
        'content_size'=>17,'favicon_id'=>0,'seo_title'=>'','seo_description'=>'','discourage'=>0,
        'apply_to_logged_in'=>1,'show_countdown'=>'on','show_notify'=>'on'
    );
    $o = wp_parse_args( $o, $defaults );

    if ( isset( $_GET['glp_sent'] ) ) {
        $cnt = (int) $_GET['glp_sent'];
        if ( $cnt > 0 ) {
            echo '<div class="notice notice-success is-dismissible"><p>'
               . esc_html( $cnt ) . ' launch email(s) sent to subscriber(s).'
               . '</p></div>';
        } else {
            echo '<div class="notice notice-warning is-dismissible"><p>'
               . 'No emails were sent. Please check your mail configuration.'
               . '</p></div>';
        }
    }
    // Tabs: Settings | Content | Customize | SEO & Analytics | Preview
        // --- Cleanup duplicate leads (keep first occurrence of each email) ---
    if ( isset( $o['leads'] ) && is_array( $o['leads'] ) ) {
        $seen      = array();
        $deduped   = array();
        $modified  = false;

        foreach ( $o['leads'] as $lead ) {
            if ( empty( $lead['email'] ) ) {
                continue;
            }

            $key = strtolower( trim( $lead['email'] ) );

            if ( isset( $seen[ $key ] ) ) {
                // duplicate, skip
                $modified = true;
                continue;
            }

            $seen[ $key ] = true;
            $deduped[]    = $lead;
        }

        if ( $modified ) {
            $o['leads'] = $deduped;
            update_option( 'glp_options', $o );
        }
    }

    ?>
    <div class="wrap glp-wrap">
        <h1 class="glp-admin-title">
            <span class="glp-admin-title-text">GhrixLaunchPad</span>

            <button type="button" id="glp-theme-toggle" class="button glp-theme-toggle">
                <span id="glp-theme-toggle-icon">🌙</span>
                <span id="glp-theme-toggle-label">Dark mode</span>
            </button>
        </h1>
        <h2 class="nav-tab-wrapper glp-tabs">
            <a href="#tab-settings" class="nav-tab nav-tab-active">Settings</a>
            <a href="#tab-content" class="nav-tab">Content</a>
            <a href="#tab-customize" class="nav-tab">Customize</a>
            <a href="#tab-seo" class="nav-tab">SEO & Analytics</a>
            <a href="#tab-preview" class="nav-tab">Preview</a>
        </h2>

        <form id="glp-admin-form" method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>">
            <?php wp_nonce_field( 'glp_save_options' ); ?>
            <input type="hidden" name="action" value="glp_save_options">
            <input type="hidden" name="glp_active_tab" id="glp_active_tab" value="tab-settings">

            <div class="glp-tab" id="tab-settings" style="display:block;">
                <h2>General Settings</h2>
                <table class="form-table">
                    <tr>
                        <th>Launch Status</th>
                        <td>
                            <label><input type="radio" name="enabled" value="off" <?php checked( $o['enabled'], 'off' ); ?>> Disabled</label>
                            <label style="margin-left:15px;"><input type="radio" name="enabled" value="on" <?php checked( $o['enabled'], 'on' ); ?>> Enabled</label>
                        </td>
                    </tr>
                    <tr>
                        <th>Mode</th>
                        <td>
                            <label><input type="radio" name="mode" value="coming" <?php checked( $o['mode'], 'coming' ); ?>> Coming Soon & Landing Page (200)</label><br>
                            <label><input type="radio" name="mode" value="maintenance" <?php checked( $o['mode'], 'maintenance' ); ?>> Maintenance Mode (503)</label><br>
                            <label><input type="radio" name="mode" value="redirect" <?php checked( $o['mode'], 'redirect' ); ?>> Redirect Mode</label>
                            <div id="glp-redirect-url" style="margin-top:8px; <?php echo $o['mode'] === 'redirect' ? '' : 'display:none;'; ?>">
                                <input type="text" name="redirect_url" value="<?php echo esc_attr( $o['redirect_url'] ); ?>" class="regular-text" placeholder="https://example.com">
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th>Apply To</th>
                        <td>
                            <label><input type="radio" name="scope" value="whole" <?php checked( $o['scope'], 'whole' ); ?>> Whole Website</label><br>
                            <label><input type="radio" name="scope" value="homepage" <?php checked( $o['scope'], 'homepage' ); ?>> Homepage only</label><br>
                            <label><input type="radio" name="scope" value="whitelist" <?php checked( $o['scope'], 'whitelist' ); ?>> Whitelist (show only on listed URLs)</label>
                        </td>
                    </tr>
                    <tr>
                        <th>Available Themes</th>
                        <td>
                            <div class="glp-themes">
                                <?php foreach ( $themes as $slug => $t ) : ?>
                                    <label class="glp-theme <?php echo $o['theme'] === $slug ? 'active' : ''; ?>">
                                        <?php
                                        // prepare default values (safe)
                                        $def = isset( $t['defaults'] ) && is_array( $t['defaults'] ) ? $t['defaults'] : array();
                                        $data_default_bg = isset( $t['default_bg'] ) && $t['default_bg'] ? $t['default_bg'] : ( isset($t['screenshot']) ? $t['screenshot'] : '' );
                                        ?>
                                        <input type="radio"
                                               name="theme"
                                               value="<?php echo esc_attr( $slug ); ?>"
                                               data-default="<?php echo esc_attr( $data_default_bg ); ?>"
                                               data-font-color="<?php echo esc_attr( $def['font_color'] ?? '#ffffff' ); ?>"
                                               data-heading-font="<?php echo esc_attr( $def['heading_font'] ?? '' ); ?>"
                                               data-heading-size="<?php echo esc_attr( $def['heading_size'] ?? 40 ); ?>"
                                               data-content-font="<?php echo esc_attr( $def['content_font'] ?? '' ); ?>"
                                               data-content-size="<?php echo esc_attr( $def['content_size'] ?? 17 ); ?>"
                                               <?php checked( $o['theme'], $slug ); ?>>
                                        <div class="thumb"><?php if ( $t['screenshot'] ): ?><img src="<?php echo esc_url( $t['screenshot'] ); ?>" alt="<?php echo esc_attr( $t['name'] ); ?>"><?php endif; ?></div>
                                        <div class="meta"><strong><?php echo esc_html( $t['name'] ); ?></strong></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                    <!-- Countdown settings (shown only for countdown theme) -->
                    <tr id="glp-countdown-panel-row" style="<?php echo (isset($o['theme']) && $o['theme'] === 'countdown') ? '' : 'display:none;'; ?>">
                        <th>Countdown target</th>
                        <td>
                            <p>
                                <label>
                                    <input type="checkbox"
                                           name="show_countdown"
                                           value="on"
                                        <?php
                                        $show_countdown = isset( $o['show_countdown'] ) ? $o['show_countdown'] : 'on';
                                        checked( $show_countdown, 'on' );
                                        ?>>
                                    Show countdown timer on page
                                </label>
                            </p>
                            <?php
                            // Convert saved custom value to datetime-local format (YYYY-MM-DDTHH:MM) for the input
                            $countdown_raw = isset( $o['countdown_target'] ) ? $o['countdown_target'] : '';
                            $countdown_input_val = '';
                            if ( ! empty( $countdown_raw ) ) {
                                $ts = strtotime( $countdown_raw );
                                if ( $ts !== false ) {
                                    $countdown_input_val = date( 'Y-m-d\TH:i', $ts );
                                }
                            }
                        
                            // Compute default fallback (3 days from now) in server/site timezone
                            $default_ts = strtotime( '+3 days' );
                            $default_display = date( 'F j, Y H:i:s', $default_ts ); // human-friendly
                            $default_input_val = date( 'Y-m-d\TH:i', $default_ts ); // for any potential use
                            ?>
                            <label for="glp-countdown-target">Custom target date & time</label><br>
                            <input type="datetime-local" id="glp-countdown-target" name="countdown_target" value="<?php echo esc_attr( $countdown_input_val ); ?>">
                            <p class="description">If left empty, the theme will use the default countdown (3 days from now).</p>
                        
                            <hr style="margin:12px 0; opacity:.6;">
                        
                            <strong>Default fallback (3 days)</strong><br>
                            <small>Default target: <?php echo esc_html( $default_display ); ?> (server/site timezone)</small>
                            <input type="hidden" id="glp-countdown-default" value="<?php echo esc_attr( $default_input_val ); ?>">
                            <p class="description" style="margin-top:6px;">The default countdown is always available as a fallback. Both timers will be shown on the public page if you set a custom target.</p>
                        </td>
                    </tr>

                    <tr>
                        <th>Notify Me Box</th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="show_notify"
                                       value="on"
                                    <?php
                                    $show_notify = isset( $o['show_notify'] ) ? $o['show_notify'] : 'on';
                                    checked( $show_notify, 'on' );
                                    ?>>
                                Show email “Notify me when site is live” form
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th>Notify Subscribers</th>
                        <td>
                            <button type="submit"
                                    name="glp_send_notify"
                                    value="1"
                                    class="button button-secondary">
                                Send "Website is live" email now
                            </button>

                            <?php
                            // Show current subscribers for debugging
                            if ( ! empty( $o['leads'] ) && is_array( $o['leads'] ) ) :
                                ?>
                                <p class="description" style="margin-top:10px;">
                                    Total subscribers: <?php echo count( $o['leads'] ); ?>
                                </p>                       
                                <div class="notify-subscribers">
                                    <ul style="margin:0; padding-left:18px;">
                                        <?php foreach ( $o['leads'] as $lead ) : ?>
                                            <li>
                                                <?php echo esc_html( $lead['email'] ); ?>
                                                <?php if ( ! empty( $lead['time'] ) ) : ?>
                                                    – <small><?php echo esc_html( $lead['time'] ); ?></small>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else : ?>
                                <p class="description" style="margin-top:10px;">
                                    No subscribers recorded yet.
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Email / SMTP Settings</th>
                        <td>
                            <p>
                                <label>
                                    <input type="radio" name="smtp_mode" value="default"
                                        <?php checked( isset( $o['smtp_mode'] ) ? $o['smtp_mode'] : 'default', 'default' ); ?>>
                                    Use WordPress default mail (if admin mail is @gmail.com then you do not require to add the smtp detail)
                                </label><br>
                                <label>
                                    <input type="radio" name="smtp_mode" value="custom"
                                        <?php checked( isset( $o['smtp_mode'] ) ? $o['smtp_mode'] : 'default', 'custom' ); ?>>
                                    Use custom SMTP settings (if its custom business mail ex:- mailname@ghrix.com)
                                </label>
                            </p>

                            <div id="glp-smtp-settings" style="<?php echo ( isset( $o['smtp_mode'] ) && $o['smtp_mode'] === 'custom' ) ? '' : 'display:none;'; ?> margin-top: 10px; padding:10px; border:1px solid #ddd; max-width:600px;">
                                <p>
                                    <label>SMTP Host<br>
                                        <input type="text" name="smtp_host" class="regular-text"
                                               value="<?php echo esc_attr( isset( $o['smtp_host'] ) ? $o['smtp_host'] : '' ); ?>"
                                               placeholder="mail.yourdomain.com">
                                    </label>
                                </p>

                                <p>
                                    <label>SMTP Port<br>
                                        <input type="number" name="smtp_port" style="width:100px;"
                                               value="<?php echo esc_attr( isset( $o['smtp_port'] ) ? $o['smtp_port'] : 587 ); ?>"
                                               placeholder="587">
                                    </label>
                                </p>

                                <p>
                                    <label>Encryption<br>
                                        <select name="smtp_secure">
                                            <?php $secure = isset( $o['smtp_secure'] ) ? $o['smtp_secure'] : 'tls'; ?>
                                            <option value="none" <?php selected( $secure, 'none' ); ?>>None</option>
                                            <option value="tls"  <?php selected( $secure, 'tls' ); ?>>TLS (587)</option>
                                            <option value="ssl"  <?php selected( $secure, 'ssl' ); ?>>SSL (465)</option>
                                        </select>
                                    </label>
                                </p>

                                <p>
                                    <label>
                                        <input type="checkbox" name="smtp_auth" value="1"
                                            <?php checked( isset( $o['smtp_auth'] ) ? $o['smtp_auth'] : 1, 1 ); ?>>
                                        SMTP Authentication required
                                    </label>
                                </p>

                                <p>
                                    <label>SMTP Username<br>
                                        <input type="text" name="smtp_user" class="regular-text"
                                               value="<?php echo esc_attr( isset( $o['smtp_user'] ) ? $o['smtp_user'] : '' ); ?>"
                                               placeholder="info@yourdomain.com">
                                    </label>
                                </p>

                                <p>
                                    <label>SMTP Password<br>
                                        <input type="password" name="smtp_pass" class="regular-text"
                                               value="<?php echo esc_attr( isset( $o['smtp_pass'] ) ? $o['smtp_pass'] : '' ); ?>">
                                    </label>
                                </p>

                                <p>
                                    <label>From Email (optional)<br>
                                        <input type="email" name="smtp_from" class="regular-text"
                                               value="<?php echo esc_attr( isset( $o['smtp_from'] ) ? $o['smtp_from'] : '' ); ?>"
                                               placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
                                        <br><small>If empty, the site admin email (<?php echo esc_html( get_option( 'admin_email' ) ); ?>) will be used.</small>
                                    </label>
                                </p>

                                <p>
                                    <label>From Name (optional)<br>
                                        <input type="text" name="smtp_from_name" class="regular-text"
                                               value="<?php echo esc_attr( isset( $o['smtp_from_name'] ) ? $o['smtp_from_name'] : '' ); ?>"
                                               placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
                                    </label>
                                </p>

                                <p class="description">
                                    Configure these if your host requires SMTP for sending emails from your domain.
                                    Leave mode on <strong>"Use WordPress default mail"</strong> if you’re not sure.
                                </p>
                            </div>

                            <script>
                            (function(){
                                document.addEventListener('DOMContentLoaded', function(){
                                    var radios = document.querySelectorAll('input[name="smtp_mode"]');
                                    var box = document.getElementById('glp-smtp-settings');
                                    if (!radios.length || !box) return;
                                    radios.forEach(function(r){
                                        r.addEventListener('change', function(){
                                            if (this.value === 'custom') {
                                                box.style.display = '';
                                            } else {
                                                box.style.display = 'none';
                                            }
                                        });
                                    });
                                });
                            })();
                            </script>
                        </td>
                    </tr>

                    <tr>
                        <th>Exclude / Whitelist Patterns</th>
                        <td>
                            <textarea name="exclusions" rows="4" class="large-text" placeholder="/blog/*"><?php echo esc_textarea( isset( $o['exclusions'] ) ? $o['exclusions'] : '' ); ?></textarea>
                            <p class="description">Enter one pattern per line. Use * as wildcard. Patterns can be used as whitelist (if scope=whitelist) or as exclude list.</p>
                        </td>
                    </tr>

                    <!-- APPLY TO LOGGED-IN USERS (ADDED) -->
                    <tr>
                        <th>Apply to logged-in users</th>
                        <td>
                            <label><input type="checkbox" name="apply_to_logged_in" value="1" <?php checked( isset($o['apply_to_logged_in']) && $o['apply_to_logged_in'], 1 ); ?>> Apply CMP to logged-in users</label>
                        </td>
                    </tr>

                </table>
            </div>

            <div class="glp-tab" id="tab-content" style="display:none;">
                <h2>Content</h2>
                <table class="form-table">
                    <tr>
                        <th>Logo Setup</th>
                        <td>
                            <label><input type="radio" name="logo_type" value="text" <?php checked( $o['logo_type'], 'text' ); ?>> Text Logo</label><br>
                            <label><input type="radio" name="logo_type" value="graphic" <?php checked( $o['logo_type'], 'graphic' ); ?>> Graphic Logo</label><br>
                            <div id="glp-logo-text" style="<?php echo $o['logo_type'] === 'text' ? '' : 'display:none;'; ?> margin-top:8px;">
                                <input type="text" name="logo_text" value="<?php echo esc_attr( $o['logo_text'] ); ?>" class="regular-text">
                            </div>
                            <div id="glp-logo-graphic" style="<?php echo $o['logo_type'] === 'graphic' ? '' : 'display:none;'; ?> margin-top:8px;">
                                <input type="hidden" name="logo_id" id="glp-logo-id" value="<?php echo esc_attr( $o['logo_id'] ); ?>">
                                <img id="glp-logo-preview" style="max-width:200px; display:block; <?php echo $o['logo_id'] ? '' : 'display:none;'; ?>" src="<?php echo $o['logo_id'] ? wp_get_attachment_url( $o['logo_id'] ) : ''; ?>">
                                <button class="button glp-upload-logo" type="button">Select / Upload Logo</button>
                                <button class="button glp-remove-logo" type="button" style="<?php echo $o['logo_id'] ? '' : 'display:none;'; ?>">Remove</button>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <th>Main Content</th>
                        <td>
                            <label>Heading</label><br>
                            <input type="text" name="heading" value="<?php echo esc_attr( $o['heading'] ); ?>" class="regular-text"><br><br>
                            <label>Message</label><br>
                            <?php
                            $content = isset( $o['message'] ) ? $o['message'] : '';
                            wp_editor( $content, 'glp_message', array( 'textarea_name' => 'message', 'textarea_rows' => 6 ) );
                            ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Background</th>
                        <td>
                            <?php
                            // Determine current background source (uploaded attachment or theme default)
                            $selected_theme = isset( $o['theme'] ) ? $o['theme'] : '';
                            $theme_default_bg = '';
                            if ( ! empty( $selected_theme ) && isset( $themes[ $selected_theme ] ) ) {
                                $theme_default_bg = isset( $themes[ $selected_theme ]['default_bg'] ) && $themes[ $selected_theme ]['default_bg']
                                    ? $themes[ $selected_theme ]['default_bg']
                                    : ( isset( $themes[ $selected_theme ]['screenshot'] ) ? $themes[ $selected_theme ]['screenshot'] : '' );
                            }
                        
                            // Resolve preview image only for "custom image" or "theme"
                            // Resolve preview image only for "custom image" or "theme"
                            $bg_src = '';
                            $bg_type = isset( $o['background_type'] ) ? $o['background_type'] : '';

                            // 1) If a specific attachment id is set, get its URL,
                            //    but do NOT override an explicit background_type.
                            if ( ! empty( $o['background_id'] ) ) {
                                $bg_src = wp_get_attachment_url( $o['background_id'] );
                            }
                            
                            // 2) If admin explicitly requested theme default, use it
                            if ( $bg_type === 'theme' ) {
                                if ( ! empty( $theme_default_bg ) ) {
                                    $bg_src = $theme_default_bg;
                                }
                            }

                            // 3) If no explicit background_type & no custom image, fall back to theme default (if available)
                            if ( empty( $bg_type ) ) {
                                if ( $bg_src ) {
                                    // if we already have an attachment url above, treat as image
                                    $bg_type = 'image';
                                } elseif ( ! empty( $theme_default_bg ) ) {
                                    $bg_type = 'theme';
                                    $bg_src = $theme_default_bg;
                                } else {
                                    // final fallback to image (but no src)
                                    $bg_type = 'image';
                                }
                            }

                            // set other background vars used later
                            $bg_color = isset( $o['background_color'] ) ? $o['background_color'] : '#000000';
                            $bg_gradient = isset( $o['background_gradient'] ) ? $o['background_gradient'] : '';
                            $bg_video = isset( $o['background_video_url'] ) ? $o['background_video_url'] : '';
                            ?>
                    
                            <div class="glp-bg-type-row" style="margin-bottom:10px;">
                                <label><input type="radio" name="background_type" value="image" <?php checked( $bg_type, 'image' ); ?>> Custom image</label>&nbsp;&nbsp;
                                <label><input type="radio" name="background_type" value="color" <?php checked( $bg_type, 'color' ); ?>> Solid color</label>&nbsp;&nbsp;
                                <label><input type="radio" name="background_type" value="gradient" <?php checked( $bg_type, 'gradient' ); ?>> Gradient</label>&nbsp;&nbsp;
                                <label><input type="radio" name="background_type" value="video" <?php checked( $bg_type, 'video' ); ?>> Video (URL)</label>&nbsp;&nbsp;
                                <label><input type="radio" name="background_type" value="theme" <?php checked( $bg_type, 'theme' ); ?>> Theme default</label>
                            </div>
                        
                            <!-- Custom Image Panel -->
                            <div class="glp-bg-panel glp-bg-image" style="<?php echo $bg_type === 'image' ? '' : 'display:none;'; ?>">
                                <input type="hidden" name="background_id" id="glp-bg-id" value="<?php echo esc_attr( $o['background_id'] ); ?>">
                        
                                <img id="glp-bg-preview"
                                     style="max-width:400px; <?php echo $bg_src ? '' : 'display:none;'; ?>"
                                     src="<?php echo esc_attr( $bg_src ); ?>">
                        
                                <!-- Upload/Remove for custom image only -->
                                <button class="button glp-upload-bg" type="button"
                                    style="<?php echo $bg_type === 'image' ? '' : 'display:none;'; ?>">
                                    Select / Upload Background
                                </button>
                        
                                <button class="button glp-remove-bg" type="button"
                                    style="<?php echo ($bg_type === 'image' && $bg_src) ? '' : 'display:none;'; ?>">
                                    Remove
                                </button>
                        
                                <p class="description" style="<?php echo $bg_type === 'image' ? '' : 'display:none;'; ?>">Upload your custom background image.</p>
                            </div>
                        
                            <!-- Solid Color -->
                            <div class="glp-bg-panel glp-bg-color" style="<?php echo $bg_type === 'color' ? '' : 'display:none;'; ?>">
                                <input type="text" name="background_color" id="glp-bg-color"
                                       value="<?php echo esc_attr( $bg_color ); ?>"
                                       class="glp-color" style="width:120px;">
                                <p class="description">Choose a solid background color.</p>
                            </div>
                        
                            <!-- Gradient -->
                            <div class="glp-bg-panel glp-bg-gradient" style="<?php echo $bg_type === 'gradient' ? '' : 'display:none;'; ?>">
                                <input type="text" name="background_gradient" id="glp-bg-gradient"
                                       value="<?php echo esc_attr( $bg_gradient ); ?>"
                                       class="regular-text"
                                       placeholder="e.g. linear-gradient(135deg,#f06,#4a90e2)">
                                <p class="description">Enter a CSS gradient value.</p>
                            </div>
                        
                            <!-- Video -->
                            <div class="glp-bg-panel glp-bg-video" style="<?php echo $bg_type === 'video' ? '' : 'display:none;'; ?>">
                                <input type="text" name="background_video_url" id="glp-bg-video-url"
                                       value="<?php echo esc_attr( $bg_video ); ?>"
                                       class="regular-text"
                                       placeholder="https://example.com/video.mp4">
                                <p>
                                    <button class="button glp-upload-video" type="button">Select / Upload Video</button>
                                    <button class="button glp-remove-video" type="button" style="<?php echo $bg_video ? '' : 'display:none;'; ?>">Remove</button>
                                </p>
                                <p class="description">Select or paste a video URL for background playback.</p>
                            </div>
                        
                            <!-- Theme Panel (Preview Only - No Upload Buttons) -->
                            <div class="glp-bg-panel glp-bg-theme" style="<?php echo $bg_type === 'theme' ? '' : 'display:none;'; ?>">
                                <img id="glp-bg-theme-preview"
                                     style="max-width:400px; <?php echo $theme_default_bg ? '' : 'display:none;'; ?>"
                                     src="<?php echo esc_attr( $theme_default_bg ); ?>">
                                <p class="description">Theme's default background image is used here.</p>
                            </div>
                        
                            <!-- Hidden default theme background -->
                            <input type="hidden" id="glp-theme-default-bg" value="<?php echo esc_attr( $theme_default_bg ); ?>">
                        
                        </td>
                    </tr>
                </table>
            </div>

            <div class="glp-tab" id="tab-customize" style="display:none;">
                <h2>Customize</h2>
                <table class="form-table">
                    <tr>
                        <th>Font Color</th>
                        <td>
                            <input type="text" class="glp-color" name="font_color" value="<?php echo esc_attr( $o['font_color'] ); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>Heading Font</th>
                        <td>
                            <select name="heading_font">
                                <?php
                                $fonts = array( 'Playfair Display', 'Montserrat', 'Roboto', 'Lora' );
                                foreach ( $fonts as $f ) {
                                    echo '<option value="' . esc_attr( $f ) . '" ' . selected( $o['heading_font'], $f, false ) . '>' . esc_html( $f ) . '</option>';
                                }
                                ?>
                            </select>
                            Font Size: <input type="number" name="heading_size" value="<?php echo esc_attr( $o['heading_size'] ); ?>" style="width:80px;">
                        </td>
                    </tr>

                    <tr>
                        <th>Content Font</th>
                        <td>
                            <select name="content_font">
                                <?php foreach ( $fonts as $f ) echo '<option value="' . esc_attr( $f ) . '" ' . selected( $o['content_font'], $f, false ) . '>' . esc_html( $f ) . '</option>'; ?>
                            </select>
                            Font Size: <input type="number" name="content_size" value="<?php echo esc_attr( $o['content_size'] ); ?>" style="width:80px;">
                        </td>
                    </tr>
                </table>
            </div>

            <div class="glp-tab" id="tab-seo" style="display:none;">
                <h2>SEO & Analytics</h2>
                <table class="form-table">
                    <tr>
                        <th>Favicon</th>
                        <td>
                            <input type="hidden" name="favicon_id" id="glp-favicon-id" value="<?php echo esc_attr( $o['favicon_id'] ); ?>">
                            <img id="glp-favicon-preview" style="max-width:64px; display:block; <?php echo $o['favicon_id'] ? '' : 'display:none;'; ?>" src="<?php echo $o['favicon_id'] ? wp_get_attachment_url( $o['favicon_id'] ) : ''; ?>">
                            <button class="button glp-upload-favicon" type="button">Select / Upload Favicon</button>
                            <button class="button glp-remove-favicon" type="button" style="<?php echo $o['favicon_id'] ? '' : 'display:none;'; ?>">Remove</button>
                        </td>
                    </tr>

                    <tr>
                        <th>SEO Title</th>
                        <td><input type="text" name="seo_title" class="regular-text" value="<?php echo esc_attr( $o['seo_title'] ); ?>"></td>
                    </tr>

                    <tr>
                        <th>SEO Description</th>
                        <td><textarea name="seo_description" rows="4" class="large-text"><?php echo esc_textarea( $o['seo_description'] ); ?></textarea></td>
                    </tr>

                    <tr>
                        <th>Search Engine Visibility</th>
                        <td>
                            <label><input type="checkbox" name="discourage" value="1" <?php checked( isset( $o['discourage'] ) && $o['discourage'], 1 ); ?>> Discourage search engines from indexing this site (applies to CMP page)</label>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- PREVIEW TAB (moved here) -->
            <div class="glp-tab" id="tab-preview" style="display:none;">
                <div id="glp-preview-panel" style="margin-top:30px;">
                    <h2>Quick Preview</h2>
                    <iframe id="glp-preview-frame" src="<?php echo esc_url( add_query_arg( 'glp_preview', '1', home_url( '/' ) ) ); ?>" style="width:100%; height:800px; border:1px solid #ddd;"></iframe>
                </div>
            </div>

            <p class="submit">
                <button type="submit" class="button button-primary">Save All Changes</button>
                &nbsp;
                <a class="button" href="<?php echo esc_url( add_query_arg( 'glp_preview', '1', home_url( '/' ) ) ); ?>" target="_blank">Open Live Preview</a>
            </p>

        </form>
        <!-- Reset form (separate POST to admin-post) -->
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block; margin-left:10px;">
            <?php wp_nonce_field( 'glp_reset_options' ); ?>
            <input type="hidden" name="action" value="glp_reset_options">
            <input type="hidden" name="glp_reset_confirm" value="1">
            <button type="submit" class="button" id="glp-reset-button" style="background:#fff; color:#a00; border:1px solid #a00;">
                Reset to defaults
            </button>
        </form>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var btn = document.getElementById('glp-reset-button');
            if (btn) {
                btn.addEventListener('click', function(e){
                    if (!confirm('Are you sure you want to reset GhrixLaunchPad to default settings? This will overwrite your current plugin settings.')) {
                        e.preventDefault();
                    }
                });
            }
        });
        </script>

    </div>

    <script>
    (function(){
        // Helper: show a tab by id, hide others
        function showTab(tabId){
            var tabs = document.querySelectorAll('.glp-tab');
            tabs.forEach(function(t){ t.style.display = 'none'; });
            var anchors = document.querySelectorAll('.glp-tabs a');
            anchors.forEach(function(a){ a.classList.remove('nav-tab-active'); });
            var anchor = document.querySelector('.glp-tabs a[href="#' + tabId + '"]');
            if ( anchor ) anchor.classList.add('nav-tab-active');
            var panel = document.getElementById(tabId);
            if ( panel ) panel.style.display = 'block';
            // store current to hidden input
            var hidden = document.getElementById('glp_active_tab');
            if ( hidden ) hidden.value = tabId;
        }

        // Tab click behavior
        var anchors = document.querySelectorAll('.glp-tabs a');
        anchors.forEach(function(a){
            a.addEventListener('click', function(e){
                e.preventDefault();
                var id = this.getAttribute('href').replace('#','');
                showTab(id);
                // update URL hash without triggering jump
                history.replaceState(null, null, '#' + id);
            });
        });

        // On page load, try to activate based on:
        // 1) URL hash (e.g. admin.php?page=glp-launchpad#tab-content)
        // 2) hidden input value (set after a save redirect)
        // 3) default to tab-settings
        document.addEventListener('DOMContentLoaded', function(){
            var hash = window.location.hash ? window.location.hash.replace('#','') : '';
            var hidden = document.getElementById('glp_active_tab');
            if ( hash && document.getElementById(hash) ) {
                showTab(hash);
                hidden.value = hash;
            } else if ( hidden && hidden.value && document.getElementById(hidden.value) ) {
                showTab(hidden.value);
                // ensure URL reflects it
                history.replaceState(null, null, '#' + hidden.value);
            } else {
                showTab('tab-settings');
            }

            // Before form submit, ensure hidden input contains the currently active tab.
            var form = document.querySelector('form[action="<?php echo admin_url( 'admin-post.php' ); ?>"]');
            if ( form ) {
                form.addEventListener('submit', function(){
                    var activeAnchor = document.querySelector('.glp-tabs a.nav-tab-active');
                    if ( activeAnchor ) {
                        var id = activeAnchor.getAttribute('href').replace('#','');
                        var h = document.getElementById('glp_active_tab');
                        if ( h ) h.value = id;
                    }
                });
            }
        });
    })();
    </script>

    <?php
}

/**
 * Send "site is live" email to all collected leads.
 *
 * @param array $o Options array containing 'leads'.
 */
function glp_send_launch_emails( $o ) {
    if ( empty( $o['leads'] ) || ! is_array( $o['leads'] ) ) {
        error_log( 'GLP: no leads to email.' );
        return 0;
    }

    $subject       = sprintf( 'Good news! %s is now live', get_bloginfo( 'name' ) );
    $site_url      = home_url( '/' );
    $body_template = "Hello,<br><br>Our website is now <strong>LIVE</strong>!<br>"
                   . "You can check it here:<br><a href=\"%s\">%s</a><br><br>"
                   . "Thank you for subscribing.<br>";

    $admin_email = get_option( 'admin_email' );
    $from_name   = get_bloginfo( 'name' );
    
    $opts = get_option( 'glp_options', array() );
    if ( ! empty( $opts['smtp_from'] ) ) {
        $admin_email = $opts['smtp_from'];
    }
    if ( ! empty( $opts['smtp_from_name'] ) ) {
        $from_name = $opts['smtp_from_name'];
    }
    
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $from_name . ' <' . $admin_email . '>',
        'Reply-To: ' . $from_name . ' <' . $admin_email . '>',
    );
    
    $count_sent = 0;

    error_log( 'GLP: sending launch emails to ' . count( $o['leads'] ) . ' leads.' );

    foreach ( $o['leads'] as $lead ) {
        if ( empty( $lead['email'] ) ) {
            continue;
        }

        $to      = sanitize_email( $lead['email'] );
        $message = sprintf( $body_template, esc_url( $site_url ), esc_html( $site_url ) );

        $sent = wp_mail( $to, $subject, $message, $headers );

        error_log( 'GLP: mail to ' . $to . ' => ' . ( $sent ? 'OK' : 'FAILED' ) );

        if ( $sent ) {
            $count_sent++;
        }
    }

    return $count_sent;
}

/**
 * Handle settings save
 */
function glp_handle_save() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Permission denied' );
    }

    check_admin_referer( 'glp_save_options' );

    // If reset was submitted via single form, handle it here
    if ( isset( $_POST['glp_reset_confirm'] ) && intval( $_POST['glp_reset_confirm'] ) === 1 ) {
        // perform reset
        $defaults = glp_get_default_options();
        update_option( 'glp_options', $defaults );
        if ( function_exists( 'wp_cache_flush' ) ) wp_cache_flush();
        $redirect = add_query_arg( 'glp_reset', '1', admin_url( 'admin.php?page=glp-launchpad' ) );
        wp_safe_redirect( $redirect );
        exit;
    }

    // (no need to check capability + nonce a second time here)

    $o = get_option( 'glp_options', array() );
    $old_enabled = isset( $o['enabled'] ) ? $o['enabled'] : 'off';

    // fields to accept (includes new background fields)
    $fields = array(
        'enabled','mode','scope','theme','redirect_url','exclusions',
        'logo_type','logo_text','logo_id','heading','message','background_id',
        // new background fields:
        'background_type','background_color','background_gradient','background_video_url',
        'font_color','heading_font','heading_size','content_font','content_size',
        'favicon_id','seo_title','seo_description','discourage','apply_to_logged_in',
        'countdown_target','show_countdown','show_notify',
        'smtp_mode',        // default / custom
        'smtp_host',
        'smtp_port',
        'smtp_secure',      // none|tls|ssl
        'smtp_auth',        // 0|1
        'smtp_user',
        'smtp_pass',
        'smtp_from',        // optional override from email
        'smtp_from_name'
    );

    foreach ( $fields as $f ) {
        if ( isset( $_POST[ $f ] ) ) {
            // numeric IDs and sizes
            if ( in_array( $f, array( 'logo_id','background_id','favicon_id','heading_size','content_size','smtp_port' ), true ) ) {
                $o[ $f ] = intval( wp_unslash( $_POST[ $f ] ) );
            } elseif ( $f === 'message' ) {
                $o[ $f ] = wp_kses_post( wp_unslash( $_POST[ $f ] ) );
            } elseif ( $f === 'discourage' || $f === 'apply_to_logged_in' ) {
                $o[ $f ] = intval( wp_unslash( $_POST[ $f ] ) ) ? 1 : 0;
            } elseif ( $f === 'countdown_target' ) {
                // Expect incoming format: "YYYY-MM-DDTHH:MM" (datetime-local).
                $raw = sanitize_text_field( wp_unslash( $_POST[ $f ] ) );
                if ( ! empty( $raw ) ) {
                    // convert T -> space and ensure seconds
                    $raw = str_replace( 'T', ' ', $raw );
                    if ( ! preg_match( '/:\d{2}:\d{2}$/', $raw ) ) {
                        $raw = $raw . ':00';
                    }
                    $ts = strtotime( $raw );
                    if ( $ts !== false ) {
                        $o[ $f ] = date( 'Y-m-d H:i:s', $ts );
                    } else {
                        $o[ $f ] = sanitize_text_field( $raw );
                    }
                } else {
                    $o[ $f ] = '';
                }
            } elseif ( $f === 'smtp_pass' ) {
                // store as-is (but unslashed) – password
                $o[ $f ] = wp_unslash( $_POST[ $f ] );
            } else {
                $o[ $f ] = sanitize_text_field( wp_unslash( $_POST[ $f ] ) );
            }
        } else {
            if ( in_array( $f, array( 'discourage','apply_to_logged_in','show_countdown','show_notify','smtp_auth' ), true ) ) {
                $o[ $f ] = 0;
            }
        }
    }

    update_option( 'glp_options', $o );

    // read active tab from POST and redirect to that hash so UI stays on the same tab
    $active = 'tab-settings';
    if ( isset( $_POST['glp_active_tab'] ) ) {
        $candidate = preg_replace( '/[^a-z0-9_\-]/i', '', wp_unslash( $_POST['glp_active_tab'] ) );
        if ( in_array( $candidate, array( 'tab-settings','tab-content','tab-customize','tab-seo','tab-preview' ), true ) ) {
            $active = $candidate;
        }
    }

    // MANUAL SEND: capture how many emails were actually sent
    $sent_count = 0;
    if ( ! empty( $_POST['glp_send_notify'] ) ) {
        $sent_count = glp_send_launch_emails( $o );
    }

    /* AUTO CLEAR CACHE AFTER SAVING SETTINGS*/
    // WordPress built-in caches
    if ( function_exists( 'wp_cache_flush' ) ) {
        wp_cache_flush();
    }
    if ( function_exists( 'wp_cache_delete' ) ) {
        wp_cache_delete( 'alloptions', 'options' );
    }

    // Breeze (Cloudways)
    if ( function_exists( 'breeze_clear_all_cache' ) ) {
        breeze_clear_all_cache();
    }

    // LiteSpeed Cache
    if ( class_exists( 'LiteSpeed_Cache_API' ) ) {
        LiteSpeed_Cache_API::purge_all();
    }

    // WP Super Cache
    if ( method_exists( 'WP_Super_Cache', 'clear_cache' ) ) {
        WP_Super_Cache::clear_cache();
    }

    // W3 Total Cache
    if ( function_exists( 'w3tc_flush_all' ) ) {
        w3tc_flush_all();
    }

    // WP Rocket
    if ( function_exists( 'rocket_clean_domain' ) ) {
        rocket_clean_domain();
    }

    // SiteGround Optimizer
    if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
        sg_cachepress_purge_cache();
    }

    // Kinsta Cache
    if ( class_exists( 'Kinsta\Cache' ) ) {
        \Kinsta\Cache::purge_site();
    }

    // Always pass sent-count in redirect so admin notice can show result
    $redirect = admin_url( 'admin.php?page=glp-launchpad' ) . '#' . $active;
    $redirect = add_query_arg( 'glp_sent', (int) $sent_count, $redirect );

    wp_safe_redirect( $redirect );
    exit;
}