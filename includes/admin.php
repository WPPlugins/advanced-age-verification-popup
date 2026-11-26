<?php
/**
 * Admin: settings screen (app layout like the Pro version), setup wizard, AJAX save and the Pro page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once AVP_FREE_DIR . 'includes/pro-preview.php';

add_action( 'admin_menu', 'avp_free_admin_menu' );
function avp_free_admin_menu() {
	add_menu_page(
		__( 'Age Verification', 'advanced-age-verification-popup' ),
		__( 'Age Verification', 'advanced-age-verification-popup' ),
		'manage_options',
		'age-verification',
		'avp_free_settings_page',
		'dashicons-shield-alt'
	);
	add_submenu_page( 'age-verification', __( 'Age Verification Settings', 'advanced-age-verification-popup' ), __( 'Settings', 'advanced-age-verification-popup' ), 'manage_options', 'age-verification', 'avp_free_settings_page' );
	add_submenu_page( 'age-verification', __( 'Free vs Pro', 'advanced-age-verification-popup' ), __( 'Free vs Pro', 'advanced-age-verification-popup' ), 'manage_options', 'avp-pro-landing', 'avp_free_pro_page' );
}

add_filter( 'plugin_action_links_' . plugin_basename( AVP_FREE_FILE ), 'avp_free_action_links' );
function avp_free_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=age-verification' ) ) . '">' . esc_html__( 'Settings', 'advanced-age-verification-popup' ) . '</a>' );
	$links[] = '<a href="' . esc_url( AVP_FREE_PRO_URL ) . '" target="_blank" rel="noopener" style="color:#059669;font-weight:600">' . esc_html__( 'Get Pro', 'advanced-age-verification-popup' ) . '</a>';
	return $links;
}

add_filter( 'plugin_row_meta', 'avp_free_row_meta', 10, 2 );
function avp_free_row_meta( $links, $file ) {
	if ( plugin_basename( AVP_FREE_FILE ) === $file ) {
		$links[] = '<a href="' . esc_url( AVP_FREE_DOCS_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'advanced-age-verification-popup' ) . '</a>';
		$links[] = '<a href="https://wordpress.org/support/plugin/advanced-age-verification-popup/" target="_blank" rel="noopener">' . esc_html__( 'Support', 'advanced-age-verification-popup' ) . '</a>';
	}
	return $links;
}

/* First activation only: go to the settings screen, where the setup wizard opens. */
add_action( 'admin_init', 'avp_free_activation_redirect' );
function avp_free_activation_redirect() {
	if ( get_option( 'avp_free_activation_redirect' ) !== '1' ) {
		return;
	}
	delete_option( 'avp_free_activation_redirect' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- core's own bulk-activation flag.
	if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=age-verification' ) );
	exit;
}

/* Settings registered for the plain (no-JavaScript) form submit through options.php. */
add_action( 'admin_init', 'avp_free_register_settings' );
function avp_free_register_settings() {
	foreach ( avp_free_setting_keys() as $key ) {
		register_setting(
			'avp-settings',
			$key,
			array(
				'sanitize_callback' => function ( $value ) use ( $key ) {
					return avp_free_sanitize( $key, $value );
				},
			)
		);
	}
}

function avp_free_is_screen() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return in_array( $page, array( 'age-verification', 'avp-pro-landing' ), true );
}

add_action( 'admin_enqueue_scripts', 'avp_free_admin_assets' );
function avp_free_admin_assets() {
	if ( ! avp_free_is_screen() ) {
		return;
	}
	// File time in the version, so browsers and CDNs never keep an old copy after an update.
	$ver = AVP_FREE_VERSION . '.' . (int) filemtime( AVP_FREE_DIR . 'assets/css/admin.css' );
	wp_enqueue_style( 'avp-free-admin', AVP_FREE_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), $ver );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which admin screen is open.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'age-verification' === $page ) {
		wp_enqueue_media();
		wp_enqueue_script( 'avp-free-admin', AVP_FREE_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), AVP_FREE_VERSION . '.' . (int) filemtime( AVP_FREE_DIR . 'assets/js/admin.js' ), true );
		$fresh = get_option( 'avp_wizard_done' ) !== '1' && get_option( 'avp_title', false ) === false;
		wp_localize_script(
			'avp-free-admin',
			'avpAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'avp_free_admin' ),
				'home'       => home_url( '/' ),
				'previewUrl' => add_query_arg( 'avp_preview', '1', home_url( '/' ) ),
				'proUrl'     => AVP_FREE_PRO_URL,
				'docsUrl'    => AVP_FREE_DOCS_URL,
				'showWizard' => $fresh || isset( $_GET['avp_wizard'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'styles'     => avp_free_color_styles(),
				'tokens' => avp_free_link_tokens(),
				'pro'        => avp_free_pro_modal_data(),
				'linkText' => __( 'link text', 'advanced-age-verification-popup' ),
				'i18n'       => array(
					'saved'       => __( 'All changes saved', 'advanced-age-verification-popup' ),
					'unsaved'     => __( 'Unsaved changes', 'advanced-age-verification-popup' ),
					'saving'      => __( 'Saving…', 'advanced-age-verification-popup' ),
					'saveOk'      => __( 'Settings saved.', 'advanced-age-verification-popup' ),
					'saveFail'    => __( 'Could not save. Please reload the page and try again.', 'advanced-age-verification-popup' ),
					'leave'       => __( 'You have unsaved changes.', 'advanced-age-verification-popup' ),
					'chooseLogo'  => __( 'Choose logo', 'advanced-age-verification-popup' ),
					'useLogo'     => __( 'Use this image', 'advanced-age-verification-popup' ),
					'verifyAge'   => __( 'Verify Age', 'advanced-age-verification-popup' ),
					'month'       => __( 'Month', 'advanced-age-verification-popup' ),
					'or'          => __( 'OR', 'advanced-age-verification-popup' ),
					'remember'    => __( 'Remember me', 'advanced-age-verification-popup' ),
					'custom'      => __( 'Custom', 'advanced-age-verification-popup' ),
					'customD'     => __( 'Your own colours below', 'advanced-age-verification-popup' ),
						'sorryOk'     => __( 'Page created and selected. Click Save Changes to use it.', 'advanced-age-verification-popup' ),
						'sorryFail'   => __( 'The page could not be created. Please try again.', 'advanced-age-verification-popup' ),
						'creating'    => __( 'Creating…', 'advanced-age-verification-popup' ),
						'statusLive'  => __( 'Live', 'advanced-age-verification-popup' ),
						'statusTest'  => __( 'Test mode', 'advanced-age-verification-popup' ),
						'subLive'     => __( 'Visitors see the gate', 'advanced-age-verification-popup' ),
						'subTest'     => __( 'Only administrators see the gate', 'advanced-age-verification-popup' ),
				),
				'wz'         => array(
					'steps_age' => __( 'Age', 'advanced-age-verification-popup' ),
					'steps_design' => __( 'Design', 'advanced-age-verification-popup' ),
					'steps_live' => __( 'Go live', 'advanced-age-verification-popup' ),
					'wizard' => __( 'Setup wizard', 'advanced-age-verification-popup' ),
					'close' => __( 'Close', 'advanced-age-verification-popup' ),
					'h1' => __( 'Who is allowed in?', 'advanced-age-verification-popup' ),
					'p1' => __( 'Pick the legal age for your site and how visitors confirm it.', 'advanced-age-verification-popup' ),
					'custom' => __( 'Custom', 'advanced-age-verification-popup' ),
					'm_yesno' => __( 'Yes / No buttons', 'advanced-age-verification-popup' ),
					'm_yesno_d' => __( 'Fastest. Best for most sites.', 'advanced-age-verification-popup' ),
					'm_dob' => __( 'Date of birth', 'advanced-age-verification-popup' ),
					'm_dob_d' => __( 'Day / Month / Year picker. Stronger check for alcohol, vape & CBD stores.', 'advanced-age-verification-popup' ),
					'm_both' => __( 'Both', 'advanced-age-verification-popup' ),
					'm_both_d' => __( 'Yes / No buttons with a date-of-birth option.', 'advanced-age-verification-popup' ),
					'pro_q' => __( 'Need real ID checks or a different check per country?', 'advanced-age-verification-popup' ),
					'pro_a' => __( 'That\'s in Pro ↗', 'advanced-age-verification-popup' ),
					'h2' => __( 'Make it yours', 'advanced-age-verification-popup' ),
					'p2' => __( 'Choose a colour style and the words visitors will see.', 'advanced-age-verification-popup' ),
					'title' => __( 'Title', 'advanced-age-verification-popup' ),
					'subtitle' => __( 'Subtitle', 'advanced-age-verification-popup' ),
					'enter' => __( 'Enter button', 'advanced-age-verification-popup' ),
					'exit' => __( 'Exit button', 'advanced-age-verification-popup' ),
					'h3' => __( 'Rules & go live', 'advanced-age-verification-popup' ),
					'p3' => __( 'How long visitors stay verified, where under-age visitors go, and whether the gate is live.', 'advanced-age-verification-popup' ),
					'days' => __( 'Remember visitors for (days)', 'advanced-age-verification-popup' ),
					'redirect' => __( 'Send under-age visitors to', 'advanced-age-verification-popup' ),
					'loggedin' => __( 'Skip the popup for logged-in users', 'advanced-age-verification-popup' ),
					'seo' => __( 'Let search engines crawl without the popup (SEO)', 'advanced-age-verification-popup' ),
					'live' => __( 'Show the age gate to visitors now', 'advanced-age-verification-popup' ),
					'live_d' => __( 'Go live as soon as you click Finish.', 'advanced-age-verification-popup' ),
					'test' => __( 'Keep test mode', 'advanced-age-verification-popup' ),
					'test_d' => __( 'Only administrators see the gate until you turn test mode off.', 'advanced-age-verification-popup' ),
					'done' => __( 'You\'re all set!', 'advanced-age-verification-popup' ),
					'cache' => __( 'Clear your page cache (WP Rocket, LiteSpeed, Cloudflare…) so visitors get the new popup.', 'advanced-age-verification-popup' ),
					'tune' => __( 'Fine-tune texts and colours in the other tabs at any time.', 'advanced-age-verification-popup' ),
					'preview' => __( 'Preview on site ↗', 'advanced-age-verification-popup' ),
					'docs' => __( 'Read the docs ↗', 'advanced-age-verification-popup' ),
					'skip' => __( 'Skip setup', 'advanced-age-verification-popup' ),
					'back' => __( 'Back', 'advanced-age-verification-popup' ),
					'next' => __( 'Continue', 'advanced-age-verification-popup' ),
					'finish' => __( 'Finish & save', 'advanced-age-verification-popup' ),
					/* translators: %d: minimum age */
					'yes_t' => __( 'I am %d or older', 'advanced-age-verification-popup' ),
					/* translators: %d: minimum age */
					'no_t' => __( 'I am under %d', 'advanced-age-verification-popup' ),
					/* translators: %d: minimum age */
					'done_live' => __( 'Your age gate is live. Visitors now have to confirm they are %d or older.', 'advanced-age-verification-popup' ),
					'done_test' => __( 'Your settings are saved. Test mode is on, so only administrators see the gate for now.', 'advanced-age-verification-popup' ),
				),
			)
		);
	}
}

/** Small helper for the toggle rows. */
function avp_free_toggle( $name, $title, $desc ) {
	?>
	<div class="avpf-toggle-row">
		<div>
			<p class="avpf-toggle-title"><label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $title ); ?></label></p>
			<p class="avpf-desc"><?php echo esc_html( $desc ); ?></p>
		</div>
		<label class="avpf-switch">
			<input type="checkbox" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( avp_free_get( $name ), '1' ); ?> />
			<span class="avpf-slider" aria-hidden="true"></span>
		</label>
	</div>
	<?php
}

/** Inline SVG icons (no external assets). */
function avp_free_icon( $name, $size = 18 ) {
	$paths = array(
		'general'  => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
		'content'  => '<path d="M4 7V4h16v3M9 20h6M12 4v16"/>',
		'design'   => '<circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 2a10 10 0 1 0 0 20c1 0 1.7-.8 1.7-1.7 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.8-1.7 1.7-1.7H17a5 5 0 0 0 5-5C22 6 17.5 2 12 2z"/>',
		'rules'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pro'      => '<path d="M2 18l2-11 5 5 3-7 3 7 5-5 2 11z"/>',
		'help'     => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
		'id'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2 3-2s2.5.5 3 2M15 10h3M15 13h3"/>',
		'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		'cart'     => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.6L22 7H6"/>',
		'report'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 17v-3M12 17v-6M16 17v-2"/>',
		'chart'    => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
		'palette'  => '<circle cx="12" cy="12" r="9"/><circle cx="8" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="16" cy="10" r="1.2"/><path d="M12 21c-1.5 0-2-1-2-2s1-2 2-2h2a3 3 0 0 0 3-3"/>',
		'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'plug'     => '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>',
		'check'    => '<path d="M20 6L9 17l-5-5"/>',
		'pass'     => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
		'block'    => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
		'status'   => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
		'star'     => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'sparkle'  => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
		'page'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
		'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
		'tools'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
		'camera'   => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
		'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
	);
	$size = absint( $size );
	return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
}

/** SVG tags and attributes used by the icons (for wp_kses). */
function avp_free_svg_allowed() {
	return array(
		'svg'    => array( 'viewbox' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true ),
		'path'   => array( 'd' => true ),
		'circle' => array( 'cx' => true, 'cy' => true, 'r' => true ),
		'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ),
		'span'   => array( 'class' => true, 'role' => true, 'aria-label' => true ),
	);
}

/** Print an icon. */
function avp_free_icon_e( $name, $size = 18 ) {
	echo wp_kses( avp_free_icon( $name, $size ), avp_free_svg_allowed() );
}

/** Shared page header (settings screen and Free vs Pro page). */
function avp_free_header( $on_settings = true ) {
	?>
	<header class="avpf-header">
		<div class="avpf-brand">
			<span class="avpf-logo"><?php avp_free_icon_e( 'shield', 26 ); ?></span>
			<div>
				<p class="avpf-name"><?php esc_html_e( 'Advanced Age Verification', 'advanced-age-verification-popup' ); ?> <span class="avpf-badge"><?php echo esc_html( 'FREE v' . AVP_FREE_VERSION ); ?></span></p>
				<p class="avpf-tagline"><?php esc_html_e( 'A fast, cache-friendly age gate for your site and WooCommerce store.', 'advanced-age-verification-popup' ); ?></p>
			</div>
		</div>
		<div class="avpf-head-actions">
			<?php if ( $on_settings ) : ?>
				<button type="button" class="avpf-btn-ghost avpf-wizard-launch"><?php esc_html_e( 'Setup wizard', 'advanced-age-verification-popup' ); ?></button>
			<?php else : ?>
				<a class="avpf-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=age-verification' ) ); ?>"><?php esc_html_e( 'Settings', 'advanced-age-verification-popup' ); ?></a>
			<?php endif; ?>
			<a class="avpf-btn-ghost" href="<?php echo esc_url( AVP_FREE_DOCS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Docs', 'advanced-age-verification-popup' ); ?> ↗</a>
			<a class="avpf-btn-ghost" href="<?php echo esc_url( add_query_arg( 'avp_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'advanced-age-verification-popup' ); ?> ↗</a>
			<a class="avpf-btn-pro" href="<?php echo esc_url( AVP_FREE_PRO_URL ); ?>" target="_blank" rel="noopener"><?php avp_free_icon_e( 'pro', 16 ); ?> <?php esc_html_e( 'Get Pro', 'advanced-age-verification-popup' ); ?></a>
		</div>
	</header>
	<?php
}

/* ------------------------------------------------------------------ Review request */

/** When the free plugin was first used (for the review request 14 days later). */
add_action( 'admin_init', 'avp_free_mark_installed' );
function avp_free_mark_installed() {
	if ( ! get_option( 'avp_free_installed' ) ) {
		add_option( 'avp_free_installed', time(), '', false );
	}
}

function avp_free_review_due() {
	$installed = absint( get_option( 'avp_free_installed' ) );
	if ( ! $installed || time() - $installed < 14 * DAY_IN_SECONDS ) {
		return false;
	}
	$state = get_user_meta( get_current_user_id(), 'avp_free_review', true );
	if ( 'done' === $state ) {
		return false;
	}
	return ! ( is_numeric( $state ) && time() < (int) $state );
}

function avp_free_review_box() {
	if ( ! avp_free_review_due() ) {
		return;
	}
	?>
	<div class="avpf-review" role="region" aria-label="<?php esc_attr_e( 'Review request', 'advanced-age-verification-popup' ); ?>">
		<span class="avpf-review-stars" aria-hidden="true">★★★★★</span>
		<div>
			<p class="avpf-review-title"><?php esc_html_e( 'Is the age gate working well for you?', 'advanced-age-verification-popup' ); ?></p>
			<p><?php esc_html_e( 'A short review on WordPress.org helps other store owners find the plugin and keeps it free. It takes less than a minute.', 'advanced-age-verification-popup' ); ?></p>
		</div>
		<div class="avpf-review-actions">
			<a class="avpf-btn-primary" data-review="done" href="https://wordpress.org/support/plugin/advanced-age-verification-popup/reviews/#new-post" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'advanced-age-verification-popup' ); ?></a>
			<button type="button" class="avpf-btn-ghost" data-review="later"><?php esc_html_e( 'Maybe later', 'advanced-age-verification-popup' ); ?></button>
			<button type="button" class="avpf-link-btn" data-review="done"><?php esc_html_e( 'I already did', 'advanced-age-verification-popup' ); ?></button>
		</div>
	</div>
	<?php
}

add_action( 'wp_ajax_avp_free_review', 'avp_free_ajax_review' );
function avp_free_ajax_review() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'avp_free_admin', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}
	$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
	update_user_meta( get_current_user_id(), 'avp_free_review', 'later' === $choice ? (string) ( time() + 30 * DAY_IN_SECONDS ) : 'done' );
	wp_send_json_success();
}

/* ------------------------------------------------------------------ Pages without the popup: editor box */

add_action( 'add_meta_boxes', 'avp_free_meta_box' );
function avp_free_meta_box() {
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
		if ( 'attachment' === $type ) {
			continue;
		}
		add_meta_box( 'avp-free-exempt', __( 'Age verification', 'advanced-age-verification-popup' ), 'avp_free_render_meta_box', $type, 'side', 'low' );
	}
}

function avp_free_render_meta_box( $post ) {
	wp_nonce_field( 'avp_free_exempt', 'avp_free_exempt_nonce' );
	?>
	<label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;line-height:1.5">
		<input type="checkbox" name="avp_free_exempt" value="1" <?php checked( avp_free_is_exempt( $post->ID ) ); ?> style="margin-top:3px" />
		<span><?php esc_html_e( 'Never show the age gate on this page', 'advanced-age-verification-popup' ); ?></span>
	</label>
	<p style="color:#64748b;font-size:12px;margin:8px 0 0;line-height:1.5"><?php esc_html_e( 'Useful for your privacy policy, terms or contact page.', 'advanced-age-verification-popup' ); ?></p>
	<p style="color:#64748b;font-size:12px;margin:8px 0 0;line-height:1.5"><?php esc_html_e( 'Hide this page’s content until the visitor has passed the check, or gate single products and categories:', 'advanced-age-verification-popup' ); ?> <a href="<?php echo esc_url( AVP_FREE_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Pro', 'advanced-age-verification-popup' ); ?> ↗</a></p>
	<?php
}

add_action( 'save_post', 'avp_free_save_meta_box', 10, 2 );
function avp_free_save_meta_box( $post_id, $post ) {
	if ( ! isset( $_POST['avp_free_exempt_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['avp_free_exempt_nonce'] ) ), 'avp_free_exempt' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( ! empty( $_POST['avp_free_exempt'] ) ) {
		update_post_meta( $post_id, AVP_FREE_EXEMPT_META, '1' );
	} else {
		delete_post_meta( $post_id, AVP_FREE_EXEMPT_META );
	}
}

/** Published pages for the page pickers (redirect page and pages without the popup). */
function avp_free_pages() {
	$pages = get_pages(
		array(
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
			'number'      => 500,
		)
	);
	return is_array( $pages ) ? $pages : array();
}

/* ------------------------------------------------------------------ Settings screen */

function avp_free_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$method   = avp_free_method();
	$logo     = avp_free_get( 'avp_logo' );
	$pages    = avp_free_pages();
	$redirect = avp_free_get( 'avp_redirect_url' );
	$stats    = avp_free_stats( 30 );
	$test     = avp_free_get( 'avp_pro_test_mode' ) === '1';
	$tabs     = array(
		'general' => array( __( 'General', 'advanced-age-verification-popup' ), __( 'How visitors confirm their age, the minimum age and where under-age visitors go.', 'advanced-age-verification-popup' ) ),
		'content' => array( __( 'Popup Content', 'advanced-age-verification-popup' ), __( 'Logo, title, button labels and the warning line visitors see.', 'advanced-age-verification-popup' ) ),
		'design'  => array( __( 'Design', 'advanced-age-verification-popup' ), __( 'Pick a colour style or set your own colours.', 'advanced-age-verification-popup' ) ),
		'rules'   => array( __( 'Behaviour', 'advanced-age-verification-popup' ), __( 'How long visitors stay verified, who skips the gate, pages without the popup and test mode.', 'advanced-age-verification-popup' ) ),
	);
	$max_bar = 1;
	foreach ( array_slice( $stats['days'], -14 ) as $d ) {
		$max_bar = max( $max_bar, $d['p'] + $d['f'] );
	}
	?>
	<div class="wrap avpf">
		<h1 class="screen-reader-text"><?php esc_html_e( 'Age Verification', 'advanced-age-verification-popup' ); ?></h1>
		<?php avp_free_header(); ?>

		<div class="avpf-shell">
			<nav class="avpf-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'advanced-age-verification-popup' ); ?>">
				<p class="avpf-nav-label"><?php esc_html_e( 'Settings', 'advanced-age-verification-popup' ); ?></p>
				<?php foreach ( $tabs as $id => $tab ) : ?>
					<a href="#tab-<?php echo esc_attr( $id ); ?>" class="avpf-nav-link" data-tab="<?php echo esc_attr( $id ); ?>"><?php avp_free_icon_e( $id ); ?><span><?php echo esc_html( $tab[0] ); ?></span></a>
				<?php endforeach; ?>
				<?php avp_free_pro_nav(); ?>
				<p class="avpf-nav-label"><?php esc_html_e( 'Upgrade', 'advanced-age-verification-popup' ); ?></p>
				<a href="#tab-pro" class="avpf-nav-link avpf-nav-pro" data-tab="pro"><?php avp_free_icon_e( 'pro' ); ?><span><?php esc_html_e( 'Free vs Pro', 'advanced-age-verification-popup' ); ?></span></a>
				<div class="avpf-help-card">
					<p class="avpf-help-title"><?php esc_html_e( 'Need a hand?', 'advanced-age-verification-popup' ); ?></p>
					<p><?php esc_html_e( 'Step-by-step guides for every setting.', 'advanced-age-verification-popup' ); ?></p>
					<a href="<?php echo esc_url( AVP_FREE_DOCS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read the docs', 'advanced-age-verification-popup' ); ?> ↗</a>
					<a href="https://wordpress.org/support/plugin/advanced-age-verification-popup/" target="_blank" rel="noopener"><?php esc_html_e( 'Ask in the support forum', 'advanced-age-verification-popup' ); ?> ↗</a>
				</div>
			</nav>

			<div class="avpf-main">
				<?php avp_free_review_box(); ?>
				<form method="post" action="options.php" id="avpf-form">
					<?php settings_fields( 'avp-settings' ); ?>

					<?php /* ---------------- General ---------------- */ ?>
					<section id="tab-general" class="avpf-pane" data-pane="general">
						<div class="avpf-pane-head"><h2><?php echo esc_html( $tabs['general'][0] ); ?></h2><p><?php echo esc_html( $tabs['general'][1] ); ?></p></div>

						<div class="avpf-stats">
							<div class="avpf-stat avpf-stat-status">
								<span class="avpf-stat-ic <?php echo $test ? 'is-warn' : 'is-ok'; ?>"><?php avp_free_icon_e( 'status', 22 ); ?></span>
								<div><p class="avpf-stat-label"><?php esc_html_e( 'Status', 'advanced-age-verification-popup' ); ?></p><p class="avpf-stat-value"><?php echo $test ? esc_html__( 'Test mode', 'advanced-age-verification-popup' ) : esc_html__( 'Live', 'advanced-age-verification-popup' ); ?></p><p class="avpf-stat-sub"><?php echo $test ? esc_html__( 'Only administrators see the gate', 'advanced-age-verification-popup' ) : esc_html__( 'Visitors see the gate', 'advanced-age-verification-popup' ); ?></p></div>
							</div>
							<div class="avpf-stat">
								<span class="avpf-stat-ic is-ok"><?php avp_free_icon_e( 'pass', 22 ); ?></span>
								<div><p class="avpf-stat-label"><?php esc_html_e( 'Verified visitors', 'advanced-age-verification-popup' ); ?></p><p class="avpf-stat-value"><?php echo esc_html( number_format_i18n( $stats['pass'] ) ); ?></p><p class="avpf-stat-sub"><?php esc_html_e( 'Last 30 days', 'advanced-age-verification-popup' ); ?></p></div>
							</div>
							<div class="avpf-stat">
								<span class="avpf-stat-ic is-bad"><?php avp_free_icon_e( 'block', 22 ); ?></span>
								<div><p class="avpf-stat-label"><?php esc_html_e( 'Turned away', 'advanced-age-verification-popup' ); ?></p><p class="avpf-stat-value"><?php echo esc_html( number_format_i18n( $stats['fail'] ) ); ?></p><p class="avpf-stat-sub"><?php esc_html_e( 'Under-age or chose to leave', 'advanced-age-verification-popup' ); ?></p></div>
							</div>
							<div class="avpf-stat avpf-stat-pro">
								<div class="avpf-bars" aria-hidden="true">
									<?php foreach ( array_slice( $stats['days'], -14 ) as $d ) : ?>
										<i style="height:<?php echo esc_attr( max( 6, round( ( $d['p'] + $d['f'] ) / $max_bar * 100 ) ) ); ?>%"></i>
									<?php endforeach; ?>
								</div>
								<p class="avpf-stat-label"><?php avp_free_icon_e( 'lock', 14 ); ?> <?php esc_html_e( 'Full analytics in Pro', 'advanced-age-verification-popup' ); ?></p>
								<p class="avpf-stat-sub"><?php esc_html_e( 'Pass rate by country, device and page, plus PDF reports.', 'advanced-age-verification-popup' ); ?> <a href="#tab-analytics" data-tab-link="analytics"><?php esc_html_e( 'See Pro', 'advanced-age-verification-popup' ); ?></a></p>
							</div>
						</div>

						<div class="avpf-with-preview">
							<div class="avpf-col">
								<div class="avpf-card">
									<h3><?php esc_html_e( 'Verification', 'advanced-age-verification-popup' ); ?></h3>
									<div class="avpf-methods" role="radiogroup" aria-label="<?php esc_attr_e( 'Verification method', 'advanced-age-verification-popup' ); ?>">
										<?php
										$methods = array(
											'yesno' => array( __( 'Yes / No buttons', 'advanced-age-verification-popup' ), __( 'Fastest. Best for most sites.', 'advanced-age-verification-popup' ) ),
											'dob'   => array( __( 'Date of birth', 'advanced-age-verification-popup' ), __( 'Day / Month / Year picker. A stronger check for alcohol, vape & CBD stores.', 'advanced-age-verification-popup' ) ),
											'both'  => array( __( 'Both', 'advanced-age-verification-popup' ), __( 'Yes / No buttons with a date-of-birth option underneath.', 'advanced-age-verification-popup' ) ),
										);
										foreach ( $methods as $value => $m ) :
											?>
											<label class="avpf-method <?php echo $method === $value ? 'is-on' : ''; ?>">
												<input type="radio" name="avp_verification_method" value="<?php echo esc_attr( $value ); ?>" <?php checked( $method, $value ); ?> />
												<b><?php echo esc_html( $m[0] ); ?></b><span><?php echo esc_html( $m[1] ); ?></span>
											</label>
										<?php endforeach; ?>
										<?php
										$locked = array(
											array( 'upload', __( 'Manual ID document upload', 'advanced-age-verification-popup' ), __( 'Visitors upload an ID; you approve or reject it in a review queue.', 'advanced-age-verification-popup' ) ),
											array( 'id', __( 'ID check with a provider', 'advanced-age-verification-popup' ), __( 'Stripe Identity, Veriff, AgeChecker.Net or the EU Digital Identity Wallet check the ID automatically.', 'advanced-age-verification-popup' ) ),
											array( 'camera', __( 'AI face age estimation', 'advanced-age-verification-popup' ), __( 'A quick camera check on the visitor’s device, with a QR hand-off to the phone.', 'advanced-age-verification-popup' ) ),
										);
										foreach ( $locked as $lm ) :
											?>
											<a class="avpf-method is-locked" href="#tab-verification" data-tab-link="verification">
												<span class="avpf-method-lock"><?php avp_free_icon_e( $lm[0], 18 ); ?></span>
												<b><?php echo esc_html( $lm[1] ); ?> <span class="avpf-pro-pill">PRO</span></b>
												<span><?php echo esc_html( $lm[2] ); ?> <u><?php esc_html_e( 'See the settings', 'advanced-age-verification-popup' ); ?></u></span>
											</a>
										<?php endforeach; ?>
									</div>
								</div>
								<div class="avpf-card">
									<h3><?php esc_html_e( 'Age & redirect', 'advanced-age-verification-popup' ); ?></h3>
									<div class="avpf-field">
										<label for="avp_min_age"><?php esc_html_e( 'Minimum age', 'advanced-age-verification-popup' ); ?></label>
										<input type="number" id="avp_min_age" name="avp_min_age" value="<?php echo esc_attr( avp_free_get( 'avp_min_age' ) ); ?>" min="1" max="120" class="avpf-input avpf-input-sm" />
										<p class="avpf-desc"><?php esc_html_e( 'For example 18 or 21.', 'advanced-age-verification-popup' ); ?></p>
									</div>
									<div class="avpf-field">
										<label for="avpf-redirect-page"><?php esc_html_e( 'Send under-age visitors to', 'advanced-age-verification-popup' ); ?></label>
										<select id="avpf-redirect-page" class="avpf-input">
											<option value=""><?php esc_html_e( 'Another website (enter the address below)', 'advanced-age-verification-popup' ); ?></option>
											<?php
											foreach ( $pages as $pg ) :
												$url = get_permalink( $pg );
												?>
												<option value="<?php echo esc_url( $url ); ?>" <?php selected( untrailingslashit( $url ), untrailingslashit( $redirect ) ); ?>><?php echo esc_html( str_repeat( '— ', count( get_post_ancestors( $pg ) ) ) . ( $pg->post_title ? $pg->post_title : __( '(no title)', 'advanced-age-verification-popup' ) ) ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="url" id="avp_redirect_url" name="avp_redirect_url" value="<?php echo esc_attr( $redirect ); ?>" class="avpf-input avpf-redirect-url" placeholder="https://www.google.com" aria-label="<?php esc_attr_e( 'Redirect address', 'advanced-age-verification-popup' ); ?>" />
										<p class="avpf-desc"><?php esc_html_e( 'Pick one of your pages (for example a friendly “Sorry, come back later” page) or enter any address. Used when a visitor is too young or clicks the exit button.', 'advanced-age-verification-popup' ); ?></p>
										<p class="avpf-sorry"><button type="button" class="avpf-btn-ghost avpf-sorry-create"><?php avp_free_icon_e( 'page', 16 ); ?> <?php esc_html_e( 'Create a “Sorry” page for me', 'advanced-age-verification-popup' ); ?></button> <span class="avpf-desc"><?php esc_html_e( 'One click: a friendly page is published, kept free of the popup and selected here.', 'advanced-age-verification-popup' ); ?></span></p>
									</div>
								</div>
								<?php if ( class_exists( 'WooCommerce' ) ) : ?>
									<div class="avpf-card avpf-woo">
										<span class="avpf-woo-ic"><?php avp_free_icon_e( 'cart', 24 ); ?></span>
										<div>
											<h3><?php esc_html_e( 'Running a WooCommerce store?', 'advanced-age-verification-popup' ); ?></h3>
											<p class="avpf-desc"><?php esc_html_e( 'Pro asks for the date of birth at checkout, gates only the products or categories that need it, lets visitors browse and verify when they add to cart, and holds suspicious orders for review.', 'advanced-age-verification-popup' ); ?></p>
										</div>
										<a class="avpf-btn-pro" href="#tab-woocommerce" data-tab-link="woocommerce"><?php avp_free_icon_e( 'lock', 15 ); ?> <?php esc_html_e( 'See WooCommerce tools', 'advanced-age-verification-popup' ); ?></a>
									</div>
								<?php endif; ?>
							</div>
							<aside class="avpf-preview" aria-label="<?php esc_attr_e( 'Live preview', 'advanced-age-verification-popup' ); ?>">
								<div class="avpf-preview-head"><b><?php esc_html_e( 'Live preview', 'advanced-age-verification-popup' ); ?></b><div class="avpf-devices"><button type="button" data-dev="desktop" class="is-on"><?php esc_html_e( 'Desktop', 'advanced-age-verification-popup' ); ?></button><button type="button" data-dev="mobile"><?php esc_html_e( 'Mobile', 'advanced-age-verification-popup' ); ?></button></div></div>
								<div class="avpf-stage">
									<div class="avpf-site" aria-hidden="true"><span class="avpf-site-bar"></span><span class="avpf-site-hero"></span><span></span><span></span><span class="is-short"></span></div>
									<div class="avpf-stage-overlay"><div class="avpf-pv"></div></div>
								</div>
								<div class="avpf-preview-foot"><span><?php esc_html_e( 'Updates as you type', 'advanced-age-verification-popup' ); ?></span><a href="<?php echo esc_url( add_query_arg( 'avp_preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open on your site', 'advanced-age-verification-popup' ); ?> ↗</a></div>
							</aside>
						</div>
					</section>

					<?php /* ---------------- Content ---------------- */ ?>
					<section id="tab-content" class="avpf-pane" data-pane="content" hidden>
						<div class="avpf-pane-head"><h2><?php echo esc_html( $tabs['content'][0] ); ?></h2><p><?php echo esc_html( $tabs['content'][1] ); ?></p></div>
						<div class="avpf-card">
							<div class="avpf-field">
								<span class="avpf-label"><?php esc_html_e( 'Logo', 'advanced-age-verification-popup' ); ?></span>
								<input type="hidden" id="avp_logo" name="avp_logo" value="<?php echo esc_attr( $logo ); ?>" />
								<div class="avpf-logo-box">
									<div class="avpf-logo-preview" <?php echo $logo ? '' : 'hidden'; ?>><img src="<?php echo esc_url( $logo ); ?>" alt="" /></div>
									<button type="button" class="button avpf-logo-pick"><?php esc_html_e( 'Choose image', 'advanced-age-verification-popup' ); ?></button>
									<button type="button" class="button-link avpf-logo-clear" <?php echo $logo ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'advanced-age-verification-popup' ); ?></button>
								</div>
							</div>
							<?php
							$fields = array(
								'avp_title'        => array( __( 'Title', 'advanced-age-verification-popup' ), 'text' ),
								'avp_subtitle'     => array( __( 'Subtitle', 'advanced-age-verification-popup' ), 'textarea' ),
								'avp_enter_text'   => array( __( 'Enter button', 'advanced-age-verification-popup' ), 'text' ),
								'avp_exit_text'    => array( __( 'Exit button', 'advanced-age-verification-popup' ), 'text' ),
								'avp_warning_text' => array( __( 'Warning line', 'advanced-age-verification-popup' ), 'textarea' ),
							);
							foreach ( $fields as $key => $f ) :
								?>
								<div class="avpf-field">
									<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[0] ); ?></label>
									<?php if ( 'textarea' === $f[1] ) : ?>
										<textarea id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="2" class="avpf-input"><?php echo esc_textarea( avp_free_get( $key ) ); ?></textarea>
<?php if ( in_array( $key, array( 'avp_subtitle', 'avp_warning_text' ), true ) ) : ?>
<div class="avpf-insert" data-for="<?php echo esc_attr( $key ); ?>">
<button type="button" class="button button-small" data-insert="{terms}">+ <?php esc_html_e( 'Terms link', 'advanced-age-verification-popup' ); ?></button>
<button type="button" class="button button-small" data-insert="{privacy}">+ <?php esc_html_e( 'Privacy link', 'advanced-age-verification-popup' ); ?></button>
<button type="button" class="button button-small" data-insert-link="1">+ <?php esc_html_e( 'Custom link', 'advanced-age-verification-popup' ); ?></button>
</div>
<?php endif; ?>
									<?php else : ?>
										<input type="text" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( avp_free_get( $key ) ); ?>" class="avpf-input" />
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
<?php
$avp_tokens = avp_free_link_tokens();
$avp_found  = array();
foreach ( array( 'terms', 'privacy' ) as $avp_k ) {
	if ( ! empty( $avp_tokens[ $avp_k ]['url'] ) ) {
		$avp_found[] = '<code>{' . esc_html( $avp_k ) . '}</code> → <a href="' . esc_url( $avp_tokens[ $avp_k ]['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $avp_tokens[ $avp_k ]['label'] ) . '</a>';
	} elseif ( 'terms' === $avp_k ) {
		$avp_found[] = '<code>{terms}</code> → ' . esc_html__( 'no terms page found yet (WooCommerce terms page, or a page with the slug “terms-and-conditions”)', 'advanced-age-verification-popup' );
	} else {
		$avp_found[] = '<code>{privacy}</code> → ' . esc_html__( 'no privacy page set yet (Settings → Privacy)', 'advanced-age-verification-popup' );
	}
}
?>
<p class="avpf-desc avpf-links-help">
<?php esc_html_e( 'Subtitle and warning line can contain links, so visitors can read your terms before they agree. Use the buttons, or write HTML such as <a href="https://…">our terms</a>. Linked pages of your site open in a new tab and never show the popup.', 'advanced-age-verification-popup' ); ?><br />
<?php echo wp_kses_post( implode( ' · ', $avp_found ) ); ?><br />
<?php esc_html_e( 'Own link text: {terms|Read our terms}', 'advanced-age-verification-popup' ); ?>
</p>
							<p class="avpf-desc"><?php esc_html_e( 'Multilingual site? With WPML or Polylang these texts appear in String Translation automatically.', 'advanced-age-verification-popup' ); ?></p>
						</div>
					</section>

					<?php /* ---------------- Design ---------------- */ ?>
					<section id="tab-design" class="avpf-pane" data-pane="design" hidden>
						<div class="avpf-pane-head"><h2><?php echo esc_html( $tabs['design'][0] ); ?></h2><p><?php echo esc_html( $tabs['design'][1] ); ?></p></div>
						<div class="avpf-card">
							<h3><?php esc_html_e( 'Colour style', 'advanced-age-verification-popup' ); ?></h3>
							<div class="avpf-styles"></div>
						</div>
						<div class="avpf-card">
							<h3><?php esc_html_e( 'Your colours', 'advanced-age-verification-popup' ); ?></h3>
							<div class="avpf-colors">
								<?php
								$colors = array(
									'avp_color_popup_bg'   => __( 'Popup background', 'advanced-age-verification-popup' ),
									'avp_color_primary'    => __( 'Buttons & accent', 'advanced-age-verification-popup' ),
									'avp_color_text'       => __( 'Main text', 'advanced-age-verification-popup' ),
									'avp_color_text_muted' => __( 'Muted text', 'advanced-age-verification-popup' ),
								);
								foreach ( $colors as $key => $label ) :
									?>
									<div class="avpf-color"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><input type="text" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( avp_free_get( $key ) ); ?>" class="avpf-color-picker" /></div>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="avpf-card avpf-upsell">
							<span class="avpf-woo-ic"><?php avp_free_icon_e( 'palette', 24 ); ?></span>
							<div>
								<h3><?php esc_html_e( 'Want a premium look?', 'advanced-age-verification-popup' ); ?></h3>
								<p class="avpf-desc"><?php esc_html_e( 'Pro adds designer templates for wine, vape and CBD stores, split-screen and bottom-bar layouts, Google Fonts, background images or video and entrance animations.', 'advanced-age-verification-popup' ); ?></p>
							</div>
							<a class="avpf-btn-pro" href="#tab-prodesign" data-tab-link="prodesign"><?php avp_free_icon_e( 'lock', 15 ); ?> <?php esc_html_e( 'See Pro designs', 'advanced-age-verification-popup' ); ?></a>
						</div>
					</section>

					<?php /* ---------------- Behaviour ---------------- */ ?>
					<section id="tab-rules" class="avpf-pane" data-pane="rules" hidden>
						<div class="avpf-pane-head"><h2><?php echo esc_html( $tabs['rules'][0] ); ?></h2><p><?php echo esc_html( $tabs['rules'][1] ); ?></p></div>
						<div class="avpf-card">
							<div class="avpf-field">
								<label for="avp_cookie_duration"><?php esc_html_e( 'Remember verified visitors for (days)', 'advanced-age-verification-popup' ); ?></label>
								<input type="number" id="avp_cookie_duration" name="avp_cookie_duration" value="<?php echo esc_attr( avp_free_get( 'avp_cookie_duration' ) ); ?>" min="1" max="3650" class="avpf-input avpf-input-sm" />
							</div>
							<?php
							avp_free_toggle( 'avp_pro_test_mode', __( 'Test mode', 'advanced-age-verification-popup' ), __( 'Only administrators see the age gate while you set it up. Turn off to go live (and clear your page cache).', 'advanced-age-verification-popup' ) );
							avp_free_toggle( 'avp_show_remember_me', __( 'Show “Remember me”', 'advanced-age-verification-popup' ), __( 'Visitors choose between the full duration above or this browser session only.', 'advanced-age-verification-popup' ) );
							avp_free_toggle( 'avp_bypass_logged_in', __( 'Skip the gate for logged-in users', 'advanced-age-verification-popup' ), __( 'Members and customers who are logged in never see the popup.', 'advanced-age-verification-popup' ) );
							avp_free_toggle( 'avp_bypass_crawlers', __( 'Let search engines crawl without the popup', 'advanced-age-verification-popup' ), __( 'Keeps your pages indexable for Google and Bing.', 'advanced-age-verification-popup' ) );
							avp_free_toggle( 'avp_free_stats_on', __( 'Count verifications', 'advanced-age-verification-popup' ), __( 'Shows how many visitors passed or were turned away on the General tab. Only daily totals are stored in your own database — no personal data and nothing is sent anywhere.', 'advanced-age-verification-popup' ) );
							?>
						</div>

						<div class="avpf-card">
							<h3><?php esc_html_e( 'Pages without the popup', 'advanced-age-verification-popup' ); ?></h3>
							<p class="avpf-desc avpf-desc-top"><?php esc_html_e( 'Tick the pages where the age gate should never appear — for example your privacy policy, terms, contact or “Sorry” page. You can also set this for any post or product in its editor (“Age verification” box).', 'advanced-age-verification-popup' ); ?></p>
							<input type="hidden" name="avp_exempt_present" value="1" />
							<?php if ( $pages ) : ?>
								<input type="search" class="avpf-input avpf-page-search" placeholder="<?php esc_attr_e( 'Search pages…', 'advanced-age-verification-popup' ); ?>" aria-label="<?php esc_attr_e( 'Search pages', 'advanced-age-verification-popup' ); ?>" />
								<ul class="avpf-pages">
									<?php foreach ( $pages as $pg ) : ?>
										<li><label><input type="checkbox" name="avp_exempt_pages[]" value="<?php echo esc_attr( $pg->ID ); ?>" <?php checked( avp_free_is_exempt( $pg->ID ) ); ?> /> <span><?php echo esc_html( $pg->post_title ? $pg->post_title : __( '(no title)', 'advanced-age-verification-popup' ) ); ?></span></label></li>
									<?php endforeach; ?>
								</ul>
								<p class="avpf-desc avpf-pages-empty" hidden><?php esc_html_e( 'No pages match your search.', 'advanced-age-verification-popup' ); ?></p>
							<?php else : ?>
								<p class="avpf-desc"><?php esc_html_e( 'You have no published pages yet.', 'advanced-age-verification-popup' ); ?></p>
							<?php endif; ?>
						</div>

						<div class="avpf-card avpf-upsell">
							<span class="avpf-woo-ic"><?php avp_free_icon_e( 'globe', 24 ); ?></span>
							<div>
								<h3><?php esc_html_e( 'Only show the gate where it is needed', 'advanced-age-verification-popup' ); ?></h3>
								<p class="avpf-desc"><?php esc_html_e( 'Pro shows the gate only in the countries that require it, hides parts of a page with a block, Elementor widget or shortcode, gates single products, schedules the gate and locks out repeat attempts.', 'advanced-age-verification-popup' ); ?></p>
							</div>
							<a class="avpf-btn-pro" href="#tab-compat" data-tab-link="compat"><?php avp_free_icon_e( 'lock', 15 ); ?> <?php esc_html_e( 'See the rules in Pro', 'advanced-age-verification-popup' ); ?></a>
						</div>
					</section>

					<?php /* ---------------- Pro previews (read-only, nothing is saved) ---------------- */ ?>
					<?php avp_free_pro_panes(); ?>

					<?php /* ---------------- Free vs Pro ---------------- */ ?>
					<section id="tab-pro" class="avpf-pane" data-pane="pro" hidden>
						<?php avp_free_pro_compare(); ?>
					</section>

					<div class="avpf-savebar">
						<span class="avpf-state" data-state="saved"><i></i><em><?php esc_html_e( 'All changes saved', 'advanced-age-verification-popup' ); ?></em></span>
						<button type="submit" class="avpf-btn-primary avpf-save"><?php esc_html_e( 'Save Changes', 'advanced-age-verification-popup' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<?php avp_free_pro_modal(); ?>
	</div>
	<?php
}

/** Free vs Pro comparison (settings screen tab and the "Free vs Pro" page). */
function avp_free_pro_compare() {
	$yes = true;
	$no  = false;
	// Each group: icon, title, rows of [ feature, description, free (bool|string), pro (bool|string), Pro preview tab (optional) ].
	$groups = array(
		array(
			'shield',
			__( 'Age verification', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Yes / No buttons', 'advanced-age-verification-popup' ), __( 'One click to confirm the visitor is old enough.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Date of birth check', 'advanced-age-verification-popup' ), __( 'Day / Month / Year fields in the visitor’s own language and order.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Any minimum age', 'advanced-age-verification-popup' ), __( '18, 21 or any age your products need.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'ID check with a provider', 'advanced-age-verification-popup' ), __( 'Stripe Identity, Veriff or AgeChecker.Net check the ID document and a selfie.', 'advanced-age-verification-popup' ), $no, $yes, 'verification' ),
				array( __( 'EU Digital Identity Wallet / OpenID Connect', 'advanced-age-verification-popup' ), __( 'Accept age proofs from the EU wallet or any OpenID Connect provider.', 'advanced-age-verification-popup' ), $no, $yes, 'verification' ),
				array( __( 'AI face age estimation', 'advanced-age-verification-popup' ), __( 'Camera check on the visitor’s device with a QR hand-off to the phone and a stronger check when needed.', 'advanced-age-verification-popup' ), $no, $yes, 'verification' ),
				array( __( 'ID document upload with review queue', 'advanced-age-verification-popup' ), __( 'Visitors upload an ID; you approve or reject it. AI pre-check helps you review faster.', 'advanced-age-verification-popup' ), $no, $yes, 'identity' ),
				array( __( 'Strict content gating', 'advanced-age-verification-popup' ), __( 'Page content is only sent after the visitor has passed.', 'advanced-age-verification-popup' ), $no, $yes, 'verification' ),
			),
		),
		array(
			'globe',
			__( 'Where and when the gate shows', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Whole site', 'advanced-age-verification-popup' ), __( 'One gate for every page of your site.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Pages without the popup', 'advanced-age-verification-popup' ), __( 'Keep pages such as your privacy policy or contact page open.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Skip for logged-in users and search engines', 'advanced-age-verification-popup' ), __( 'Customers aren’t asked twice and your pages stay indexed.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Rules per country, US state or the EU', 'advanced-age-verification-popup' ), __( 'A different minimum age or check for each region.', 'advanced-age-verification-popup' ), $no, $yes, 'verification' ),
				array( __( 'Show only in some countries, block regions and VPNs', 'advanced-age-verification-popup' ), __( 'Only ask visitors from places that require it.', 'advanced-age-verification-popup' ), $no, $yes, 'geolocation' ),
				array( __( 'Show only on some paths', 'advanced-age-verification-popup' ), __( 'For example only on /shop/* — or everywhere except some paths.', 'advanced-age-verification-popup' ), $no, $yes, 'compat' ),
				array( __( 'Hide parts of a page', 'advanced-age-verification-popup' ), __( 'Gutenberg block, Elementor widget and shortcode for age-restricted content.', 'advanced-age-verification-popup' ), $no, $yes, 'compat' ),
				array( __( 'Schedule the gate', 'advanced-age-verification-popup' ), __( 'Run it between two dates, on some days or at some hours.', 'advanced-age-verification-popup' ), $no, $yes, 'schedule' ),
				array( __( 'Ask again after 1–24 months', 'advanced-age-verification-popup' ), __( 'A fresh check from time to time, as some alcohol and vape rules expect.', 'advanced-age-verification-popup' ), $no, $yes, 'compat' ),
			),
		),
		array(
			'cart',
			__( 'WooCommerce', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Works on shop, cart and checkout', 'advanced-age-verification-popup' ), __( 'The site-wide gate covers your whole store.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Gate products, categories, tags or shipping classes', 'advanced-age-verification-popup' ), __( 'Only age-restricted products ask for verification.', 'advanced-age-verification-popup' ), $no, $yes, 'woocommerce' ),
				array( __( 'Verify at cart or checkout only', 'advanced-age-verification-popup' ), __( 'Visitors browse freely and verify only when they buy.', 'advanced-age-verification-popup' ), $no, $yes, 'woocommerce' ),
				array( __( 'Date of birth at checkout', 'advanced-age-verification-popup' ), __( 'Checked on your server and saved on the order. Classic checkout and Checkout block.', 'advanced-age-verification-popup' ), $no, $yes, 'woocommerce' ),
				array( __( 'Minimum age per product or category', 'advanced-age-verification-popup' ), __( 'For example 18 for wine and 21 for spirits.', 'advanced-age-verification-popup' ), $no, $yes, 'woocommerce' ),
				array( __( 'Order hold and adult-signature notice', 'advanced-age-verification-popup' ), __( 'Hold unverified orders and tell couriers to check ID — in emails and packing slips too.', 'advanced-age-verification-popup' ), $no, $yes, 'woocommerce' ),
			),
		),
		array(
			'palette',
			__( 'Design', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Colour styles, logo and your own texts', 'advanced-age-verification-popup' ), __( 'Five ready-made styles or your own colours.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Live preview and setup wizard', 'advanced-age-verification-popup' ), __( 'See every change before you save.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Links to your terms and privacy policy', 'advanced-age-verification-popup' ), __( 'One click adds them to the popup text.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Quick start by industry and designer templates', 'advanced-age-verification-popup' ), __( 'Wine, spirits, vape, CBD, gaming and cigar looks in one click.', 'advanced-age-verification-popup' ), $no, $yes, 'prodesign' ),
				array( __( 'Split-screen and bottom-bar layouts', 'advanced-age-verification-popup' ), __( 'More than a centered popup.', 'advanced-age-verification-popup' ), $no, $yes, 'prodesign' ),
				array( __( 'Fonts, background image or video, animations', 'advanced-age-verification-popup' ), __( 'Self-hosted fonts — nothing is loaded from Google.', 'advanced-age-verification-popup' ), $no, $yes, 'prodesign' ),
				array( __( 'Close button, glass effect, custom CSS and JS', 'advanced-age-verification-popup' ), __( 'Fine control for agencies and developers.', 'advanced-age-verification-popup' ), $no, $yes, 'prodesign' ),
				array( __( 'A/B test two versions of the popup', 'advanced-age-verification-popup' ), __( 'Find the title and colours that keep the most visitors.', 'advanced-age-verification-popup' ), $no, $yes, 'schedule' ),
			),
		),
		array(
			'lock',
			__( 'Security & privacy', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Cache and SEO friendly', 'advanced-age-verification-popup' ), __( 'Works with WP Rocket, LiteSpeed Cache, Cloudflare and server caching.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Lockout after a failed check', 'advanced-age-verification-popup' ), __( 'Stops under-age visitors from simply trying another birthday.', 'advanced-age-verification-popup' ), $no, $yes, 'security' ),
				array( __( 'Signed, server-side verification', 'advanced-age-verification-popup' ), __( 'A pass that can’t be faked with a hand-made cookie.', 'advanced-age-verification-popup' ), $no, $yes, 'security' ),
				array( __( 'Bot protection (Turnstile or reCAPTCHA v3)', 'advanced-age-verification-popup' ), __( 'Keeps bots and scrapers out.', 'advanced-age-verification-popup' ), $no, $yes, 'security' ),
				array( __( 'Encrypted ID vault and automatic deletion', 'advanced-age-verification-popup' ), __( 'GDPR-friendly storage with watermarks and retention rules.', 'advanced-age-verification-popup' ), $no, $yes, 'security' ),
			),
		),
		array(
			'report',
			__( 'Compliance & insights', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Verification counter and dashboard widget', 'advanced-age-verification-popup' ), __( 'Passed and turned-away totals for the last 30 days.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Full analytics', 'advanced-age-verification-popup' ), __( 'Pass rate and drop-offs by country, device, method and page.', 'advanced-age-verification-popup' ), $no, $yes, 'analytics' ),
				array( __( 'Audit log, CSV and PDF reports', 'advanced-age-verification-popup' ), __( 'Proof of every check for inspections and payment providers.', 'advanced-age-verification-popup' ), $no, $yes, 'compliance' ),
				array( __( 'Compliance assistant', 'advanced-age-verification-popup' ), __( 'Pick your products and country, get the recommended age and check.', 'advanced-age-verification-popup' ), $no, $yes, 'compliance' ),
				array( __( 'Terms agreement with a record', 'advanced-age-verification-popup' ), __( 'A mandatory “I agree” box, logged for each visitor.', 'advanced-age-verification-popup' ), $no, $yes, 'compliance' ),
				array( __( 'GA4 and Meta pixel events', 'advanced-age-verification-popup' ), __( 'Track verifications in your marketing tools.', 'advanced-age-verification-popup' ), $no, $yes, 'analytics' ),
			),
		),
		array(
			'plug',
			__( 'Integrations & support', 'advanced-age-verification-popup' ),
			array(
				array( __( 'Multilingual (WPML and Polylang)', 'advanced-age-verification-popup' ), __( 'Translate every popup text.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Popup translated into 20+ languages', 'advanced-age-verification-popup' ), __( 'Built-in translations, no extra plugin needed.', 'advanced-age-verification-popup' ), $no, $yes, 'integrations' ),
				array( __( 'Email and Slack alerts, weekly report', 'advanced-age-verification-popup' ), __( 'Know when an ID needs review.', 'advanced-age-verification-popup' ), $no, $yes, 'integrations' ),
				array( __( 'Webhooks and REST API', 'advanced-age-verification-popup' ), __( 'Send verification events to Zapier, Make, n8n or your own app.', 'advanced-age-verification-popup' ), $no, $yes, 'integrations' ),
				array( __( 'Team access and multisite network settings', 'advanced-age-verification-popup' ), __( 'Let staff manage the gate without full admin rights.', 'advanced-age-verification-popup' ), $no, $yes, 'integrations' ),
				array( __( 'Import / export, smart asset loading, site health check', 'advanced-age-verification-popup' ), __( 'Tools for agencies and busy stores.', 'advanced-age-verification-popup' ), $no, $yes, 'tools' ),
				array( __( 'Automatic updates', 'advanced-age-verification-popup' ), __( 'From WordPress.org for Free, from yeasinwp.com with your licence for Pro.', 'advanced-age-verification-popup' ), $yes, $yes ),
				array( __( 'Support', 'advanced-age-verification-popup' ), __( 'How you get help.', 'advanced-age-verification-popup' ), __( 'Community forum', 'advanced-age-verification-popup' ), __( 'Priority email', 'advanced-age-verification-popup' ) ),
			),
		),
	);
	$cell = function ( $v ) {
		if ( true === $v ) {
			return '<span class="avpf-c-yes" role="img" aria-label="' . esc_attr__( 'Included', 'advanced-age-verification-popup' ) . '">' . wp_kses( avp_free_icon( 'check', 16 ), avp_free_svg_allowed() ) . '</span>';
		}
		if ( false === $v ) {
			return '<span class="avpf-c-no" role="img" aria-label="' . esc_attr__( 'Not included', 'advanced-age-verification-popup' ) . '">—</span>';
		}
		return '<span class="avpf-c-text">' . esc_html( $v ) . '</span>';
	};
	$free_list = array(
		__( 'Yes / No and date-of-birth popup', 'advanced-age-verification-popup' ),
		__( 'Any minimum age, under-age redirect', 'advanced-age-verification-popup' ),
		__( 'Colour styles, logo, live preview', 'advanced-age-verification-popup' ),
		__( 'Pages without the popup', 'advanced-age-verification-popup' ),
		__( 'Cache and SEO friendly', 'advanced-age-verification-popup' ),
	);
	$pro_list = array(
		__( 'Everything in Free', 'advanced-age-verification-popup' ),
		__( 'Real ID checks, EU wallet and ID upload', 'advanced-age-verification-popup' ),
		__( 'AI face age estimation with QR phone hand-off', 'advanced-age-verification-popup' ),
		__( 'Rules per country, state and the EU; geo-blocking', 'advanced-age-verification-popup' ),
		__( 'WooCommerce product and checkout tools', 'advanced-age-verification-popup' ),
		__( 'Audit log, reports and analytics', 'advanced-age-verification-popup' ),
		__( 'Lockout, bot protection and signed verification', 'advanced-age-verification-popup' ),
		__( 'Designer templates, A/B test and scheduling', 'advanced-age-verification-popup' ),
		__( 'Webhooks, REST API, team access and priority support', 'advanced-age-verification-popup' ),
	);
	?>
	<div class="avpf-cmp">
		<div class="avpf-cmp-head">
			<span class="avpf-eyebrow"><?php avp_free_icon_e( 'sparkle', 15 ); ?> <?php esc_html_e( 'Free vs Pro', 'advanced-age-verification-popup' ); ?></span>
			<h2><?php esc_html_e( 'Choose the age gate your business needs', 'advanced-age-verification-popup' ); ?></h2>
			<p><?php esc_html_e( 'Free covers a simple site-wide age gate. Pro adds real ID checks, rules per region, WooCommerce tools and the records regulators and payment providers ask for.', 'advanced-age-verification-popup' ); ?></p>
		</div>

		<div class="avpf-plans">
			<div class="avpf-plan">
				<p class="avpf-plan-name"><?php esc_html_e( 'Free', 'advanced-age-verification-popup' ); ?></p>
				<p class="avpf-plan-desc"><?php esc_html_e( 'A clean age gate for any site.', 'advanced-age-verification-popup' ); ?></p>
				<ul><?php foreach ( $free_list as $li ) : ?><li><?php avp_free_icon_e( 'check', 16 ); ?><?php echo esc_html( $li ); ?></li><?php endforeach; ?></ul>
				<span class="avpf-plan-current"><?php esc_html_e( 'Your current plan', 'advanced-age-verification-popup' ); ?></span>
			</div>
			<div class="avpf-plan is-pro">
				<span class="avpf-plan-flag"><?php esc_html_e( 'Recommended for shops', 'advanced-age-verification-popup' ); ?></span>
				<p class="avpf-plan-name"><?php esc_html_e( 'Pro', 'advanced-age-verification-popup' ); ?></p>
				<p class="avpf-plan-desc"><?php esc_html_e( 'Full compliance for age-restricted stores.', 'advanced-age-verification-popup' ); ?></p>
				<ul><?php foreach ( $pro_list as $li ) : ?><li><?php avp_free_icon_e( 'check', 16 ); ?><?php echo esc_html( $li ); ?></li><?php endforeach; ?></ul>
				<a class="avpf-btn-primary avpf-btn-lg" href="<?php echo esc_url( AVP_FREE_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'advanced-age-verification-popup' ); ?> ↗</a>
				<p class="avpf-plan-note"><?php esc_html_e( 'Your current settings carry over automatically.', 'advanced-age-verification-popup' ); ?> <a href="<?php echo esc_url( AVP_FREE_UPGRADE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'How to upgrade', 'advanced-age-verification-popup' ); ?> ↗</a></p>
			</div>
		</div>

		<div class="avpf-ftable" role="table" aria-label="<?php esc_attr_e( 'Feature comparison', 'advanced-age-verification-popup' ); ?>">
			<div class="avpf-frow avpf-fhead" role="row">
				<span role="columnheader"><?php esc_html_e( 'Feature', 'advanced-age-verification-popup' ); ?></span>
				<span role="columnheader"><?php esc_html_e( 'Free', 'advanced-age-verification-popup' ); ?></span>
				<span role="columnheader" class="is-pro"><?php esc_html_e( 'Pro', 'advanced-age-verification-popup' ); ?></span>
			</div>
			<?php foreach ( $groups as $g ) : ?>
				<div class="avpf-fgroup" role="row"><span role="rowheader"><?php avp_free_icon_e( $g[0], 18 ); ?> <?php echo esc_html( $g[1] ); ?></span></div>
				<?php foreach ( $g[2] as $r ) : ?>
					<div class="avpf-frow" role="row">
						<span role="cell"><b><?php echo esc_html( $r[0] ); ?></b><small><?php echo esc_html( $r[1] ); ?></small><?php if ( ! empty( $r[4] ) ) : ?><a class="avpf-fpreview" href="<?php echo esc_url( admin_url( 'admin.php?page=age-verification#tab-' . $r[4] ) ); ?>" data-tab-link="<?php echo esc_attr( $r[4] ); ?>"><?php avp_free_icon_e( 'lock', 13 ); ?> <?php esc_html_e( 'Preview the settings', 'advanced-age-verification-popup' ); ?></a><?php endif; ?></span>
						<span role="cell"><?php echo wp_kses( $cell( $r[2] ), avp_free_svg_allowed() ); ?></span>
						<span role="cell" class="is-pro"><?php echo wp_kses( $cell( $r[3] ), avp_free_svg_allowed() ); ?></span>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>

		<div class="avpf-faq">
			<h3><?php esc_html_e( 'Questions about upgrading', 'advanced-age-verification-popup' ); ?></h3>
			<details open><summary><?php esc_html_e( 'Will I lose my settings when I upgrade?', 'advanced-age-verification-popup' ); ?></summary><p><?php esc_html_e( 'No. Pro uses the same settings, so your popup, texts, colours and pages without the popup keep working the moment Pro is activated.', 'advanced-age-verification-popup' ); ?> <a href="<?php echo esc_url( AVP_FREE_UPGRADE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the step-by-step upgrade guide and video', 'advanced-age-verification-popup' ); ?> ↗</a></p></details>
			<details><summary><?php esc_html_e( 'Do I keep the free plugin installed?', 'advanced-age-verification-popup' ); ?></summary><p><?php esc_html_e( 'Pro is a separate, complete plugin. It turns the free plugin off when you activate it; you can then delete the free plugin — your settings stay.', 'advanced-age-verification-popup' ); ?></p></details>
			<details><summary><?php esc_html_e( 'Is my site compliant with the free version?', 'advanced-age-verification-popup' ); ?></summary><p><?php esc_html_e( 'A self-declared age gate is enough for many sites. Some countries, US states and payment providers require real ID checks, records of each check or a date of birth at checkout — that is what Pro is for. Check the rules that apply to your business.', 'advanced-age-verification-popup' ); ?></p></details>
			<details><summary><?php esc_html_e( 'Where do I get help?', 'advanced-age-verification-popup' ); ?></summary><p><?php esc_html_e( 'Free users get help in the WordPress.org support forum. Pro customers get priority email support.', 'advanced-age-verification-popup' ); ?></p></details>
		</div>

		<div class="avpf-cta">
			<div>
				<h3><?php esc_html_e( 'Ready for real age compliance?', 'advanced-age-verification-popup' ); ?></h3>
				<p><?php esc_html_e( 'Install Pro in minutes — everything you set up here comes with you.', 'advanced-age-verification-popup' ); ?></p>
			</div>
			<a class="avpf-btn-primary avpf-btn-lg" href="<?php echo esc_url( AVP_FREE_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'advanced-age-verification-popup' ); ?> ↗</a>
		</div>
	</div>
	<?php
}

/** "Free vs Pro" admin page. */
function avp_free_pro_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap avpf avpf-standalone"><h1 class="screen-reader-text">' . esc_html__( 'Free vs Pro', 'advanced-age-verification-popup' ) . '</h1>';
	avp_free_header( false );
	avp_free_pro_compare();
	echo '</div>';
}

/* ------------------------------------------------------------------ AJAX */

add_action( 'wp_ajax_avp_free_save', 'avp_free_ajax_save' );
function avp_free_ajax_save() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'avp_free_admin', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'advanced-age-verification-popup' ) ), 403 );
	}
	$raw = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitized below.
	if ( ! is_array( $raw ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid data.', 'advanced-age-verification-popup' ) ), 400 );
	}
	$checkboxes = avp_free_checkbox_keys();
	foreach ( avp_free_setting_keys() as $key ) {
		if ( in_array( $key, $checkboxes, true ) ) {
			update_option( $key, avp_free_sanitize( $key, isset( $raw[ $key ] ) ? '1' : '0' ) );
		} elseif ( array_key_exists( $key, $raw ) ) {
			update_option( $key, avp_free_sanitize( $key, $raw[ $key ] ) );
		}
	}
	// Pages without the popup: only the pages listed on the screen are changed.
	if ( ! empty( $raw['avp_exempt_present'] ) ) {
		$chosen = isset( $raw['avp_exempt_pages'] ) && is_array( $raw['avp_exempt_pages'] ) ? array_map( 'absint', $raw['avp_exempt_pages'] ) : array();
		foreach ( avp_free_pages() as $pg ) {
			if ( in_array( (int) $pg->ID, $chosen, true ) ) {
				update_post_meta( $pg->ID, AVP_FREE_EXEMPT_META, '1' );
			} else {
				delete_post_meta( $pg->ID, AVP_FREE_EXEMPT_META );
			}
		}
	}
	wp_send_json_success( array( 'message' => __( 'Settings saved.', 'advanced-age-verification-popup' ) ) );
}

add_action( 'wp_ajax_avp_free_wizard_done', 'avp_free_ajax_wizard_done' );
function avp_free_ajax_wizard_done() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'avp_free_admin', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}
	update_option( 'avp_wizard_done', '1', false );
	wp_send_json_success();
}

/* ------------------------------------------------------------------ One-click "Sorry" page */

add_action( 'wp_ajax_avp_free_sorry_page', 'avp_free_ajax_sorry_page' );
function avp_free_ajax_sorry_page() {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) || ! check_ajax_referer( 'avp_free_admin', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}
	// Re-use the page made earlier if it still exists.
	$existing = absint( get_option( 'avp_free_sorry_page' ) );
	if ( $existing && 'publish' === get_post_status( $existing ) ) {
		$page_id = $existing;
	} else {
		$age     = absint( avp_free_get( 'avp_min_age' ) );
		$content = '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Sorry, you can’t visit this site yet', 'advanced-age-verification-popup' ) . '</h2><!-- /wp:heading -->'
			/* translators: %d: minimum age */
			. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . esc_html( sprintf( __( 'This website offers age-restricted products. Please come back when you are %d or older.', 'advanced-age-verification-popup' ), $age ? $age : 18 ) ) . '</p><!-- /wp:paragraph -->'
			. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . esc_html__( 'Thank you for understanding.', 'advanced-age-verification-popup' ) . '</p><!-- /wp:paragraph -->';
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Sorry, come back later', 'advanced-age-verification-popup' ),
				'post_content' => $content,
			),
			true
		);
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			wp_send_json_error( null, 500 );
		}
		update_option( 'avp_free_sorry_page', (int) $page_id, false );
	}
	update_post_meta( $page_id, AVP_FREE_EXEMPT_META, '1' );
	wp_send_json_success(
		array(
			'id'    => (int) $page_id,
			'url'   => get_permalink( $page_id ),
			'title' => get_the_title( $page_id ),
		)
	);
}

/* ------------------------------------------------------------------ Dashboard widget */

add_action( 'wp_dashboard_setup', 'avp_free_dashboard_setup' );
function avp_free_dashboard_setup() {
	if ( current_user_can( 'manage_options' ) ) {
		wp_add_dashboard_widget( 'avp_free_dashboard', __( 'Age verification this week', 'advanced-age-verification-popup' ), 'avp_free_dashboard_widget' );
	}
}

add_action( 'admin_enqueue_scripts', 'avp_free_dashboard_assets' );
function avp_free_dashboard_assets( $hook ) {
	if ( 'index.php' === $hook && current_user_can( 'manage_options' ) ) {
		wp_enqueue_style( 'avp-free-dashboard', AVP_FREE_URL . 'assets/css/dashboard.css', array(), AVP_FREE_VERSION );
	}
}

function avp_free_dashboard_widget() {
	$test     = avp_free_get( 'avp_pro_test_mode' ) === '1';
	$settings = admin_url( 'admin.php?page=age-verification' );
	echo '<div class="avpf-dw">';
	echo '<p class="avpf-dw-status ' . ( $test ? 'is-test' : 'is-live' ) . '"><i></i>' . ( $test ? esc_html__( 'Test mode — only administrators see the gate', 'advanced-age-verification-popup' ) : esc_html__( 'Live — visitors see the age gate', 'advanced-age-verification-popup' ) ) . '</p>';
	if ( avp_free_get( 'avp_free_stats_on' ) !== '1' ) {
		echo '<p>' . esc_html__( 'Counting verifications is turned off.', 'advanced-age-verification-popup' ) . ' <a href="' . esc_url( $settings . '#tab-rules' ) . '">' . esc_html__( 'Turn it on', 'advanced-age-verification-popup' ) . '</a></p></div>';
		return;
	}
	$stats = avp_free_stats( 7 );
	$total = $stats['pass'] + $stats['fail'];
	$rate  = $total ? round( $stats['pass'] / $total * 100 ) : 0;
	$max   = 1;
	foreach ( $stats['days'] as $d ) {
		$max = max( $max, $d['p'] + $d['f'] );
	}
	echo '<div class="avpf-dw-nums">';
	echo '<div><b>' . esc_html( number_format_i18n( $stats['pass'] ) ) . '</b><span>' . esc_html__( 'Verified', 'advanced-age-verification-popup' ) . '</span></div>';
	echo '<div><b>' . esc_html( number_format_i18n( $stats['fail'] ) ) . '</b><span>' . esc_html__( 'Turned away', 'advanced-age-verification-popup' ) . '</span></div>';
	echo '<div><b>' . esc_html( $total ? $rate . '%' : '—' ) . '</b><span>' . esc_html__( 'Pass rate', 'advanced-age-verification-popup' ) . '</span></div>';
	echo '</div><div class="avpf-dw-bars" role="img" aria-label="' . esc_attr__( 'Verifications per day, last 7 days', 'advanced-age-verification-popup' ) . '">';
	foreach ( $stats['days'] as $d ) {
		$h_pass = round( $d['p'] / $max * 100 );
		$h_fail = round( $d['f'] / $max * 100 );
		echo '<div><span class="avpf-dw-col"><i class="f" style="height:' . esc_attr( $h_fail ) . '%"></i><i class="p" style="height:' . esc_attr( max( $d['p'] ? 4 : 0, $h_pass ) ) . '%"></i></span><em>' . esc_html( date_i18n( 'D', strtotime( $d['d'] . ' 12:00:00' ) ) ) . '</em></div>';
	}
	echo '</div>';
	echo '<p class="avpf-dw-foot"><a href="' . esc_url( $settings ) . '">' . esc_html__( 'Age verification settings', 'advanced-age-verification-popup' ) . ' →</a></p>';
	echo '</div>';
}
