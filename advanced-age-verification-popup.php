<?php
/*
Plugin Name: Advanced Age Verification Popup
Plugin URI: https://wordpress.org/plugins/advanced-age-verification-popup/
Description: Adds an age verification popup for WooCommerce or adult sites with Yes/No and Date of Birth verification.
Version: 1.1.8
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
define( 'AVP_FREE_VERSION', '1.1.8' );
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
    $plugin_version = AVP_FREE_VERSION;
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
        
        /* Fixes the calendar opening behind the overlay */
        .flatpickr-calendar { z-index: 2147483647 !important; } 
    ";
    wp_add_inline_style('avp-style', $custom_css);
}


add_action('admin_enqueue_scripts', 'avp_admin_scripts');
function avp_admin_scripts($hook) {
    if ($hook != 'toplevel_page_age-verification') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    // NEW: Enqueue custom AJAX scripts and styles
    wp_enqueue_style('avp-admin-ajax', plugin_dir_url(__FILE__) . 'assets/css/admin-ajax.css', array(), AVP_FREE_VERSION);
    wp_enqueue_script('avp-admin-ajax', plugin_dir_url(__FILE__) . 'assets/js/admin-ajax.js', array('jquery'), AVP_FREE_VERSION, true);
    
    // Pass AJAX URL and Nonce to JavaScript
    wp_localize_script('avp-admin-ajax', 'avpAjaxData', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('avp_save_settings_nonce')
    ));
}

// Add Popup HTML
add_action('wp_footer', 'avp_add_popup');
function avp_add_popup() {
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
    <script>
            jQuery(document).ready(function($) {
                var $overlay = $('#avp-overlay');
                
                // Only lock if the popup is actually present and visible on load
                if ($overlay.length > 0 && $overlay.css('display') !== 'none') {
                    $('html, body').css({ 'overflow': 'hidden', 'height': '100vh' });
                    
                    // Bulletproof check to release the scroll lock
                    var avpScrollUnlocker = setInterval(function() {
                        // Check if it's hidden by display, opacity, or a hidden class
                        if (!$overlay.is(':visible') || $overlay.css('opacity') < 0.1 || $overlay.hasClass('avp-hidden')) {
                            $('html, body').css({ 'overflow': '', 'height': '' });
                            clearInterval(avpScrollUnlocker);
                        }
                    }, 100);
                }
            });
        </script>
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

// 1. Update Action Links
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'avp_plugin_action_links' );
function avp_plugin_action_links( $links ) {
    $settings_url = admin_url( 'admin.php?page=age-verification' );
    $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'advanced-age-verification-popup' ) . '</a>';
    array_unshift( $links, $settings_link );

    if ( ! function_exists( 'avp_pro_init' ) ) {
        // UPDATED: URL and target="_blank"
        $upgrade_link = '<a href="https://yeasinwp.com/plugin/advanced-age-verification-pro" target="_blank" style="color: #8b5cf6; font-weight: 700;">' . esc_html__( 'Upgrade to Pro 🚀', 'advanced-age-verification-popup' ) . '</a>';
        array_unshift( $links, $upgrade_link );
    }

    return $links;
}

// 2. Update Row Meta
add_filter( 'plugin_row_meta', 'avp_plugin_row_meta', 10, 2 );
function avp_plugin_row_meta( $links, $file ) {
    if ( plugin_basename( __FILE__ ) === $file ) {
        // UPDATED: URL
        $site_link = '<a href="https://yeasinwp.com/plugin/advanced-age-verification-pro" target="_blank" aria-label="' . esc_attr__( 'Visit plugin site', 'advanced-age-verification-popup' ) . '">' . esc_html__( 'Visit plugin site', 'advanced-age-verification-popup' ) . '</a>';
        $docs_link = '<a href="https://yeasinwp.com/docs/advanced-age-verification-popup/Introduction-Installation" target="_blank" aria-label="' . esc_attr__( 'View Documentation', 'advanced-age-verification-popup' ) . '">' . esc_html__( 'Documentation', 'advanced-age-verification-popup' ) . '</a>';
        
        $links[] = $site_link;
        $links[] = $docs_link;
    }
    return $links;
}

// Modern Full-Width SaaS Settings Page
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

// NEW: Prevent redirect lockout if a user deactivates Pro while a Pro feature is saved
if ( ! function_exists( 'avp_pro_init' ) && $method === 'face_id' ) {
    $method = 'yesno'; 
}
    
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
        /* Modern Admin Dashboard Styling */
        .avp-dashboard-container { max-width: 100%; padding-right: 20px; margin: 20px 0 0 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; color: #0f172a; }
        
        /* Header Banner */
        .avp-admin-header { display: flex; align-items: center; justify-content: space-between; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px 32px; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); }
        .avp-admin-brand { display: flex; align-items: center; gap: 16px; }
        .avp-brand-icon { width: 48px; height: 48px; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25); }
        .avp-brand-title { margin: 0; font-size: 22px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px; }
        .avp-brand-subtitle { margin: 4px 0 0 0; font-size: 14px; color: #64748b; }
        .avp-badge-free { background: #e0e7ff; color: #4338ca; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .avp-header-actions { display: flex; align-items: center; gap: 12px; }
        .avp-header-link { color: #64748b; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; transition: all 0.2s ease; }
        .avp-header-link:hover { color: #4f46e5; border-color: #c7d2fe; background: #f8fafc; }
        
        /* Dashboard Grid Layout */
        .avp-admin-wrap { display: flex; flex-wrap: wrap; gap: 28px; align-items: flex-start; }
        .avp-admin-main { flex: 1; min-width: 0; }
        .avp-admin-sidebar { width: 340px; flex-shrink: 0; }
        
        /* Segmented Pill Navigation Tabs */
        .avp-segmented-nav { display: inline-flex; gap: 6px; background: #f1f5f9; padding: 6px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 30px; }
        .avp-segmented-nav .nav-tab { border: none !important; background: transparent !important; color: #64748b !important; font-size: 15px !important; font-weight: 600 !important; padding: 10px 22px !important; border-radius: 8px !important; margin: 0 !important; transition: all 0.2s ease !important; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .avp-segmented-nav .nav-tab:hover { color: #0f172a !important; background: rgba(255,255,255,0.6) !important; }
        .avp-segmented-nav .nav-tab-active { background: #ffffff !important; color: #4f46e5 !important; box-shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.04) !important; }
        .avp-segmented-nav .nav-tab-pro { color: #8b5cf6 !important; font-weight: 700 !important; }
        .avp-segmented-nav .nav-tab-pro:hover { color: #7c3aed !important; }

        /* Modern Cards */
        .avp-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .avp-card-header { margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9; }
        .avp-card-title { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; display: flex; align-items: center; gap: 8px; }
        .avp-card-desc { font-size: 14px; color: #64748b; margin: 0; line-height: 1.5; }
        
        /* Modern Form Elements */
        .avp-field-group { margin-bottom: 26px; }
        .avp-field-group:last-child { margin-bottom: 0; }
        .avp-field-label { display: block; font-weight: 600; font-size: 14px; color: #334155; margin-bottom: 10px; }
        .avp-field-desc { font-size: 13px; color: #64748b; margin-top: 8px; line-height: 1.5; }
        
        .avp-input-text, .avp-select, .avp-textarea { width: 100%; max-width: 800px; padding: 12px 16px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px; color: #0f172a; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.02); transition: all 0.2s ease; outline: none; }
        .avp-input-text:focus, .avp-select:focus, .avp-textarea:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15); }
        .avp-input-small { max-width: 150px; }
        
        /* Custom iOS/Tailwind Toggle Switch */
        .avp-toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 18px 0; border-bottom: 1px solid #f8fafc; }
        .avp-toggle-row:last-child { border-bottom: none; padding-bottom: 0; }
        .avp-toggle-info { padding-right: 24px; }
        .avp-toggle-title { font-weight: 600; font-size: 15px; color: #1e293b; margin: 0 0 4px 0; }
        .avp-toggle-desc { font-size: 13px; color: #64748b; margin: 0; line-height: 1.5; }
        
        .avp-switch { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
        .avp-switch input { opacity: 0; width: 0; height: 0; }
        .avp-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s cubic-bezier(0.4, 0, 0.2, 1); border-radius: 34px; }
        .avp-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .3s cubic-bezier(0.4, 0, 0.2, 1); border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,0.15); }
        .avp-switch input:checked + .avp-slider { background-color: #10b981; }
        .avp-switch input:checked + .avp-slider:before { transform: translateX(20px); }

        /* Media Upload Card */
        .avp-logo-upload-card { display: flex; align-items: center; gap: 24px; padding: 20px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; max-width: 800px; }
        .avp-logo-preview-box { width: 120px; height: 90px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; padding: 8px; }
        .avp-logo-preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }

        /* Color Picker Custom Wrapper */
        .avp-color-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
        .avp-color-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; }
        .avp-color-card label { display: block; font-weight: 600; font-size: 14px; color: #1e293b; margin-bottom: 12px; }

        /* CTA Save Button */
        .avp-save-btn-wrap { margin-top: 10px; }
        .avp-btn-save { background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important; border: none !important; color: #fff !important; font-size: 15px !important; font-weight: 600 !important; padding: 12px 32px !important; border-radius: 8px !important; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25) !important; cursor: pointer; transition: all 0.2s ease !important; height: auto !important; }
        .avp-btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(99, 102, 241, 0.35) !important; }

        /* Sidebar Styling */
        .avp-sidebar-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 26px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); text-align: center; }
        .avp-sidebar-card h3 { margin: 0 0 10px 0; font-size: 18px; font-weight: 700; color: #0f172a; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .avp-sidebar-card p { font-size: 14px; color: #64748b; margin: 0 0 20px 0; line-height: 1.6; }
        
        .avp-btn-sidebar { display: block; width: 100%; text-decoration: none; padding: 12px 18px; border-radius: 8px; font-weight: 600; font-size: 14px; box-sizing: border-box; transition: all 0.2s ease; }
        .avp-btn-donate { background: #0284c7; color: #fff; }
        .avp-btn-donate:hover { background: #0369a1; color: #fff; }
        .avp-btn-review { background: #f59e0b; color: #fff; }
        .avp-btn-review:hover { background: #d97706; color: #fff; }

        .avp-tab-content { display: none; }
        .avp-tab-content.active { display: block; }
    </style>

    <div class="wrap avp-dashboard-container">
        
        <!-- Header Banner -->
        <div class="avp-admin-header">
            <div class="avp-admin-brand">
                <div class="avp-brand-icon">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </div>
                <div>
                    <h1 class="avp-brand-title">Advanced Age Verification <span class="avp-badge-free">Free v<?php echo esc_html( AVP_FREE_VERSION ); ?></span></h1>
                    <p class="avp-brand-subtitle">Configure compliance settings, verification rules, and visual aesthetics.</p>
                </div>
            </div>
            <div class="avp-header-actions">
                <a href="https://yeasinwp.com/docs/advanced-age-verification-popup/Introduction-Installation" target="_blank" class="avp-header-link">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    Documentation
                </a>
            </div>
        </div>
        
        <div class="avp-admin-wrap">
            <div class="avp-admin-main">
                
                <!-- Segmented Tabs -->
                <div class="avp-segmented-nav" id="avp-tabs">
                    <?php $is_pro_active = function_exists( 'avp_pro_init' ); ?>
                    
                    <a href="#tab-general" class="nav-tab nav-tab-active"><?php esc_html_e('General', 'advanced-age-verification-popup'); ?></a>
                    
                    <?php if ( ! $is_pro_active ) : ?>
    <a href="#tab-appearance" class="nav-tab"><?php esc_html_e('Text & Images', 'advanced-age-verification-popup'); ?></a>
    <a href="#tab-styling" class="nav-tab"><?php esc_html_e('Colors & Styling', 'advanced-age-verification-popup'); ?></a>
    <a href="#tab-advanced" class="nav-tab"><?php esc_html_e('Advanced', 'advanced-age-verification-popup'); ?></a>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=avp-pro-landing' ) ); ?>" class="nav-tab avp-external-link nav-tab-pro"><?php esc_html_e('Get Pro 🚀', 'advanced-age-verification-popup'); ?></a>
<?php endif; ?>

                    <?php do_action('avp_admin_tabs'); ?>
                </div>

                <form method="post" action="options.php" id="avp-settings-form">
                    <?php settings_fields('avp-settings'); do_settings_sections('avp-settings'); ?>
                    
                    <!-- TAB 1: GENERAL SETTINGS -->
                    <div id="tab-general" class="avp-tab-content active">
                        <div class="avp-card">
                            <div class="avp-card-header">
                                <h3 class="avp-card-title">Verification Engine & Gate Rules</h3>
                                <p class="avp-card-desc">Define how users verify their age and where to send underage visitors.</p>
                            </div>
                            
                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e( 'Verification Method', 'advanced-age-verification-popup' ); ?></label>
                                <select name="avp_verification_method" id="avp_verification_method" class="avp-select">
    <option value="yesno" <?php selected( $method, 'yesno' ); ?>><?php esc_html_e( 'Yes / No Action Buttons', 'advanced-age-verification-popup' ); ?></option>
    <option value="dob" <?php selected( $method, 'dob' ); ?>><?php esc_html_e( 'Date of Birth (Flatpickr Calendar)', 'advanced-age-verification-popup' ); ?></option>
    <option value="face_id" <?php selected( $method, 'face_id' ); ?>><?php esc_html_e( 'Manual ID Document Upload (Pro)', 'advanced-age-verification-popup' ); ?></option>
</select>
                            </div>

                            <?php if ( $is_pro_active ) : ?>
                            <div class="avp-field-group" id="avp_dob_face_row" style="display: none;">
                                <div class="avp-toggle-row">
                                    <div class="avp-toggle-info">
                                        <p class="avp-toggle-title"><?php esc_html_e( 'Require Identity Document Upload', 'advanced-age-verification-popup' ); ?></p>
                                        <p class="avp-toggle-desc">Users must submit an ID document (NID, Passport) matching their entered Date of Birth.</p>
                                    </div>
                                    <label class="avp-switch">
                                        <input type="checkbox" name="avp_dob_face_verify" id="avp_dob_face_verify" value="1" <?php checked( get_option('avp_dob_face_verify'), '1' ); ?> />
                                        <span class="avp-slider"></span>
                                    </label>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Minimum Required Age', 'advanced-age-verification-popup'); ?></label>
                                <input type="number" name="avp_min_age" value="<?php echo esc_attr($min_age); ?>" class="avp-input-text avp-input-small" min="1" max="100" />
                                <p class="avp-field-desc">Default age threshold (e.g., 18 or 21) required to gain access.</p>
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Underage Redirect URL', 'advanced-age-verification-popup'); ?></label>
                                <input type="url" name="avp_redirect_url" value="<?php echo esc_attr($redirect_url); ?>" class="avp-input-text" placeholder="https://google.com" />
                                <p class="avp-field-desc"><?php esc_html_e('Where to send users who fail or reject the age check.', 'advanced-age-verification-popup'); ?></p>
                            </div>
                        </div>

                        <?php if ( $is_pro_active ) : ?>
                            <div class="avp-card">
                                <div class="avp-card-header">
                                    <h3 class="avp-card-title"><?php esc_html_e( 'Text & Images', 'advanced-age-verification-popup' ); ?></h3>
                                </div>
                        <?php else : ?>
                    </div> 

                    <!-- TAB 2: TEXT & IMAGES -->
                    <div id="tab-appearance" class="avp-tab-content">
                        <div class="avp-card">
                            <div class="avp-card-header">
                                <h3 class="avp-card-title">Modal Content & Media</h3>
                                <p class="avp-card-desc">Customize text labels, warnings, and display logos.</p>
                            </div>
                        <?php endif; ?>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Logo Image', 'advanced-age-verification-popup'); ?></label>
                                <input type="hidden" id="avp_logo_url" name="avp_logo" value="<?php echo esc_attr($logo); ?>" />
                                
                                <div class="avp-logo-upload-card">
                                    <div class="avp-logo-preview-box" id="avp_logo_preview_container" style="<?php echo $logo ? '' : 'display: none;'; ?>">
                                        <img src="<?php echo esc_url($logo); ?>" id="avp_logo_preview" alt="Logo Preview" />
                                    </div>
                                    <div>
                                        <button type="button" class="button button-secondary" id="avp_upload_logo_btn"><?php esc_html_e('Choose Image', 'advanced-age-verification-popup'); ?></button>
                                        <button type="button" class="button button-link" id="avp_clear_logo_btn" style="color: #ef4444; margin-left: 10px; <?php echo $logo ? '' : 'display: none;'; ?>"><?php esc_html_e('Remove', 'advanced-age-verification-popup'); ?></button>
                                    </div>
                                </div>
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Title Text', 'advanced-age-verification-popup'); ?></label>
                                <input type="text" name="avp_title" value="<?php echo esc_attr($title); ?>" class="avp-input-text" />
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Subtitle Text', 'advanced-age-verification-popup'); ?></label>
                                <textarea name="avp_subtitle" class="avp-textarea" rows="2"><?php echo esc_textarea($subtitle); ?></textarea>
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Enter Button Text', 'advanced-age-verification-popup'); ?></label>
                                <input type="text" name="avp_enter_text" value="<?php echo esc_attr($enter_text); ?>" class="avp-input-text" />
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Exit Button Text', 'advanced-age-verification-popup'); ?></label>
                                <input type="text" name="avp_exit_text" value="<?php echo esc_attr($exit_text); ?>" class="avp-input-text" />
                            </div>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Footer Warning Text', 'advanced-age-verification-popup'); ?></label>
                                <textarea name="avp_warning_text" class="avp-textarea" rows="2"><?php echo esc_textarea($warning); ?></textarea>
                            </div>
                        </div>

                        <?php if ( $is_pro_active ) : ?>
                            <div class="avp-card">
                                <div class="avp-card-header">
                                    <h3 class="avp-card-title"><?php esc_html_e( 'Colors & Styling', 'advanced-age-verification-popup' ); ?></h3>
                                </div>
                        <?php else : ?>
                    </div> 

                    <!-- TAB 3: STYLING & COLORS -->
                    <div id="tab-styling" class="avp-tab-content">
                        <div class="avp-card">
                            <div class="avp-card-header">
                                <h3 class="avp-card-title">Color Palette</h3>
                                <p class="avp-card-desc">Customize popup color schemes to seamlessly blend with your brand aesthetic.</p>
                            </div>
                        <?php endif; ?>

                            <div class="avp-color-grid">
                                <div class="avp-color-card">
                                    <label><?php esc_html_e('Popup Background', 'advanced-age-verification-popup'); ?></label>
                                    <input type="text" name="avp_color_popup_bg" value="<?php echo esc_attr($bg_color); ?>" class="avp-color-picker" />
                                </div>
                                <div class="avp-color-card">
                                    <label><?php esc_html_e('Primary Accent', 'advanced-age-verification-popup'); ?></label>
                                    <input type="text" name="avp_color_primary" value="<?php echo esc_attr($primary_color); ?>" class="avp-color-picker" />
                                </div>
                                <div class="avp-color-card">
                                    <label><?php esc_html_e('Main Text', 'advanced-age-verification-popup'); ?></label>
                                    <input type="text" name="avp_color_text" value="<?php echo esc_attr($text_color); ?>" class="avp-color-picker" />
                                </div>
                                <div class="avp-color-card">
                                    <label><?php esc_html_e('Muted Text', 'advanced-age-verification-popup'); ?></label>
                                    <input type="text" name="avp_color_text_muted" value="<?php echo esc_attr($muted_color); ?>" class="avp-color-picker" />
                                </div>
                            </div>
                        </div>

                        <?php if ( $is_pro_active ) : ?>
                            <div class="avp-card">
                                <div class="avp-card-header">
                                    <h3 class="avp-card-title"><?php esc_html_e( 'Advanced Controls', 'advanced-age-verification-popup' ); ?></h3>
                                </div>
                        <?php else : ?>
                    </div> 

                    <!-- TAB 4: ADVANCED SETTINGS -->
                    <div id="tab-advanced" class="avp-tab-content">
                        <div class="avp-card">
                            <div class="avp-card-header">
                                <h3 class="avp-card-title">Session & Caching Rules</h3>
                                <p class="avp-card-desc">Manage consent cookies, logged-in user exceptions, and crawler bypasses.</p>
                            </div>
                        <?php endif; ?>

                            <div class="avp-field-group">
                                <label class="avp-field-label"><?php esc_html_e('Cookie Duration (Days)', 'advanced-age-verification-popup'); ?></label>
                                <input type="number" name="avp_cookie_duration" value="<?php echo esc_attr($cookie_duration); ?>" class="avp-input-text avp-input-small" min="1" max="365" />
                                <p class="avp-field-desc">How long the verification cookie persists before requiring re-verification.</p>
                            </div>

                            <div class="avp-toggle-row">
                                <div class="avp-toggle-info">
                                    <p class="avp-toggle-title"><?php esc_html_e('Show "Remember Me" Option', 'advanced-age-verification-popup'); ?></p>
                                    <p class="avp-toggle-desc"><?php esc_html_e('Allow visitors to choose between a 30-day cookie or single-session consent.', 'advanced-age-verification-popup'); ?></p>
                                </div>
                                <label class="avp-switch">
                                    <input type="checkbox" name="avp_show_remember_me" value="1" <?php checked($show_remember_me, '1'); ?> />
                                    <span class="avp-slider"></span>
                                </label>
                            </div>

                            <div class="avp-toggle-row">
                                <div class="avp-toggle-info">
                                    <p class="avp-toggle-title"><?php esc_html_e('Bypass for Logged-In Users', 'advanced-age-verification-popup'); ?></p>
                                    <p class="avp-toggle-desc"><?php esc_html_e('Automatically hide the popup for logged-in administrators and registered users.', 'advanced-age-verification-popup'); ?></p>
                                </div>
                                <label class="avp-switch">
                                    <input type="checkbox" name="avp_bypass_logged_in" value="1" <?php checked($bypass_logged_in, '1'); ?> />
                                    <span class="avp-slider"></span>
                                </label>
                            </div>

                            <div class="avp-toggle-row">
                                <div class="avp-toggle-info">
                                    <p class="avp-toggle-title"><?php esc_html_e('SEO Search Crawler Bypass', 'advanced-age-verification-popup'); ?></p>
                                    <p class="avp-toggle-desc"><?php esc_html_e('Hide popup for search crawlers (Googlebot, Bingbot) to preserve SEO rankings.', 'advanced-age-verification-popup'); ?></p>
                                </div>
                                <label class="avp-switch">
                                    <input type="checkbox" name="avp_bypass_crawlers" value="1" <?php checked($bypass_crawlers, '1'); ?> />
                                    <span class="avp-slider"></span>
                                </label>
                            </div>
                        </div>
                    </div> 
                    
                    <?php do_action('avp_admin_tab_content'); ?>

                    <div class="avp-save-btn-wrap">
                        <button type="submit" class="button button-primary avp-btn-save"><?php esc_html_e('Save Changes', 'advanced-age-verification-popup'); ?></button>
                    </div>
                </form>
            </div>
            
            <!-- Sidebar Widgets -->
            <div class="avp-admin-sidebar">

                <div class="avp-sidebar-card">
                    <h3>
                        <svg width="22" height="22" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        Leave a Review
                    </h3>
                    <p>Enjoying the plugin? Please leave a 5-star rating on WordPress.org to help us reach more store owners.</p>
                    <a href="https://wordpress.org/support/plugin/advanced-age-verification-popup/reviews/#new-post" target="_blank" class="avp-btn-sidebar avp-btn-review">Rate 5-Stars on WP.org ⭐</a>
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
        .notice, .updated, .error, .update-nag, .is-dismissible { display: none !important; }
        #wpbody-content > .notice { display: none !important; }

        /* Modern Dashboard Container */
        .avp-dashboard-container { max-width: 100%; padding-right: 20px; margin: 20px 0 0 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; color: #0f172a; }
        
        /* Pro Hero Banner */
        .avp-pro-hero { background: linear-gradient(135deg, #1e1e2f 0%, #0f172a 100%); border-radius: 12px; padding: 56px 40px; margin-bottom: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; color: #fff; position: relative; overflow: hidden; border: 1px solid #334155; }
        .avp-pro-hero::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 60%); pointer-events: none; }
        .avp-pro-hero h1 { color: #ffffff; font-size: 34px; font-weight: 800; margin: 0 0 16px 0; position: relative; z-index: 1; letter-spacing: -0.5px; }
        .avp-pro-hero p { font-size: 16px; color: #94a3b8; max-width: 650px; margin: 0 auto 32px auto; line-height: 1.6; position: relative; z-index: 1; }
        
        /* Premium Button */
        .avp-pro-btn { display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: #fff !important; padding: 14px 36px; font-size: 16px; font-weight: 600; border-radius: 8px; text-decoration: none; transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25); position: relative; z-index: 1; }
        .avp-pro-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(99, 102, 241, 0.35); }
        .avp-pro-btn-dark { background: #0f172a; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        .avp-pro-btn-dark:hover { background: #1e293b; box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15); }

        /* Features Grid */
        .avp-features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px; margin-bottom: 30px; }
        .avp-feature-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); transition: all 0.2s ease; }
        .avp-feature-card:hover { border-color: #cbd5e1; box-shadow: 0 8px 24px rgba(0,0,0,0.04); transform: translateY(-2px); }
        .avp-feature-icon { width: 52px; height: 52px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .avp-feature-card h3 { font-size: 18px; font-weight: 700; margin: 0 0 12px 0; color: #0f172a; }
        .avp-feature-card p { margin: 0; color: #64748b; line-height: 1.6; font-size: 14px; }
        
        /* Footer CTA */
        .avp-pro-footer { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 48px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.02); margin-bottom: 40px; }
        .avp-pro-footer h2 { margin: 0 0 12px 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .avp-pro-footer p { color: #64748b; font-size: 15px; margin-bottom: 28px; }
    </style>

    <div class="wrap avp-dashboard-container">
        
        <div class="avp-pro-hero">
            <h1>Take Your Store to the Next Level</h1>
            <p>Upgrade to Pro to unlock Manual KYC Identity Reviews, Strict Anti-Bypass Lockouts, Frictionless Inline WooCommerce Checkout, and beautiful premium templates.</p>
            <a href="https://yeasinwp.com/plugin/advanced-age-verification-pro" target="_blank" class="avp-pro-btn">Upgrade to Pro Today</a>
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

        <div class="avp-pro-footer">
            <h2>Ready to unlock these features?</h2>
            <p>Ensure legal compliance and protect your business with Advanced Age Verification Pro.</p>
            <a href="https://yeasinwp.com/plugin/advanced-age-verification-pro" target="_blank" class="avp-pro-btn avp-pro-btn-dark">View Pricing & Details</a>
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


// Handle AJAX Form Submission
add_action('wp_ajax_avp_save_settings', 'avp_ajax_save_settings_callback');
function avp_ajax_save_settings_callback() {
    check_ajax_referer('avp_save_settings_nonce', 'security');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Permission denied.');
    }

    // Parse serialized form data
    parse_str($_POST['form_data'], $form_data);

    // List of all options to save
    $text_fields = ['avp_title', 'avp_enter_text', 'avp_exit_text', 'avp_verification_method', 'avp_color_popup_bg', 'avp_color_primary', 'avp_color_text', 'avp_color_text_muted'];
    $textarea_fields = ['avp_subtitle', 'avp_warning_text'];
    $checkbox_fields = ['avp_show_remember_me', 'avp_bypass_logged_in', 'avp_bypass_crawlers', 'avp_dob_face_verify'];
    
    foreach ($text_fields as $field) {
        if (isset($form_data[$field])) {
            update_option($field, sanitize_text_field($form_data[$field]));
        }
    }
    foreach ($textarea_fields as $field) {
        if (isset($form_data[$field])) {
            update_option($field, sanitize_textarea_field($form_data[$field]));
        }
    }
    
    // Specific formatting
    if (isset($form_data['avp_min_age'])) update_option('avp_min_age', absint($form_data['avp_min_age']));
    if (isset($form_data['avp_cookie_duration'])) update_option('avp_cookie_duration', absint($form_data['avp_cookie_duration']));
    if (isset($form_data['avp_redirect_url'])) update_option('avp_redirect_url', esc_url_raw($form_data['avp_redirect_url']));
    if (isset($form_data['avp_logo'])) update_option('avp_logo', esc_url_raw($form_data['avp_logo']));

    // Handle checkboxes (if not set in serialized data, it means they were unchecked)
    foreach ($checkbox_fields as $field) {
        $val = isset($form_data[$field]) ? '1' : '0';
        update_option($field, $val);
    }

    wp_send_json_success('Settings successfully updated.');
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