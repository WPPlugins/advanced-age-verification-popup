<?php
/**
 * Front end: the age gate popup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Search engine crawlers by user agent (keeps pages indexable). */
function avp_free_is_crawler() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	return (bool) preg_match( '/Googlebot|Bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|Sogou|Exabot|facebot|facebookexternalhit|Twitterbot|LinkedInBot|Applebot/i', $ua );
}

/** Administrators may force the popup with ?avp_preview=1 to check it. */
function avp_free_is_preview() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display switch for administrators.
	return isset( $_GET['avp_preview'] ) && current_user_can( 'manage_options' );
}

/** Should the popup be printed on this request? */
function avp_free_should_show() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( avp_free_is_preview() ) {
		return true;
	}
	if ( is_singular() && ( avp_free_is_exempt( get_queried_object_id() ) || avp_free_is_linked_page( get_queried_object_id() ) ) ) {
		return false;
	}
	// Never on the under-age page itself, or visitors sent there would be asked again.
	if ( is_singular() && ! is_front_page() ) {
		$target = untrailingslashit( (string) avp_free_get( 'avp_redirect_url' ) );
		$here   = untrailingslashit( (string) get_permalink( get_queried_object_id() ) );
		if ( $target && $here && $target === $here ) {
			return false;
		}
	}
	$is_admin_user = current_user_can( 'manage_options' );
	// Test mode: only administrators see the gate while the site owner sets it up.
	if ( avp_free_get( 'avp_pro_test_mode' ) === '1' ) {
		return $is_admin_user;
	}
	if ( avp_free_get( 'avp_bypass_logged_in' ) === '1' && is_user_logged_in() ) {
		return false;
	}
	if ( avp_free_get( 'avp_bypass_crawlers' ) === '1' && avp_free_is_crawler() ) {
		return false;
	}
	return (bool) apply_filters( 'avp_free_should_show', true );
}

add_action( 'wp_enqueue_scripts', 'avp_free_enqueue_assets' );
function avp_free_enqueue_assets() {
	if ( ! avp_free_should_show() ) {
		return;
	}
	$ver = AVP_FREE_VERSION;
	wp_enqueue_style( 'avp-style', AVP_FREE_URL . 'assets/css/style.css', array(), $ver );
	wp_enqueue_script( 'avp-script', AVP_FREE_URL . 'assets/js/script.js', array( 'jquery' ), $ver, true );

	$min_age  = absint( avp_free_get( 'avp_min_age' ) );
	$days     = absint( avp_free_get( 'avp_cookie_duration' ) );
	$data     = array(
		'cookieDuration'  => $days ? $days : 30,
		'cookieName'      => 'age_verified',
		'cookiePath'      => '/',
		'redirectUrl'     => esc_url_raw( avp_free_get( 'avp_redirect_url' ) ),
		'minAge'          => $min_age ? $min_age : 18,
		'preview'         => avp_free_is_preview(),
		// Count real visitors only: not the preview and not the site owner's own visits in test mode.
		'statsUrl'        => ( avp_free_get( 'avp_free_stats_on' ) === '1' && avp_free_get( 'avp_pro_test_mode' ) !== '1' ) ? admin_url( 'admin-ajax.php' ) : '',
		'errorSelectDate' => __( 'Please select your date of birth.', 'advanced-age-verification-popup' ),
		/* translators: %d: minimum age */
		'errorUnderage'   => sprintf( __( 'You must be %d or older to enter.', 'advanced-age-verification-popup' ), $min_age ),
		'previewLeave'    => __( 'Preview: an under-age visitor would now be sent to your redirect page.', 'advanced-age-verification-popup' ),
		'dobLegend'       => __( 'Date of birth', 'advanced-age-verification-popup' ),
		'dobDay'          => __( 'Day', 'advanced-age-verification-popup' ),
		'dobMonth'        => __( 'Month', 'advanced-age-verification-popup' ),
		'dobYear'         => __( 'Year', 'advanced-age-verification-popup' ),
		'dobMonthPh'      => __( 'Month', 'advanced-age-verification-popup' ),
	);
	wp_localize_script( 'avp-script', 'avpData', apply_filters( 'avp_frontend_data', $data ) );

	$c = array();
	foreach ( array( 'avp_color_popup_bg', 'avp_color_primary', 'avp_color_text', 'avp_color_text_muted' ) as $k ) {
		$hex     = sanitize_hex_color( avp_free_get( $k ) );
		$d       = avp_free_defaults();
		$c[ $k ] = $hex ? $hex : $d[ $k ];
	}
	$css = ':root{--avp-bg-popup:' . $c['avp_color_popup_bg'] . ';--avp-primary:' . $c['avp_color_primary'] . ';--avp-text-main:' . $c['avp_color_text'] . ';--avp-text-muted:' . $c['avp_color_text_muted'] . ';}';
	wp_add_inline_style( 'avp-style', $css );
}

add_action( 'wp_footer', 'avp_free_render_popup', 50 );
function avp_free_render_popup() {
	if ( ! avp_free_should_show() ) {
		return;
	}
	$method   = avp_free_method();
	$logo     = avp_free_get( 'avp_logo' );
	$title    = avp_free_get( 'avp_title' );
	$subtitle = avp_free_get( 'avp_subtitle' );
	$warning  = avp_free_get( 'avp_warning_text' );
	$enter    = avp_free_get( 'avp_enter_text' );
	$exit     = avp_free_get( 'avp_exit_text' );
	$days     = absint( avp_free_get( 'avp_cookie_duration' ) );
	?>
	<div id="avp-overlay" class="avp-hidden" role="dialog" aria-modal="true" aria-labelledby="avp-popup-title" aria-describedby="avp-popup-desc">
		<div id="avp-popup">
			<div class="avp-popup-inner">
				<?php if ( $logo ) : ?>
					<div class="avp-logo-wrapper"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="avp-logo" /></div>
				<?php endif; ?>

				<?php if ( $title ) : ?><h2 class="avp-title" id="avp-popup-title"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
				<?php if ( $subtitle ) : ?><p class="avp-subtitle" id="avp-popup-desc"><?php echo wp_kses( avp_free_format_text( $subtitle ), avp_free_allowed_html() ); ?></p><?php endif; ?>

				<?php if ( 'yesno' === $method || 'both' === $method ) : ?>
					<div class="avp-btn-group">
						<button type="button" id="avp-yes" class="avp-btn avp-btn-primary"><span><?php echo esc_html( $enter ); ?></span></button>
						<button type="button" id="avp-no" class="avp-btn avp-btn-outline"><span><?php echo esc_html( $exit ); ?></span></button>
					</div>
				<?php endif; ?>

				<?php if ( 'both' === $method ) : ?>
					<div class="avp-divider"><span><?php esc_html_e( 'OR', 'advanced-age-verification-popup' ); ?></span></div>
				<?php endif; ?>

				<?php if ( 'dob' === $method || 'both' === $method ) : ?>
					<div class="avp-dob-wrapper">
						<div class="avp-input-group">
							<input type="text" id="avp-dob" class="avp-input" placeholder="<?php esc_attr_e( 'Select your date of birth', 'advanced-age-verification-popup' ); ?>" readonly />
						</div>
						<button type="button" id="avp-verify" class="avp-btn avp-btn-primary avp-btn-block"><span><?php esc_html_e( 'Verify Age', 'advanced-age-verification-popup' ); ?></span></button>
						<div id="avp-error" class="avp-error-message" role="alert"></div>
					</div>
				<?php endif; ?>

				<?php if ( avp_free_get( 'avp_show_remember_me' ) === '1' ) : ?>
					<label class="avp-remember-wrapper">
						<input type="checkbox" id="avp-remember-me" checked />
						<?php
						/* translators: %d: number of days */
						echo esc_html( sprintf( _n( 'Remember me for %d day', 'Remember me for %d days', $days, 'advanced-age-verification-popup' ), $days ) );
						?>
					</label>
				<?php endif; ?>

				<?php if ( $warning ) : ?>
					<p class="avp-warning">
						<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
						<?php echo wp_kses( avp_free_format_text( $warning ), avp_free_allowed_html() ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
