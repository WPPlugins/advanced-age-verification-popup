<?php
/*
Plugin Name: Advanced Age Verification Popup
Plugin URI: https://wordpress.org/plugins/advanced-age-verification-popup/
Description: Adds an age verification popup for WooCommerce or adult sites with Yes/No and Date of Birth verification.
Version: 1.1.6
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Author: Yeasin
Author URI: https://yeasinwp.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: advanced-age-verification-popup
*/

if ( ! defined( 'ABSPATH' ) ) exit;

// Load Plugin Text Domain for Translations
add_action('plugins_loaded', 'avp_load_textdomain');
function avp_load_textdomain() {
    load_plugin_textdomain('advanced-age-verification-popup', false, dirname(plugin_basename(__FILE__)) . '/languages');
}

// Helper: Check if visitor is a Search Engine Crawler
function avp_is_crawler() {
    $crawlers = 'Googlebot|Bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|Sogou|Exabot|facebot|facebookexternalhit|twitterbot';
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
    return preg_match('/(' . $crawlers . ')/i', $user_agent);
}

// Enqueue Frontend Scripts and Styles
add_action('wp_enqueue_scripts', 'avp_enqueue_assets');
function avp_enqueue_assets() {
    $plugin_version = '1.1.6';
    wp_enqueue_style('avp-style', plugin_dir_url(__FILE__) . 'assets/css/style.css', array(), $plugin_version);
    wp_enqueue_style('flatpickr-css', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/flatpickr.min.css', array(), $plugin_version);
    wp_enqueue_style('flatpickr-theme-dark', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/themes/dark.css', array(), $plugin_version);
    
    wp_enqueue_script('flatpickr-js', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/flatpickr.min.js', array('jquery'), $plugin_version, true);
    wp_enqueue_script('avp-script', plugin_dir_url(__FILE__) . 'assets/js/script.js', array('jquery', 'flatpickr-js'), $plugin_version, true);

    $min_age = absint(get_option('avp_min_age', 18));
    
    $frontend_data = array(
        'cookieDuration' => absint(get_option('avp_cookie_duration', 30)),
        'redirectUrl' => esc_url(get_option('avp_redirect_url', 'https://google.com')),
        'minAge' => $min_age,
        'errorSelectDate' => __('Please select your date of birth.', 'advanced-age-verification-popup'),
        'errorUnderage' => sprintf(__('You must be %d or older to enter.', 'advanced-age-verification-popup'), $min_age)
    );
    
    wp_localize_script('avp-script', 'avpData', apply_filters('avp_frontend_data', $frontend_data));

    $bg_color = sanitize_hex_color(get_option('avp_color_popup_bg', '#1a1b20'));
    $primary_color = sanitize_hex_color(get_option('avp_color_primary', '#10b981'));
    $text_color = sanitize_hex_color(get_option('avp_color_text', '#ffffff'));
    $muted_color = sanitize_hex_color(get_option('avp_color_text_muted', '#9ca3af'));
    
    $custom_css = "
        :root {
            --avp-bg-popup: {$bg_color};
            --avp-primary: {$primary_color};
            --avp-text-main: {$text_color};
            --avp-text-muted: {$muted_color};
        }
        
        #avp-overlay {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            padding: 15px !important; 
            box-sizing: border-box !important;
            z-index: 2147483647 !important;
            background-color: rgba(15, 23, 42, 0.95) !important;
            pointer-events: auto !important;
            isolation: isolate !important;
        }
        
        #avp-popup, #avp-popup * {
            pointer-events: auto !important;
        }

        #avp-popup {
            max-height: 85vh !important; 
            overflow-y: auto !important; 
            -webkit-overflow-scrolling: touch !important; 
            border-radius: 12px !important; 
            width: 100% !important;
            margin: auto !important; 
        }

        #avp-popup::-webkit-scrollbar {
            width: 5px;
        }
        #avp-popup::-webkit-scrollbar-track {
            background: transparent;
        }
        #avp-popup::-webkit-scrollbar-thumb {
            background: var(--avp-primary);
            border-radius: 10px;
        }
        
        .avp-popup-inner {
            box-sizing: border-box !important;
            max-width: 100% !important;
            width: 100% !important;
            padding-bottom: 15px !important; 
        }
        
        .avp-dob-wrapper,
        .avp-input-group,
        .avp-btn-block {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }

        .avp-input-group .avp-input,
        #avp-dob {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            -webkit-appearance: none !important; 
            appearance: none !important;
            font-size: 16px !important; 
            margin: 0 !important;
        }
    ";
    wp_add_inline_style('avp-style', $custom_css);
}

// Enqueue Admin Scripts for Media Uploader & Color Picker
add_action('admin_enqueue_scripts', 'avp_admin_scripts');
function avp_admin_scripts($hook) {
    if ($hook != 'toplevel_page_age-verification') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
}

// Add Popup HTML
add_action('wp_footer', 'avp_add_popup');
function avp_add_popup() {
    // CACHE BYPASS: PHP cookie check removed. 
    // The HTML will always render so caching plugins grab it, and script.js will handle hiding it.

    if ( get_option('avp_bypass_logged_in', '1') && is_user_logged_in() ) return;
    if ( get_option('avp_bypass_crawlers', '1') && avp_is_crawler() ) return;

    $logo = esc_url(get_option('avp_logo', ''));
    $title = esc_html(get_option('avp_title', __('Please verify your age', 'advanced-age-verification-popup')));
    $subtitle = esc_html(get_option('avp_subtitle', __('You must be of legal age to enter this site.', 'advanced-age-verification-popup')));
    $warning = esc_html(get_option('avp_warning_text', __('WARNING: This website contains age-restricted content.', 'advanced-age-verification-popup')));
    $enter_text = esc_html(get_option('avp_enter_text', __('I am 18 or older', 'advanced-age-verification-popup')));
    $exit_text = esc_html(get_option('avp_exit_text', __('I am under 18', 'advanced-age-verification-popup')));
    $method = sanitize_text_field(get_option('avp_verification_method', 'yesno'));
    $show_remember = get_option('avp_show_remember_me', '1');
    ?>
    <div id="avp-overlay" class="avp-hidden">
        <div id="avp-popup">
            <div class="avp-popup-inner">
                <?php if ($logo): ?>
                    <div class="avp-logo-wrapper">
                        <img src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr__('Logo', 'advanced-age-verification-popup'); ?>" class="avp-logo" />
                    </div>
                <?php endif; ?>

                <?php if ($title): ?><h2 class="avp-title"><?php echo esc_html($title); ?></h2><?php endif; ?>
                <?php if ($subtitle): ?><p class="avp-subtitle"><?php echo esc_html($subtitle); ?></p><?php endif; ?>

                <?php if($method == 'yesno' || $method == 'both'): ?>
                    <div class="avp-btn-group">
                        <button id="avp-yes" class="avp-btn avp-btn-primary">
                            <span><?php echo esc_html($enter_text); ?></span>
                        </button>
                        <button id="avp-no" class="avp-btn avp-btn-outline">
                            <span><?php echo esc_html($exit_text); ?></span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if($method == 'both'): ?>
                    <div class="avp-divider">
                        <span><?php esc_html_e('OR', 'advanced-age-verification-popup'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if($method == 'dob' || $method == 'both'): ?>
                    <div class="avp-dob-wrapper">
                        <div class="avp-input-group">
                            <svg class="avp-calendar-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <input type="text" id="avp-dob" class="avp-input" placeholder="<?php esc_attr_e('Select your Date of Birth', 'advanced-age-verification-popup'); ?>" readonly />
                        </div>
                        <button id="avp-verify" class="avp-btn avp-btn-primary avp-btn-block">
                            <span><?php esc_html_e('Verify Age', 'advanced-age-verification-popup'); ?></span>
                        </button>
                        <div id="avp-error" class="avp-error-message"></div>
                    </div>
                <?php endif; ?>

                <?php if($show_remember): ?>
                    <label class="avp-remember-wrapper">
                        <input type="checkbox" id="avp-remember-me" checked />
                        <?php esc_html_e('Remember me for 30 days', 'advanced-age-verification-popup'); ?>
                    </label>
                <?php endif; ?>

                <?php if ($warning): ?>
                    <p class="avp-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        <?php echo esc_html($warning); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

// Admin Menu
add_action('admin_menu', 'avp_create_menu');
function avp_create_menu() {
    add_menu_page(__('Age Verification', 'advanced-age-verification-popup'), __('Age Verification', 'advanced-age-verification-popup'), 'manage_options', 'age-verification', 'avp_settings_page', 'dashicons-shield-alt');
    
    if ( ! function_exists( 'avp_pro_init' ) ) {
        add_submenu_page(
            'age-verification',
            __('Upgrade to Pro', 'advanced-age-verification-popup'),
            '<span style="color:#8b5cf6; font-weight:bold;">' . __('Get Pro 🚀', 'advanced-age-verification-popup') . '</span>',
            'manage_options',
            'avp-pro-landing',
            'avp_pro_landing_page_html'
        );
    }
}

// Add Action Links (Under plugin name)
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'avp_plugin_action_links' );
function avp_plugin_action_links( $links ) {
    $settings_url = admin_url( 'admin.php?page=age-verification' );
    $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'advanced-age-verification-popup' ) . '</a>';
    array_unshift( $links, $settings_link );

    if ( ! function_exists( 'avp_pro_init' ) ) {
        $upgrade_url = admin_url( 'admin.php?page=avp-pro-landing' );
        $upgrade_link = '<a href="' . esc_url( $upgrade_url ) . '" style="color: #8b5cf6; font-weight: 700;">' . esc_html__( 'Upgrade to Pro 🚀', 'advanced-age-verification-popup' ) . '</a>';
        array_unshift( $links, $upgrade_link );
    }

    return $links;
}

// Add Row Meta Links (Next to "By Yeasin | View details")
add_filter( 'plugin_row_meta', 'avp_plugin_row_meta', 10, 2 );
function avp_plugin_row_meta( $links, $file ) {
    if ( plugin_basename( __FILE__ ) === $file ) {
        $site_link = '<a href="https://yeasinwp.com/plugin/advanced-age-verification-popup" target="_blank" aria-label="' . esc_attr__( 'Visit plugin site', 'advanced-age-verification-popup' ) . '">' . esc_html__( 'Visit plugin site', 'advanced-age-verification-popup' ) . '</a>';
        
        // Add Documentation Link
        $docs_link = '<a href="https://yeasinwp.com/docs/advanced-age-verification-popup/Introduction-Installation" target="_blank" aria-label="' . esc_attr__( 'View Documentation', 'advanced-age-verification-popup' ) . '">' . esc_html__( 'Documentation', 'advanced-age-verification-popup' ) . '</a>';
        
        $links[] = $site_link;
        $links[] = $docs_link;
    }
    return $links;
}

// Settings Page
function avp_settings_page() { 
    $logo = get_option('avp_logo', '');
    $title = get_option('avp_title', __('Please verify your age', 'advanced-age-verification-popup'));
    $subtitle = get_option('avp_subtitle', __('You must be of legal age to enter this site.', 'advanced-age-verification-popup'));
    $warning = get_option('avp_warning_text', __('WARNING: This website contains age-restricted content.', 'advanced-age-verification-popup'));
    $enter_text = get_option('avp_enter_text', __('I am 18 or older', 'advanced-age-verification-popup'));
    $exit_text = get_option('avp_exit_text', __('I am under 18', 'advanced-age-verification-popup'));
    $redirect_url = get_option('avp_redirect_url', 'https://google.com');
    $cookie_duration = get_option('avp_cookie_duration', 30);
    $method = get_option('avp_verification_method', 'yesno');
    $min_age = get_option('avp_min_age', 18);
    $bypass_logged_in = get_option('avp_bypass_logged_in', '1');
    $bypass_crawlers = get_option('avp_bypass_crawlers', '1');
    $show_remember_me = get_option('avp_show_remember_me', '1');
    
    // Style settings
    $bg_color = get_option('avp_color_popup_bg', '#1a1b20');
    $primary_color = get_option('avp_color_primary', '#10b981');
    $text_color = get_option('avp_color_text', '#ffffff');
    $muted_color = get_option('avp_color_text_muted', '#9ca3af');
    ?>
    <style>
        .avp-admin-wrap { display: flex; flex-wrap: wrap; gap: 24px; margin-top: 15px; }
        .avp-admin-main { flex: 1; min-width: 0; background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
        .avp-admin-sidebar { width: 300px; flex-shrink: 0; }
        .avp-tab-content { display: none; margin-top: 20px; }
        .avp-tab-content.active { display: block; }
        .avp-donate-box { background: #fff; border: 1px solid #ccd0d4; padding: 24px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,.05); border-radius: 4px; }
        .avp-donate-box h3 { margin-top: 0; font-size: 18px; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .avp-donate-box p { color: #646970; font-size: 14px; margin-bottom: 20px; }
        .avp-donate-box .dashicons-heart { color: #d63638; }
        .avp-btn-donate { display: inline-block; background: #007cba; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-weight: 600; transition: background 0.2s; }
        .avp-btn-donate:hover { background: #006ba1; color: #fff; }
        
        .avp-review-box { background: #fff; border: 1px solid #ccd0d4; padding: 24px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,.05); border-radius: 4px; margin-top: 24px; }
        .avp-review-box h3 { margin-top: 0; font-size: 18px; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .avp-review-box p { color: #646970; font-size: 14px; margin-bottom: 20px; line-height: 1.5; }
        .avp-review-box .dashicons-star-filled { color: #f59e0b; }
        .avp-btn-review { display: inline-block; background: #f59e0b; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-weight: 600; transition: background 0.2s; }
        .avp-btn-review:hover { background: #d97706; color: #fff; }
        
        .avp-pro-badge { background: #8b5cf6; color: #fff; font-size: 10px; padding: 2px 6px; border-radius: 4px; margin-left: 5px; vertical-align: middle; }
    </style>

    <div class="wrap">
        <h1><?php esc_html_e('Advanced Age Verification Settings', 'advanced-age-verification-popup'); ?></h1>
        
        <div class="avp-admin-wrap">
            <div class="avp-admin-main">
                <h2 class="nav-tab-wrapper" id="avp-tabs">
                    <?php $is_pro_active = function_exists( 'avp_pro_init' ); ?>
                    
                    <a href="#tab-general" class="nav-tab nav-tab-active"><?php esc_html_e('General', 'advanced-age-verification-popup'); ?></a>
                    
                    <?php if ( ! $is_pro_active ) : ?>
                        <a href="#tab-appearance" class="nav-tab"><?php esc_html_e('Text & Images', 'advanced-age-verification-popup'); ?></a>
                        <a href="#tab-styling" class="nav-tab"><?php esc_html_e('Colors & Styling', 'advanced-age-verification-popup'); ?></a>
                        <a href="#tab-advanced" class="nav-tab"><?php esc_html_e('Advanced', 'advanced-age-verification-popup'); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=avp-pro-landing' ) ); ?>" class="nav-tab avp-external-link" style="color: #8b5cf6; font-weight: bold;"><?php esc_html_e('Get Pro 🚀', 'advanced-age-verification-popup'); ?></a>
                    <?php endif; ?>

                    <?php do_action('avp_admin_tabs'); ?>
                </h2>

                <form method="post" action="options.php">
                    <?php settings_fields('avp-settings'); do_settings_sections('avp-settings'); ?>
                    
                    <div id="tab-general" class="avp-tab-content active">
                        <table class="form-table">
                            <tr valign="top">
                                <th scope="row"><?php esc_html_e( 'Verification Method', 'advanced-age-verification-popup' ); ?></th>
                                <td>
                                    <select name="avp_verification_method" id="avp_verification_method">
                                        <option value="yesno" <?php selected( get_option('avp_verification_method'), 'yesno' ); ?>><?php esc_html_e( 'Yes / No Buttons', 'advanced-age-verification-popup' ); ?></option>
                                        <option value="dob" <?php selected( get_option('avp_verification_method'), 'dob' ); ?>><?php esc_html_e( 'Date of Birth (Calendar)', 'advanced-age-verification-popup' ); ?></option>
                                        <option value="face_id" <?php selected( get_option('avp_verification_method'), 'face_id' ); ?>><?php esc_html_e( 'Manual ID Document Upload (Pro)', 'advanced-age-verification-popup' ); ?></option>
                                    </select>
                                </td>
                            </tr>

                            <?php if ( $is_pro_active ) : ?>
                            <tr valign="top" id="avp_dob_face_row" style="display: none;">
                                <th scope="row"><?php esc_html_e( 'Identity Document Verification', 'advanced-age-verification-popup' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="avp_dob_face_verify" id="avp_dob_face_verify" value="1" <?php checked( get_option('avp_dob_face_verify'), '1' ); ?> />
                                        <?php esc_html_e( 'Require users to upload an ID document to verify their Date of Birth (Pro)', 'advanced-age-verification-popup' ); ?>
                                    </label>
                                    <p class="description">If checked, users will enter their DOB and then securely upload an ID to prove it matches.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                            
                            <tr>
                                <th><?php esc_html_e('Minimum Age Requirement', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="number" name="avp_min_age" value="<?php echo esc_attr($min_age); ?>" class="small-text" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Redirect URL', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <input type="url" name="avp_redirect_url" value="<?php echo esc_attr($redirect_url); ?>" class="regular-text" />
                                    <p class="description"><?php esc_html_e('Where to send users who fail the age check.', 'advanced-age-verification-popup'); ?></p>
                                </td>
                            </tr>
                        </table>

                        <?php if ( $is_pro_active ) : ?>
                            <hr style="margin: 40px 0 20px 0; border: 0; border-top: 1px solid #ccc;">
                            <h2><?php esc_html_e( 'Text & Images', 'advanced-age-verification-popup' ); ?></h2>
                        <?php else : ?>
                    </div> 
                    <div id="tab-appearance" class="avp-tab-content">
                        <?php endif; ?>

                        <table class="form-table">
                            <tr>
                                <th><?php esc_html_e('Logo Image', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <input type="hidden" id="avp_logo_url" name="avp_logo" value="<?php echo esc_attr($logo); ?>" />
                                    <div id="avp_logo_preview_container" style="margin-bottom: 10px; <?php echo $logo ? '' : 'display: none;'; ?>">
                                        <img src="<?php echo esc_url($logo); ?>" id="avp_logo_preview" style="max-width: 200px; max-height: 100px; border: 1px solid #ccc; padding: 5px; background: #fff; border-radius: 4px;" />
                                    </div>
                                    <button type="button" class="button button-secondary" id="avp_upload_logo_btn"><?php esc_html_e('Choose Image', 'advanced-age-verification-popup'); ?></button>
                                    <button type="button" class="button button-link" id="avp_clear_logo_btn" style="color: #a00; <?php echo $logo ? '' : 'display: none;'; ?>"><?php esc_html_e('Remove Image', 'advanced-age-verification-popup'); ?></button>
                                </td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Title Text', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_title" value="<?php echo esc_attr($title); ?>" class="regular-text" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Subtitle Text', 'advanced-age-verification-popup'); ?></th>
                                <td><textarea name="avp_subtitle" class="large-text" rows="2"><?php echo esc_textarea($subtitle); ?></textarea></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Enter Button Text', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_enter_text" value="<?php echo esc_attr($enter_text); ?>" class="regular-text" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Exit Button Text', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_exit_text" value="<?php echo esc_attr($exit_text); ?>" class="regular-text" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Footer Warning Text', 'advanced-age-verification-popup'); ?></th>
                                <td><textarea name="avp_warning_text" class="large-text" rows="2"><?php echo esc_textarea($warning); ?></textarea></td>
                            </tr>
                        </table>

                        <?php if ( $is_pro_active ) : ?>
                            <hr style="margin: 40px 0 20px 0; border: 0; border-top: 1px solid #ccc;">
                            <h2><?php esc_html_e( 'Colors & Styling', 'advanced-age-verification-popup' ); ?></h2>
                        <?php else : ?>
                    </div> 
                    <div id="tab-styling" class="avp-tab-content">
                        <?php endif; ?>

                        <p class="description" style="margin-bottom: 15px; font-size: 14px;">
                            <?php esc_html_e('Customize the colors of the popup to perfectly match your theme.', 'advanced-age-verification-popup'); ?>
                        </p>
                        <table class="form-table">
                            <tr>
                                <th><?php esc_html_e('Popup Background Color', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_color_popup_bg" value="<?php echo esc_attr($bg_color); ?>" class="avp-color-picker" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Primary Button Color', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <input type="text" name="avp_color_primary" value="<?php echo esc_attr($primary_color); ?>" class="avp-color-picker" />
                                    <p class="description"><?php esc_html_e('Used for the "Yes" and "Verify" buttons.', 'advanced-age-verification-popup'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Main Text Color', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_color_text" value="<?php echo esc_attr($text_color); ?>" class="avp-color-picker" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Subtitle & Muted Text Color', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="text" name="avp_color_text_muted" value="<?php echo esc_attr($muted_color); ?>" class="avp-color-picker" /></td>
                            </tr>
                        </table>

                        <?php if ( $is_pro_active ) : ?>
                            <hr style="margin: 40px 0 20px 0; border: 0; border-top: 1px solid #ccc;">
                            <h2><?php esc_html_e( 'Advanced / Tools', 'advanced-age-verification-popup' ); ?></h2>
                        <?php else : ?>
                    </div> 
                    <div id="tab-advanced" class="avp-tab-content">
                        <?php endif; ?>

                        <table class="form-table">
                            <tr>
                                <th><?php esc_html_e('Cookie Duration (days)', 'advanced-age-verification-popup'); ?></th>
                                <td><input type="number" name="avp_cookie_duration" value="<?php echo esc_attr($cookie_duration); ?>" class="small-text" /></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Show "Remember Me"', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="avp_show_remember_me" value="1" <?php checked($show_remember_me, '1'); ?> />
                                        <?php esc_html_e('Allow users to opt-in or out of long-term cookies.', 'advanced-age-verification-popup'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Bypass for Logged-in Users', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="avp_bypass_logged_in" value="1" <?php checked($bypass_logged_in, '1'); ?> />
                                        <?php esc_html_e('Hide popup for logged-in administrators and users.', 'advanced-age-verification-popup'); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('SEO Crawler Friendly', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="avp_bypass_crawlers" value="1" <?php checked($bypass_crawlers, '1'); ?> />
                                        <?php esc_html_e('Hide popup for Googlebot, Bing, etc. so it does not hurt your SEO ranking.', 'advanced-age-verification-popup'); ?>
                                    </label>
                                </td>
                            </tr>
                        </table>
                        
                    </div> 
                    
                    <?php do_action('avp_admin_tab_content'); ?>

                    <?php submit_button(); ?>
                </form>
            </div>
            
            <div class="avp-admin-sidebar">
                <div class="avp-donate-box">
                    <h3><span class="dashicons dashicons-heart"></span> Support the Plugin</h3>
                    <p>If you find this plugin helpful for your business, consider buying the developer a coffee! Your support helps keep this plugin free and actively maintained.</p>
                    <a href="https://wise.com/pay/me/yeasinm6" target="_blank" class="avp-btn-donate">Donate to Author</a>
                </div>

                <div class="avp-review-box">
                    <h3><span class="dashicons dashicons-star-filled"></span> Enjoying the Plugin?</h3>
                    <p>Unlike your visitors, we don't need a birth certificate—just some love! If this plugin saved your site from a headache, please leave us a review. It fuels the developer's caffeine addiction!</p>
                    <a href="https://wordpress.org/support/plugin/advanced-age-verification-popup/reviews/#new-post" target="_blank" class="avp-btn-review">Rate Us on WP.org ⭐</a>
                </div>
            </div>
        </div>
    </div>

<script type="text/javascript">
    jQuery(document).ready(function($){
        
        var isProActive = <?php echo function_exists( 'avp_pro_init' ) ? 'true' : 'false'; ?>;
        var proLandingUrl = '<?php echo esc_url( admin_url( 'admin.php?page=avp-pro-landing' ) ); ?>';

        function activateTab(target) {
            if (!target || !$(target).length) return;

            $('#avp-tabs a').removeClass('nav-tab-active');
            $('#avp-tabs a[href="' + target + '"]').addClass('nav-tab-active');
            $('.avp-tab-content').removeClass('active');
            $(target).addClass('active');

            localStorage.setItem('avp_active_tab', target);
            if (history.pushState) {
                history.pushState(null, null, target);
            } else {
                location.hash = target;
            }

            $('input[name="_wp_http_referer"]').each(function() {
                var cleanUrl = $(this).val().split('#')[0];
                $(this).val(cleanUrl + target);
            });
        }

        $('#avp-tabs a').on('click', function(e) {
            if ( $(this).hasClass('avp-external-link') ) return;
            e.preventDefault();
            var target = $(this).attr('href');
            activateTab(target);
        });

        var currentHash = window.location.hash;
        var savedTab = localStorage.getItem('avp_active_tab');

        if (currentHash && $(currentHash).length) {
            activateTab(currentHash);
        } else if (savedTab && $(savedTab).length) {
            activateTab(savedTab);
        }

        function toggleBiometricUI() {
            var method = $('#avp_verification_method').val();
            var dobFaceChecked = $('#avp_dob_face_verify').length ? $('#avp_dob_face_verify').is(':checked') : false;
            
            if (method === 'face_id' && !isProActive) {
                window.location.href = proLandingUrl;
                return;
            }

            if (method === 'dob' && isProActive) {
                $('#avp_dob_face_row').fadeIn(200);
            } else if ($('#avp_dob_face_row').length) {
                $('#avp_dob_face_row').hide();
            }
        }

        $('#avp_verification_method, #avp_dob_face_verify').on('change', toggleBiometricUI);
        toggleBiometricUI();

        if (typeof $.fn.wpColorPicker === 'function') {
            $('.avp-color-picker').wpColorPicker();
        }

        var mediaUploader;
        $('#avp_upload_logo_btn').click(function(e) {
            e.preventDefault();
            if (mediaUploader) { mediaUploader.open(); return; }
            mediaUploader = wp.media.frames.file_frame = wp.media({
                title: '<?php esc_html_e('Choose Logo', 'advanced-age-verification-popup'); ?>',
                button: { text: '<?php esc_html_e('Choose Logo', 'advanced-age-verification-popup'); ?>' },
                multiple: false
            });
            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                $('#avp_logo_url').val(attachment.url);
                $('#avp_logo_preview').attr('src', attachment.url);
                $('#avp_logo_preview_container').show();
                $('#avp_clear_logo_btn').show();
            });
            mediaUploader.open();
        });

        $('#avp_clear_logo_btn').click(function(e){
            e.preventDefault();
            $('#avp_logo_url').val('');
            $('#avp_logo_preview_container').hide();
            $(this).hide();
        });
    });
</script>    
    
<?php }

add_action('admin_init', 'avp_register_settings');
function avp_register_settings() {
    register_setting('avp-settings', 'avp_logo', 'esc_url_raw');
    register_setting('avp-settings', 'avp_title', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_subtitle', 'sanitize_textarea_field');
    register_setting('avp-settings', 'avp_warning_text', 'sanitize_textarea_field');
    register_setting('avp-settings', 'avp_enter_text', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_exit_text', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_redirect_url', 'esc_url_raw');
    register_setting('avp-settings', 'avp_cookie_duration', 'absint');
    register_setting('avp-settings', 'avp_verification_method', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_min_age', 'absint');
    register_setting('avp-settings', 'avp_bypass_logged_in', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_bypass_crawlers', 'sanitize_text_field');
    register_setting('avp-settings', 'avp_show_remember_me', 'sanitize_text_field');
    
    register_setting('avp-settings', 'avp_color_popup_bg', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_primary', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_text', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_text_muted', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_dob_face_verify', 'sanitize_text_field');
}

// Render the Pro Landing Page
function avp_pro_landing_page_html() {
    ?>
    <style>
        /* 🛑 FORCE HIDE ALL ADMIN NOTICES & WARNINGS ON THIS PAGE 🛑 */
        .notice, .updated, .error, .update-nag, .is-dismissible { display: none !important; }
        #wpbody-content > .notice { display: none !important; }

        .avp-pro-landing { max-width: 1100px; margin: 20px auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; color: #1d2327; }
        .avp-pro-hero { background: linear-gradient(135deg, #1e1e2f 0%, #2a2a40 100%); color: #fff; padding: 60px 40px; border-radius: 12px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.15); margin-bottom: 40px; position: relative; overflow: hidden; }
        .avp-pro-hero::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(139, 92, 246, 0.15) 0%, transparent 60%); }
        .avp-pro-hero h1 { color: #fff; font-size: 36px; font-weight: 800; margin: 0 0 15px 0; position: relative; z-index: 1; }
        .avp-pro-hero p { font-size: 18px; color: #a5b4fc; max-width: 700px; margin: 0 auto 30px auto; line-height: 1.6; position: relative; z-index: 1; }
        .avp-pro-btn { display: inline-block; background: #8b5cf6; color: #fff; padding: 15px 35px; font-size: 18px; font-weight: 600; border-radius: 50px; text-decoration: none; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.4); position: relative; z-index: 1; }
        .avp-pro-btn:hover { background: #7c3aed; color: #fff; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(139, 92, 246, 0.6); }
        .avp-features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; margin-bottom: 50px; }
        .avp-feature-card { background: #fff; padding: 30px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px rgba(0,0,0,0.02); transition: transform 0.3s ease; }
        .avp-feature-card:hover { transform: translateY(-5px); box-shadow: 0 12px 20px rgba(0,0,0,0.05); border-color: #c7d2fe; }
        .avp-feature-icon { font-size: 32px; margin-bottom: 15px; display: inline-block; padding: 12px; background: #f3f4f6; border-radius: 12px; }
        .avp-feature-card h3 { font-size: 20px; font-weight: 700; margin: 0 0 10px 0; color: #111827; }
        .avp-feature-card p { margin: 0; color: #4b5563; line-height: 1.5; font-size: 15px; }
        .avp-contact-footer { text-align: center; padding: 40px; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; }
        .avp-contact-footer h2 { margin: 0 0 10px 0; font-size: 24px; color: #111827; }
        .avp-contact-footer p { color: #6b7280; margin-bottom: 25px; }
    </style>

    <div class="wrap">
        <div class="avp-pro-landing">
            
            <div class="avp-pro-hero">
                <h1>Take Your Store to the Next Level</h1>
                <p>Unlock Manual KYC Identity Reviews, Strict Anti-Bypass Lockouts, Frictionless Inline WooCommerce Checkout, and premium aesthetic templates.</p>
                <a href="https://yeasinwp.com/contact-us/" target="_blank" class="avp-pro-btn">Contact Author for Pro Version</a>
            </div>

            <div class="avp-features-grid">
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🪪</div>
                    <h3>Manual Identity Verification (KYC)</h3>
                    <p>Require visitors to upload government IDs, passports, or driver's licenses. Review submissions with backend Lightbox modals and approve via 1-click Magic Links.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🔒</div>
                    <h3>Strict Anti-Bypass Lockout</h3>
                    <p>Stop teenagers from refreshing the page to fake their age. Failed age checks instantly drop a 24-hour cookie and IP-based lockout to physically block underage users.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🛒</div>
                    <h3>Inline WooCommerce Checkout</h3>
                    <p>Hate homepage popups? Embed the age verification directly into your WooCommerce checkout page. Customers browse freely, but the payment form remains completely locked.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🛡️</div>
                    <h3>Secure Vault & Watermarks</h3>
                    <p>Automatically stamp uploaded IDs with your site name and date to prevent reuse. Documents are safely moved to a hidden, .htaccess-protected vault for compliance.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🌍</div>
                    <h3>Geo-Location & Targeting</h3>
                    <p>Set different age limits per country (e.g., US:21, UK:18). Instantly block access from strict states or entire countries to protect your business legally.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">⚖️</div>
                    <h3>Legal Audit Logging</h3>
                    <p>Protect your business. Log the IP, country, and timestamp of every verified visitor securely to a CSV-exportable database.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🎨</div>
                    <h3>Premium Aesthetics</h3>
                    <p>Unlock 1-click industry templates (Vape, Wine, CBD), custom Google Fonts, background images, and loopable MP4 video backgrounds.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">📈</div>
                    <h3>Analytics & Tracking</h3>
                    <p>Visualize your popup drop-off rate with an interactive chart. Automatically send 'Age Gate Passed' events to GA4 and Meta Pixel.</p>
                </div>
                <div class="avp-feature-card">
                    <div class="avp-feature-icon">🛠️</div>
                    <h3>Developer & Agency Tools</h3>
                    <p>Export your perfect setup as a JSON file and deploy it across client sites. Change cookie prefixes to bypass strict server caching.</p>
                </div>
            </div>

            <div class="avp-contact-footer">
                <h2>Ready to unlock these features?</h2>
                <p>The Pro version is currently available directly from the developer.</p>
                <a href="https://yeasinwp.com/contact-us/" target="_blank" class="avp-pro-btn" style="background: #111827; box-shadow: none;">Contact to Purchase Pro</a>
            </div>

        </div>
    </div>
    <?php
}

add_action('admin_notices', 'avp_pro_upsell_admin_notice');
function avp_pro_upsell_admin_notice() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( function_exists( 'avp_pro_init' ) ) return;

    $screen = get_current_screen();
    if ( $screen && ! in_array( $screen->id, array( 'dashboard', 'plugins', 'toplevel_page_age-verification' ) ) ) {
        return;
    }

    $user_id = get_current_user_id();
    if ( get_user_meta( $user_id, 'avp_pro_notice_dismissed', true ) ) return;
    $snooze_time = get_user_meta( $user_id, 'avp_pro_notice_dismissed_until', true );
    if ( $snooze_time && time() < $snooze_time ) return;

    $landing_url = esc_url( admin_url( 'admin.php?page=avp-pro-landing' ) );
    $nonce = wp_create_nonce( 'avp_dismiss_notice' );
    ?>
    <div class="notice is-dismissible avp-pro-notice" style="display:flex; align-items:center; border-left: 4px solid #8b5cf6; padding: 15px 15px 15px 0; margin-top: 15px; background: #fff; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
        <div style="background: #8b5cf6; border-radius: 8px; padding: 12px; display:flex; align-items:center; justify-content:center; margin: 0 20px;">
            <span class="dashicons dashicons-shield" style="color:#fff; font-size: 32px; width: 32px; height: 32px;"></span>
        </div>
        <div style="flex-grow: 1;">
            <p style="margin: 0; font-size: 16px; color: #111827;"><strong>Secure your site completely with <span style="color: #8b5cf6;">Age Verification Pro.</span></strong></p>
            <p style="margin: 5px 0 0; color: #4b5563; font-size: 14px;">Unlock strict Geo-Location targeting, Manual KYC ID Document Reviews, and product-specific WooCommerce age gates.</p>
        </div>
        <div style="display: flex; align-items: center; gap: 15px; margin-left: 20px; padding-right: 20px;">
            <a href="<?php echo $landing_url; ?>" class="button button-primary" style="background: #8b5cf6; border-color: #7c3aed; padding: 4px 16px;">Upgrade to Pro</a>
            <a href="#" class="avp-remind-later" style="text-decoration: none; color: #8b5cf6; font-size: 13px;">Remind me later</a>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        function dismissAvpNotice(remindLater) {
            $.post(ajaxurl, {
                action: 'avp_dismiss_pro_notice',
                nonce: '<?php echo $nonce; ?>',
                remind_later: remindLater ? '1' : '0'
            });
            $('.avp-pro-notice').fadeOut(300);
        }
        $('.avp-pro-notice').on('click', '.notice-dismiss', function() { dismissAvpNotice(false); });
        $('.avp-remind-later').on('click', function(e) { e.preventDefault(); dismissAvpNotice(true); });
    });
    </script>
    <?php
}

add_action( 'wp_ajax_avp_dismiss_pro_notice', 'avp_handle_dismiss_pro_notice' );
function avp_handle_dismiss_pro_notice() {
    check_ajax_referer( 'avp_dismiss_notice', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
    $user_id = get_current_user_id();
    if ( isset( $_POST['remind_later'] ) && $_POST['remind_later'] === '1' ) {
        update_user_meta( $user_id, 'avp_pro_notice_dismissed_until', time() + ( 7 * DAY_IN_SECONDS ) );
    } else {
        update_user_meta( $user_id, 'avp_pro_notice_dismissed', '1' );
    }
    wp_send_json_success();
}