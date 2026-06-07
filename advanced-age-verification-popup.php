<?php
/*
Plugin Name: Advanced Age Verification Popup
Plugin URI: https://wordpress.org/plugins/advanced-age-verification-popup/
Description: Adds an age verification popup for WooCommerce or adult sites with Yes/No and Date of Birth verification.
Version: 1.1.1
Requires at least: 5.0
Requires PHP: 7.4
Author: Yeasin
Author URI: https://yeasinwp.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: advanced-age-verification-popup
*/

if ( ! defined( 'ABSPATH' ) ) exit;

// Helper: Check if visitor is a Search Engine Crawler
function avp_is_crawler() {
    $crawlers = 'Googlebot|Bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|Sogou|Exabot|facebot|facebookexternalhit|twitterbot';
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
    return preg_match('/(' . $crawlers . ')/i', $user_agent);
}

// Enqueue Frontend Scripts and Styles
add_action('wp_enqueue_scripts', 'avp_enqueue_assets');
function avp_enqueue_assets() {
    $plugin_version = '1.1.1';
    wp_enqueue_style('avp-style', plugin_dir_url(__FILE__) . 'assets/css/style.css', array(), $plugin_version);
    wp_enqueue_style('flatpickr-css', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/flatpickr.min.css', array(), $plugin_version);
    wp_enqueue_style('flatpickr-theme-dark', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/themes/dark.css', array(), $plugin_version);
    
    wp_enqueue_script('flatpickr-js', plugin_dir_url(__FILE__) . 'assets/lib/flatpickr/flatpickr.min.js', array('jquery'), $plugin_version, true);
    wp_enqueue_script('avp-script', plugin_dir_url(__FILE__) . 'assets/js/script.js', array('jquery', 'flatpickr-js'), $plugin_version, true);

    $min_age = absint(get_option('avp_min_age', 18));
    
    wp_localize_script('avp-script', 'avpData', array(
        'cookieDuration' => absint(get_option('avp_cookie_duration', 30)),
        'redirectUrl' => esc_url(get_option('avp_redirect_url', 'https://google.com')),
        'minAge' => $min_age,
        'errorSelectDate' => __('Please select your date of birth.', 'advanced-age-verification-popup'),
        /* translators: %d: Minimum age requirement */
        'errorUnderage' => sprintf(__('You must be %d or older to enter.', 'advanced-age-verification-popup'), $min_age)
    ));

    // Inject Dynamic CSS Styling via inline style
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
    if ( isset($_COOKIE['age_verified']) && $_COOKIE['age_verified'] === 'yes' ) return;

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
        
        /* Review Widget Styles */
        .avp-review-box { background: #fff; border: 1px solid #ccd0d4; padding: 24px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,.05); border-radius: 4px; margin-top: 24px; }
        .avp-review-box h3 { margin-top: 0; font-size: 18px; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .avp-review-box p { color: #646970; font-size: 14px; margin-bottom: 20px; line-height: 1.5; }
        .avp-review-box .dashicons-star-filled { color: #f59e0b; }
        .avp-btn-review { display: inline-block; background: #f59e0b; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-weight: 600; transition: background 0.2s; }
        .avp-btn-review:hover { background: #d97706; color: #fff; }
    </style>

    <div class="wrap">
        <h1><?php esc_html_e('Advanced Age Verification Settings', 'advanced-age-verification-popup'); ?></h1>
        
        <div class="avp-admin-wrap">
            <div class="avp-admin-main">
                <h2 class="nav-tab-wrapper" id="avp-tabs">
                    <a href="#tab-general" class="nav-tab nav-tab-active"><?php esc_html_e('General', 'advanced-age-verification-popup'); ?></a>
                    <a href="#tab-appearance" class="nav-tab"><?php esc_html_e('Text & Images', 'advanced-age-verification-popup'); ?></a>
                    <a href="#tab-styling" class="nav-tab"><?php esc_html_e('Colors & Styling', 'advanced-age-verification-popup'); ?></a>
                    <a href="#tab-advanced" class="nav-tab"><?php esc_html_e('Advanced', 'advanced-age-verification-popup'); ?></a>
                </h2>

                <form method="post" action="options.php">
                    <?php settings_fields('avp-settings'); do_settings_sections('avp-settings'); ?>
                    
                    <!-- TAB 1: GENERAL -->
                    <div id="tab-general" class="avp-tab-content active">
                        <table class="form-table">
                            <tr>
                                <th><?php esc_html_e('Verification Method', 'advanced-age-verification-popup'); ?></th>
                                <td>
                                    <select name="avp_verification_method">
                                        <option value="yesno" <?php selected($method, 'yesno'); ?>><?php esc_html_e('Yes / No Buttons', 'advanced-age-verification-popup'); ?></option>
                                        <option value="dob" <?php selected($method, 'dob'); ?>><?php esc_html_e('Date of Birth', 'advanced-age-verification-popup'); ?></option>
                                        <option value="both" <?php selected($method, 'both'); ?>><?php esc_html_e('Both', 'advanced-age-verification-popup'); ?></option>
                                    </select>
                                </td>
                            </tr>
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
                    </div>

                    <!-- TAB 2: APPEARANCE -->
                    <div id="tab-appearance" class="avp-tab-content">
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
                    </div>

                    <!-- TAB 3: STYLING -->
                    <div id="tab-styling" class="avp-tab-content">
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
                    </div>

                    <!-- TAB 4: ADVANCED -->
                    <div id="tab-advanced" class="avp-tab-content">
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

                    <?php submit_button(); ?>
                </form>
            </div>
            
            <!-- SIDEBAR: WIDGETS -->
            <div class="avp-admin-sidebar">
                
                <!-- DONATE WIDGET -->
                <div class="avp-donate-box">
                    <h3><span class="dashicons dashicons-heart"></span> Support the Plugin</h3>
                    <p>If you find this plugin helpful for your business, consider buying the developer a coffee! Your support helps keep this plugin free and actively maintained.</p>
                    <a href="https://wise.com/pay/me/yeasinm6" target="_blank" class="avp-btn-donate">Donate to Author</a>
                </div>

                <!-- REVIEW WIDGET -->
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
        // Tab Navigation
        $('#avp-tabs a').on('click', function(e) {
            e.preventDefault();
            $('#avp-tabs a').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            $('.avp-tab-content').removeClass('active');
            var target = $(this).attr('href');
            $(target).addClass('active');
        });

        // Initialize WP Color Picker
        if (typeof $.fn.wpColorPicker === 'function') {
            $('.avp-color-picker').wpColorPicker();
        }

        // Media Uploader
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
    
    // Color Settings
    register_setting('avp-settings', 'avp_color_popup_bg', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_primary', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_text', 'sanitize_hex_color');
    register_setting('avp-settings', 'avp_color_text_muted', 'sanitize_hex_color');
}