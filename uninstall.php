<?php
/**
 * Clean up when the plugin is deleted.
 *
 * The settings are shared with Advanced Age Verification Pro. If Pro is installed (for example after an
 * upgrade, Pro deactivates this plugin and the site owner deletes it), the settings are kept so Pro keeps working.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_dir( WP_PLUGIN_DIR . '/advanced-age-verification-pro' ) ) {
	delete_option( 'avp_free_activation_redirect' );
	return;
}

$avp_keys = array(
	'avp_verification_method', 'avp_min_age', 'avp_redirect_url', 'avp_logo', 'avp_title', 'avp_subtitle',
	'avp_enter_text', 'avp_exit_text', 'avp_warning_text', 'avp_cookie_duration', 'avp_show_remember_me',
	'avp_bypass_logged_in', 'avp_bypass_crawlers', 'avp_pro_test_mode', 'avp_color_popup_bg', 'avp_color_primary',
	'avp_color_text', 'avp_color_text_muted', 'avp_wizard_done', 'avp_free_activation_redirect',
	'avp_free_stats_on', 'avp_free_stats', 'avp_free_installed', 'avp_free_sorry_page',
);

/**
 * Remove this plugin's settings from the current site. The "Sorry" page and other content stay.
 *
 * @param array $keys Option names.
 */
function avp_free_uninstall_site( $keys ) {
	foreach ( $keys as $key ) {
		delete_option( $key );
	}
	delete_post_meta_by_key( '_avp_gate_exempt' );
}

if ( is_multisite() ) {
	$avp_sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $avp_sites as $avp_site ) {
		switch_to_blog( $avp_site );
		avp_free_uninstall_site( $avp_keys );
		restore_current_blog();
	}
} else {
	avp_free_uninstall_site( $avp_keys );
}
delete_metadata( 'user', 0, 'avp_pro_notice_dismissed', '', true );
delete_metadata( 'user', 0, 'avp_pro_notice_dismissed_until', '', true );
delete_metadata( 'user', 0, 'avp_free_review', '', true );
