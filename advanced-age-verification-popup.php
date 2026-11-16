<?php
/**
 * Plugin Name:       Advanced Age Verification Popup
 * Plugin URI:        https://wordpress.org/plugins/advanced-age-verification-popup/
 * Description:       A fast, cache-friendly age verification popup for WordPress and WooCommerce with Yes / No buttons or a Day / Month / Year date-of-birth check.
 * Version:           1.3.1
 * Requires at least: 5.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Yeasin
 * Author URI:        https://yeasinwp.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advanced-age-verification-popup
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AVP_FREE_VERSION', '1.3.1' );
define( 'AVP_FREE_FILE', __FILE__ );
define( 'AVP_FREE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AVP_FREE_URL', plugin_dir_url( __FILE__ ) );
define( 'AVP_FREE_PRO_URL', 'https://yeasinwp.com/plugin/advanced-age-verification-pro' );
define( 'AVP_FREE_DOCS_URL', 'https://yeasinwp.com/docs/advanced-age-verification-pro?v=free' );
define( 'AVP_FREE_VIDEO_URL', 'https://youtu.be/fw-uk0RWs8A' );
define( 'AVP_FREE_UPGRADE_URL', 'https://yeasinwp.com/docs/advanced-age-verification-pro/upgrading-to-pro' );

/**
 * The Pro plugin is standalone and uses the same settings. When it is active it deactivates this plugin,
 * but if both ever run at the same time Pro wins and this plugin stays out of the way.
 */
function avp_free_pro_active() {
	return function_exists( 'avp_pro_init' ) || defined( 'AVP_PRO_VERSION' );
}

require_once AVP_FREE_DIR . 'includes/settings.php';

add_action( 'plugins_loaded', 'avp_free_boot', 20 );
function avp_free_boot() {
	if ( avp_free_pro_active() ) {
		return;
	}
	require_once AVP_FREE_DIR . 'includes/frontend.php';
	if ( is_admin() ) {
		require_once AVP_FREE_DIR . 'includes/admin.php';
	}
}

/* First activation: open the settings screen (and its setup wizard) once. Never on bulk or network activation. */
register_activation_hook( __FILE__, 'avp_free_activate' );
function avp_free_activate() {
	if ( get_option( 'avp_title', false ) === false && get_option( 'avp_wizard_done' ) !== '1' ) {
		add_option( 'avp_free_activation_redirect', '1', '', false );
	}
}
