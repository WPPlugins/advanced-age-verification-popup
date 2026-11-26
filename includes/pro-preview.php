<?php
/**
 * Pro preview: read-only previews of the settings that come with Advanced Age Verification Pro.
 *
 * This file only describes and draws those screens so site owners can see what Pro adds.
 * Nothing here works or is saved: the controls are disabled, have no "name" attribute and no code
 * in this plugin acts on them. Pro is a separate plugin sold on yeasinwp.com; this plugin contains
 * none of its code (WordPress.org plugin guideline 5).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Link to the Pro page. The utm_* values only tell yeasinwp.com which screen the visitor came from;
 * nothing is sent from this site.
 *
 * @param string $where Screen or feature the link is on.
 */
function avp_free_pro_link( $where = 'settings' ) {
	return add_query_arg(
		array(
			'utm_source'   => 'wp-free-plugin',
			'utm_medium'   => 'locked-' . sanitize_key( $where ),
			'utm_campaign' => 'free-to-pro',
		),
		AVP_FREE_PRO_URL
	);
}

/**
 * Every Pro screen, in the same order as the Pro plugin's sidebar.
 *
 * Tab: icon, group (pro|reports), title, desc, benefits (shown in the unlock window), cards.
 * Card: title, desc, fields. Field: array( type, label, data, desc ).
 *
 * @return array
 */
function avp_free_pro_tabs() {
	static $tabs = null;
	if ( null !== $tabs ) {
		return $tabs;
	}
	$tabs = array(

		/* ------------------------------------------------------------------ Verification & Rules */
		'verification'  => array(
			'icon'     => 'id',
			'group'    => 'pro',
			'title'    => __( 'Verification & Rules', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Real ID checks, AI face age estimation, a different check for each country and strict gating of page content.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'ID checks with Stripe Identity, Veriff, AgeChecker.Net or the EU Digital Identity Wallet', 'advanced-age-verification-popup' ),
				__( 'AI face age estimation in the visitor’s browser, with a phone hand-off by QR code', 'advanced-age-verification-popup' ),
				__( 'A different minimum age and check per country, US state or the EU', 'advanced-age-verification-popup' ),
				__( 'Hide page content on the server until the visitor has passed', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Verification method', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Three stronger methods next to the Yes / No and date-of-birth checks you have now.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'options',
							'',
							array(
								array( __( 'Manual ID document upload', 'advanced-age-verification-popup' ), __( 'Visitors upload an ID; you approve or reject it in a review queue.', 'advanced-age-verification-popup' ) ),
								array( __( 'ID check with a provider', 'advanced-age-verification-popup' ), __( 'Stripe Identity, Veriff or AgeChecker.Net check the ID document and a selfie automatically.', 'advanced-age-verification-popup' ) ),
								array( __( 'AI face age estimation', 'advanced-age-verification-popup' ), __( 'A quick camera check in the browser. No photo is uploaded or stored.', 'advanced-age-verification-popup' ) ),
							),
						),
						array( 'toggle', __( 'Require an ID document with the date of birth', 'advanced-age-verification-popup' ), false, __( 'Visitors submit an ID that matches the date of birth they entered.', 'advanced-age-verification-popup' ) ),
					),
				),
				array(
					'title'  => __( 'ID verification provider', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Connect your own account. Visitors finish the check in a secure window and come straight back.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'Provider', 'advanced-age-verification-popup' ), array( 'Stripe Identity', 'Veriff', 'AgeChecker.Net', __( 'EU Digital Identity Wallet / OpenID Connect', 'advanced-age-verification-popup' ) ) ),
						array( 'text', __( 'Stripe restricted key', 'advanced-age-verification-popup' ), 'rk_live_••••••••••••' ),
						array( 'toggle', __( 'Require a matching selfie', 'advanced-age-verification-popup' ), true, __( 'The face on the ID must match a live selfie.', 'advanced-age-verification-popup' ) ),
						array( 'text', __( 'Issuer URL (EU wallet / OpenID Connect)', 'advanced-age-verification-popup' ), 'https://' ),
					),
				),
				array(
					'title'  => __( 'AI face age estimation', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Runs on the visitor’s device. Anyone below the safety margin gets a stronger check.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'number', __( 'Safety margin (years)', 'advanced-age-verification-popup' ), '7' ),
						array( 'select', __( 'When the camera check is not enough', 'advanced-age-verification-popup' ), array( __( 'Ask for a photo ID (you review it)', 'advanced-age-verification-popup' ), __( 'Quick ID check with the provider (Stripe / Veriff)', 'advanced-age-verification-popup' ), __( 'Block access', 'advanced-age-verification-popup' ) ) ),
						array( 'toggle', __( 'Phone hand-off (QR code)', 'advanced-age-verification-popup' ), true, __( 'Visitors on a computer without a camera scan a QR code and finish on their phone.', 'advanced-age-verification-popup' ) ),
					),
				),
				array(
					'title'  => __( 'ID pre-check', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Review uploaded IDs faster: photo quality is checked in the browser and, if you like, the document is read by AI with your own API key.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Read documents with AI', 'advanced-age-verification-popup' ), false ),
						array( 'select', __( 'Provider', 'advanced-age-verification-popup' ), array( 'OpenAI', 'Anthropic', 'Google Gemini' ) ),
						array( 'buttons', '', array( __( 'Test connection', 'advanced-age-verification-popup' ) ) ),
					),
				),
				array(
					'title'  => __( 'Region rules', 'advanced-age-verification-popup' ),
					'desc'   => __( 'A different minimum age and check per country, US state or the whole EU. Codes such as GB, US-TX, EU or * for everyone else.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Use region rules', 'advanced-age-verification-popup' ), true ),
						array(
							'table',
							'',
							array(
								array( __( 'Region', 'advanced-age-verification-popup' ), __( 'Minimum age', 'advanced-age-verification-popup' ), __( 'Check', 'advanced-age-verification-popup' ) ),
								array( __( 'European Union (all 27 countries)', 'advanced-age-verification-popup' ), '18', __( 'Date of birth', 'advanced-age-verification-popup' ) ),
								array( 'US-TX', '21', __( 'ID check with provider', 'advanced-age-verification-popup' ) ),
								array( 'GB', '18', __( 'AI face age estimation', 'advanced-age-verification-popup' ) ),
								array( __( 'Everyone else (default rule)', 'advanced-age-verification-popup' ), '18', __( 'Yes / No buttons', 'advanced-age-verification-popup' ) ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Strict content gating', 'advanced-age-verification-popup' ),
					'desc'   => __( 'The page content is not sent to the browser until the visitor has passed, so it can’t be read by hiding the popup.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'Strict gating', 'advanced-age-verification-popup' ), array( __( 'Off (popup only)', 'advanced-age-verification-popup' ), __( 'Every page where the popup shows', 'advanced-age-verification-popup' ), __( 'Only pages I mark (box in the editor)', 'advanced-age-verification-popup' ) ) ),
						array( 'textarea', __( 'Text on the gate page', 'advanced-age-verification-popup' ), __( 'This content is for adults only. Please verify your age to continue.', 'advanced-age-verification-popup' ) ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Geo-Location */
		'geolocation'   => array(
			'icon'     => 'globe',
			'group'    => 'pro',
			'title'    => __( 'Geo-Location', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Show the gate only where the law asks for it, set the age per country and block regions, VPNs and proxies.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Show the gate only to visitors from the countries you choose', 'advanced-age-verification-popup' ),
				__( 'A different minimum age per country', 'advanced-age-verification-popup' ),
				__( 'Block countries, US states or provinces, VPNs, proxies and Tor', 'advanced-age-verification-popup' ),
				__( 'Works with Cloudflare, WooCommerce MaxMind or a free HTTPS lookup', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Geo-location', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Use geo-location', 'advanced-age-verification-popup' ), true ),
						array( 'select', __( 'Location source', 'advanced-age-verification-popup' ), array( __( 'Automatic — Cloudflare, then WooCommerce MaxMind, then GeoJS (recommended)', 'advanced-age-verification-popup' ), __( 'WooCommerce MaxMind GeoLite2 only', 'advanced-age-verification-popup' ), __( 'Cloudflare headers only', 'advanced-age-verification-popup' ), __( 'GeoJS API only (HTTPS, free)', 'advanced-age-verification-popup' ) ) ),
					),
				),
				array(
					'title'  => __( 'Show the gate only in these countries', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Visitors from other countries go straight in — no popup, no lost sales.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'chips', '', array( __( 'United States', 'advanced-age-verification-popup' ), __( 'United Kingdom', 'advanced-age-verification-popup' ), __( 'Germany', 'advanced-age-verification-popup' ), __( 'France', 'advanced-age-verification-popup' ), __( 'Australia', 'advanced-age-verification-popup' ) ) ),
					),
				),
				array(
					'title'  => __( 'Minimum age per country', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'table',
							'',
							array(
								array( __( 'Country', 'advanced-age-verification-popup' ), __( 'Minimum age', 'advanced-age-verification-popup' ) ),
								array( __( 'United States', 'advanced-age-verification-popup' ), '21' ),
								array( __( 'Japan', 'advanced-age-verification-popup' ), '20' ),
								array( __( 'United Kingdom', 'advanced-age-verification-popup' ), '18' ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Block regions', 'advanced-age-verification-popup' ),
					'desc'   => __( 'For places where you are not allowed to sell at all.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Block VPNs, proxies and Tor', 'advanced-age-verification-popup' ), false ),
						array( 'chips', __( 'Blocked countries', 'advanced-age-verification-popup' ), array( __( 'Singapore', 'advanced-age-verification-popup' ), __( 'Thailand', 'advanced-age-verification-popup' ) ) ),
						array( 'chips', __( 'Blocked states / provinces', 'advanced-age-verification-popup' ), array( 'US-UT', 'US-ME' ) ),
						array( 'textarea', __( 'Message on the “Access restricted” screen', 'advanced-age-verification-popup' ), __( 'Sorry, our products are not available in your region.', 'advanced-age-verification-popup' ) ),
						array( 'text', __( 'Redirect blocked visitors to (optional)', 'advanced-age-verification-popup' ), 'https://' ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ WooCommerce */
		'woocommerce'   => array(
			'icon'     => 'cart',
			'group'    => 'pro',
			'title'    => __( 'WooCommerce', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Ask only where it matters: on restricted products, in the cart or at checkout — and keep proof on every order.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Gate single products, categories, tags or shipping classes', 'advanced-age-verification-popup' ),
				__( 'Visitors browse freely and verify when they add to cart or at checkout', 'advanced-age-verification-popup' ),
				__( 'Date of birth at checkout, checked on your server and saved on the order', 'advanced-age-verification-popup' ),
				__( 'Hold orders for review and add an adult-signature notice for couriers', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Where the age check appears', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'options',
							'',
							array(
								array( __( 'Entire website popup', 'advanced-age-verification-popup' ), __( 'The global popup on every page (what you have now).', 'advanced-age-verification-popup' ) ),
								array( __( 'Specific products only', 'advanced-age-verification-popup' ), __( 'The popup appears only on age-restricted product pages.', 'advanced-age-verification-popup' ) ),
								array( __( 'Checkout / cart only', 'advanced-age-verification-popup' ), __( 'Visitors shop freely and verify at checkout.', 'advanced-age-verification-popup' ) ),
								array( __( 'Inline checkout lock', 'advanced-age-verification-popup' ), __( 'The age check sits inside the checkout form itself.', 'advanced-age-verification-popup' ) ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Restricted products', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Pick what needs an age check, or tick “Age restricted” on any product. Thousands of products can be changed at once with the WooCommerce CSV import.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'chips', __( 'Categories', 'advanced-age-verification-popup' ), array( __( 'Wine', 'advanced-age-verification-popup' ), __( 'Spirits', 'advanced-age-verification-popup' ), __( 'E-liquids', 'advanced-age-verification-popup' ) ) ),
						array( 'chips', __( 'Tags', 'advanced-age-verification-popup' ), array( '18+', __( 'nicotine', 'advanced-age-verification-popup' ) ) ),
						array( 'chips', __( 'Shipping classes', 'advanced-age-verification-popup' ), array( __( 'Adult signature', 'advanced-age-verification-popup' ) ) ),
					),
				),
				array(
					'title'  => __( 'Age check at checkout', 'advanced-age-verification-popup' ),
					'desc'   => __( 'The buyer’s date of birth is checked on your server against the oldest age the cart needs and saved on the order. Works with the classic checkout and the Checkout block.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'Date of birth field', 'advanced-age-verification-popup' ), array( __( 'Only when the cart has age-restricted products', 'advanced-age-verification-popup' ), __( 'On every order', 'advanced-age-verification-popup' ), __( 'Off', 'advanced-age-verification-popup' ) ) ),
						array( 'select', __( 'If the buyer is too young', 'advanced-age-verification-popup' ), array( __( 'Do not accept the order (recommended)', 'advanced-age-verification-popup' ), __( 'Accept the order but keep it on hold for my review', 'advanced-age-verification-popup' ) ) ),
						array(
							'table',
							__( 'Minimum age per product or category', 'advanced-age-verification-popup' ),
							array(
								array( __( 'Product or category', 'advanced-age-verification-popup' ), __( 'Minimum age', 'advanced-age-verification-popup' ) ),
								array( __( 'Spirits', 'advanced-age-verification-popup' ), '21' ),
								array( __( 'Wine', 'advanced-age-verification-popup' ), '18' ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Orders, accounts and shipping', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Require an account for restricted products', 'advanced-age-verification-popup' ), true, __( 'No anonymous guest orders, so you can always prove who bought a restricted item.', 'advanced-age-verification-popup' ) ),
						array( 'toggle', __( 'Adult signature required', 'advanced-age-verification-popup' ), true, __( 'Orders with restricted products are tagged so ShipStation and other tools ask for an adult signature.', 'advanced-age-verification-popup' ) ),
						array( 'toggle', __( 'Show it in order emails, the thank-you page and PDF packing slips', 'advanced-age-verification-popup' ), true ),
						array( 'chips', __( 'User roles that skip the gate', 'advanced-age-verification-popup' ), array( __( 'Wholesale customer', 'advanced-age-verification-popup' ), __( 'Verified customer', 'advanced-age-verification-popup' ) ) ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Design & Themes */
		'prodesign'     => array(
			'icon'     => 'palette',
			'group'    => 'pro',
			'title'    => __( 'Design & Themes', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Designer templates, new layouts, fonts, background image or video, animations and your own CSS.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'One-click looks for wine, spirits, vape, CBD, gaming and cigar shops', 'advanced-age-verification-popup' ),
				__( 'Split-screen and bottom-bar layouts', 'advanced-age-verification-popup' ),
				__( 'Self-hosted fonts, background image or video and entrance animations', 'advanced-age-verification-popup' ),
				__( 'Close button, glass effect, corner radius, custom CSS and JavaScript', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Quick start by industry', 'advanced-age-verification-popup' ),
					'desc'   => __( 'One click sets colours, layout, fonts and texts for your kind of shop.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'styles',
							'',
							array(
								array( __( 'Wine cellar', 'advanced-age-verification-popup' ), '#2b0c16', '#8a2b43', '#d4af37' ),
								array( __( 'Bourbon & spirits', 'advanced-age-verification-popup' ), '#1c1208', '#b45309', '#fde68a' ),
								array( __( 'Vape neon', 'advanced-age-verification-popup' ), '#0b0c10', '#66fcf1', '#ffffff' ),
								array( __( 'CBD & wellness', 'advanced-age-verification-popup' ), '#f4f7f5', '#4a6b42', '#2d4a22' ),
								array( __( 'Discreet dark', 'advanced-age-verification-popup' ), '#111827', '#6b7280', '#f9fafb' ),
								array( __( 'Play responsibly', 'advanced-age-verification-popup' ), '#0c1a3a', '#f59e0b', '#ffffff' ),
								array( __( 'Cigar lounge', 'advanced-age-verification-popup' ), '#2a1d14', '#a16207', '#f5e6d3' ),
								array( __( 'Clean light', 'advanced-age-verification-popup' ), '#ffffff', '#0f172a', '#0f172a' ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Layout & animation', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'options',
							__( 'Modal layout', 'advanced-age-verification-popup' ),
							array(
								array( __( 'Centered card', 'advanced-age-verification-popup' ), __( 'Classic centered popup.', 'advanced-age-verification-popup' ) ),
								array( __( 'Split screen', 'advanced-age-verification-popup' ), __( 'Your branding on the left, the check on the right.', 'advanced-age-verification-popup' ) ),
								array( __( 'Compact bottom banner', 'advanced-age-verification-popup' ), __( 'A sleek bar fixed to the bottom of the screen.', 'advanced-age-verification-popup' ) ),
							),
						),
						array( 'select', __( 'Entrance animation', 'advanced-age-verification-popup' ), array( __( 'Zoom in (smooth scale)', 'advanced-age-verification-popup' ), __( 'Slide up from bottom', 'advanced-age-verification-popup' ), __( 'Playful bounce', 'advanced-age-verification-popup' ), __( 'Soft crossfade', 'advanced-age-verification-popup' ) ) ),
						array( 'select', __( 'Typography', 'advanced-age-verification-popup' ), array( __( 'Playfair Display (luxury serif)', 'advanced-age-verification-popup' ), __( 'Inter (modern sans)', 'advanced-age-verification-popup' ), __( 'Oswald (bold condensed)', 'advanced-age-verification-popup' ), __( 'Montserrat (clean geometric)', 'advanced-age-verification-popup' ), __( 'Poppins (friendly rounded)', 'advanced-age-verification-popup' ) ), __( 'Fonts are bundled with Pro, so nothing is loaded from Google.', 'advanced-age-verification-popup' ) ),
						array( 'text', __( 'Fullscreen background image', 'advanced-age-verification-popup' ), __( 'Choose image…', 'advanced-age-verification-popup' ) ),
						array( 'text', __( 'Background video (MP4 loop)', 'advanced-age-verification-popup' ), 'https://' ),
					),
				),
				array(
					'title'  => __( 'Shapes, glass effect and close button', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'number', __( 'Popup corner radius (px)', 'advanced-age-verification-popup' ), '16' ),
						array( 'number', __( 'Button & input corner radius (px)', 'advanced-age-verification-popup' ), '10' ),
						array( 'number', __( 'Background blur', 'advanced-age-verification-popup' ), '6' ),
						array( 'number', __( 'Popup glass translucency (%)', 'advanced-age-verification-popup' ), '92' ),
						array( 'toggle', __( 'Close button / soft exit', 'advanced-age-verification-popup' ), false, __( 'An “X” or a text link under the buttons for visitors who just want to leave.', 'advanced-age-verification-popup' ) ),
					),
				),
				array(
					'title'  => __( 'Developer & agency overrides', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'code', __( 'Custom CSS', 'advanced-age-verification-popup' ), "#avp-popup .avp-title {\n  letter-spacing: .02em;\n}" ),
						array( 'code', __( 'Custom frontend JavaScript', 'advanced-age-verification-popup' ), "document.addEventListener('avp:passed', function () {\n  // your code\n});" ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Security & Lockout */
		'security'      => array(
			'icon'     => 'lock',
			'group'    => 'pro',
			'title'    => __( 'Security & Lockout', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Stop under-age visitors from simply trying again, block bots and keep stored data safe.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Lock out visitors after a failed check, so they can’t just try another birthday', 'advanced-age-verification-popup' ),
				__( 'A signed, server-checked verification that can’t be faked with a cookie', 'advanced-age-verification-popup' ),
				__( 'Cloudflare Turnstile or reCAPTCHA v3 bot protection', 'advanced-age-verification-popup' ),
				__( 'Encrypted ID storage and automatic deletion for GDPR', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Anti-bypass lockout', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Enable strict lockout', 'advanced-age-verification-popup' ), true, __( 'Under-age visitors are locked out instead of being able to change their answer.', 'advanced-age-verification-popup' ) ),
						array( 'number', __( 'Lockout duration (hours)', 'advanced-age-verification-popup' ), '24' ),
						array( 'textarea', __( 'Lockout screen message', 'advanced-age-verification-popup' ), __( 'Access denied. You do not meet the age requirement.', 'advanced-age-verification-popup' ) ),
					),
				),
				array(
					'title'  => __( 'Verification strength', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Strict server-side verification', 'advanced-age-verification-popup' ), true, __( 'Your server signs the pass, so a hand-made cookie does not open the site.', 'advanced-age-verification-popup' ) ),
						array( 'select', __( 'Visitor IP detection', 'advanced-age-verification-popup' ), array( __( 'Automatic (recommended)', 'advanced-age-verification-popup' ), __( 'Direct connection only', 'advanced-age-verification-popup' ), __( 'Always behind Cloudflare', 'advanced-age-verification-popup' ), __( 'Behind another CDN / proxy', 'advanced-age-verification-popup' ) ) ),
						array( 'toggle', __( 'Developer console blocker', 'advanced-age-verification-popup' ), false, __( 'Makes it harder to remove the popup with the browser’s inspect tools.', 'advanced-age-verification-popup' ) ),
						array( 'number', __( 'Maximum age threshold', 'advanced-age-verification-popup' ), '100', __( 'Rejects fake birth years such as 1900.', 'advanced-age-verification-popup' ) ),
					),
				),
				array(
					'title'  => __( 'Bot & spam protection', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'CAPTCHA provider', 'advanced-age-verification-popup' ), array( __( 'Cloudflare Turnstile (recommended, privacy-first)', 'advanced-age-verification-popup' ), __( 'Google reCAPTCHA v3 (invisible)', 'advanced-age-verification-popup' ), __( 'Disabled', 'advanced-age-verification-popup' ) ) ),
						array( 'text', __( 'Site key', 'advanced-age-verification-popup' ), '0x4AAAAAAA••••••' ),
					),
				),
				array(
					'title'  => __( 'Data & privacy', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Encrypt stored ID documents', 'advanced-age-verification-popup' ), true ),
						array( 'number', __( 'Delete ID documents after (days)', 'advanced-age-verification-popup' ), '30' ),
						array( 'number', __( 'Delete compliance log entries after (days)', 'advanced-age-verification-popup' ), '365' ),
						array( 'toggle', __( 'Watermark uploaded IDs with your site name and date', 'advanced-age-verification-popup' ), true ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Schedule & A/B test */
		'schedule'      => array(
			'icon'     => 'calendar',
			'group'    => 'pro',
			'title'    => __( 'Schedule & A/B Test', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Run the gate only at certain times and test two versions of the popup to see which one keeps more visitors.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Run the gate between two dates, on certain days or at certain hours', 'advanced-age-verification-popup' ),
				__( 'A/B test the title, texts, buttons and colour style', 'advanced-age-verification-popup' ),
				__( 'See the pass rate of each version in Analytics', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Schedule', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Use a schedule', 'advanced-age-verification-popup' ), true ),
						array( 'text', __( 'From (date and time)', 'advanced-age-verification-popup' ), '2026-12-01 00:00' ),
						array( 'text', __( 'Until (date and time)', 'advanced-age-verification-popup' ), '2027-01-01 00:00' ),
						array( 'chips', __( 'Days', 'advanced-age-verification-popup' ), array( __( 'Mon', 'advanced-age-verification-popup' ), __( 'Tue', 'advanced-age-verification-popup' ), __( 'Wed', 'advanced-age-verification-popup' ), __( 'Thu', 'advanced-age-verification-popup' ), __( 'Fri', 'advanced-age-verification-popup' ), __( 'Sat', 'advanced-age-verification-popup' ), __( 'Sun', 'advanced-age-verification-popup' ) ) ),
						array( 'text', __( 'Daily from – until', 'advanced-age-verification-popup' ), '18:00 – 06:00' ),
					),
				),
				array(
					'title'  => __( 'A/B test', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Run the A/B test', 'advanced-age-verification-popup' ), true ),
						array( 'select', __( 'Visitors who see B', 'advanced-age-verification-popup' ), array( __( '50% see B, 50% see A', 'advanced-age-verification-popup' ), __( '30% see B, 70% see A', 'advanced-age-verification-popup' ), __( '20% see B, 80% see A', 'advanced-age-verification-popup' ), __( '10% see B, 90% see A', 'advanced-age-verification-popup' ) ) ),
						array( 'text', __( 'Title (version B)', 'advanced-age-verification-popup' ), __( 'Welcome! Are you 21 or older?', 'advanced-age-verification-popup' ) ),
						array( 'select', __( 'Colour style (version B)', 'advanced-age-verification-popup' ), array( __( 'Elegant Winery', 'advanced-age-verification-popup' ), __( 'Same as A', 'advanced-age-verification-popup' ), __( 'Cyber Vape', 'advanced-age-verification-popup' ), __( 'Minimalist CBD', 'advanced-age-verification-popup' ) ) ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Integrations & Access */
		'integrations'  => array(
			'icon'     => 'plug',
			'group'    => 'pro',
			'title'    => __( 'Integrations & Access', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Alerts, weekly reports, webhooks, a REST API, team roles, built-in translations and multisite.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Email and Slack alerts plus a weekly email report', 'advanced-age-verification-popup' ),
				__( 'Signed webhooks for Zapier, Make, n8n or your own app, and a REST API', 'advanced-age-verification-popup' ),
				__( 'Let staff review IDs or see reports without admin rights', 'advanced-age-verification-popup' ),
				__( 'Popup translated into 20+ languages and multisite network settings', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Alerts & weekly report', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'text', __( 'Send to these emails', 'advanced-age-verification-popup' ), 'owner@example.com' ),
						array( 'text', __( 'Slack webhook URL (optional)', 'advanced-age-verification-popup' ), 'https://hooks.slack.com/…' ),
						array( 'toggle', __( 'A customer uploads an ID', 'advanced-age-verification-popup' ), true ),
						array( 'toggle', __( 'Weekly email report', 'advanced-age-verification-popup' ), true ),
					),
				),
				array(
					'title'  => __( 'Webhooks (Zapier, Make, n8n, your own app)', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'text', __( 'Webhook address', 'advanced-age-verification-popup' ), 'https://hooks.zapier.com/…' ),
						array( 'chips', __( 'Events', 'advanced-age-verification-popup' ), array( __( 'Visitor passed', 'advanced-age-verification-popup' ), __( 'Under-age', 'advanced-age-verification-popup' ), __( 'ID approved', 'advanced-age-verification-popup' ), __( 'Order on hold', 'advanced-age-verification-popup' ), __( 'Visitor locked out', 'advanced-age-verification-popup' ) ) ),
						array( 'buttons', '', array( __( 'Add webhook', 'advanced-age-verification-popup' ), __( 'Send test event', 'advanced-age-verification-popup' ) ) ),
					),
				),
				array(
					'title'  => __( 'REST API', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'code', '', "GET /wp-json/avp/v1/status\nGET /wp-json/avp/v1/stats\nGET /wp-json/avp/v1/logs\nGET /wp-json/avp/v1/identity" ),
					),
				),
				array(
					'title'  => __( 'Team access', 'advanced-age-verification-popup' ),
					'fields' => array(
						array(
							'table',
							'',
							array(
								array( __( 'Role', 'advanced-age-verification-popup' ), __( 'Review ID documents', 'advanced-age-verification-popup' ), __( 'View reports & logs', 'advanced-age-verification-popup' ) ),
								array( __( 'Shop manager', 'advanced-age-verification-popup' ), '✓', '✓' ),
								array( __( 'Editor', 'advanced-age-verification-popup' ), '—', '✓' ),
							),
						),
					),
				),
				array(
					'title'  => __( 'Translations & multisite', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'chips', __( 'Popup languages (built in)', 'advanced-age-verification-popup' ), array( 'English', 'Deutsch', 'Français', 'Español', 'Italiano', 'Nederlands', 'Português', 'Svenska', 'Polski', '+12' ) ),
						array( 'toggle', __( 'Network: copy settings to every site', 'advanced-age-verification-popup' ), false ),
						array( 'toggle', __( 'Network: only Super Admins can change the settings', 'advanced-age-verification-popup' ), false ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Rules & Compatibility */
		'compat'        => array(
			'icon'     => 'rules',
			'group'    => 'pro',
			'title'    => __( 'Rules & Compatibility', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Show the popup only on some paths, ask again after a while and work hand in hand with cookie banners and page caches.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Show the popup only on chosen paths such as /shop/*, or everywhere except them', 'advanced-age-verification-popup' ),
				__( 'Ask returning visitors again after 1 to 24 months', 'advanced-age-verification-popup' ),
				__( 'Age check first, cookie banner after — no overlapping popups', 'advanced-age-verification-popup' ),
				__( 'Clears WP Rocket, LiteSpeed, Cloudflare and other caches when you save', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Where the popup shows', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'Show the popup', 'advanced-age-verification-popup' ), array( __( 'Only on the paths below', 'advanced-age-verification-popup' ), __( 'On every page (default)', 'advanced-age-verification-popup' ), __( 'Everywhere except the paths below', 'advanced-age-verification-popup' ) ) ),
						array( 'code', __( 'Paths', 'advanced-age-verification-popup' ), "/shop/*\n/product-category/wine/*" ),
						array( 'text', __( 'Test a link', 'advanced-age-verification-popup' ), home_url( '/shop/' ) ),
					),
				),
				array(
					'title'  => __( 'Ask again', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'Ask returning visitors again after', 'advanced-age-verification-popup' ), array( __( '12 months', 'advanced-age-verification-popup' ), __( 'Never (use the cookie duration)', 'advanced-age-verification-popup' ), __( '1 month', 'advanced-age-verification-popup' ), __( '3 months', 'advanced-age-verification-popup' ), __( '6 months', 'advanced-age-verification-popup' ), __( '24 months', 'advanced-age-verification-popup' ) ) ),
						array( 'toggle', __( 'Check again after every order', 'advanced-age-verification-popup' ), false ),
					),
				),
				array(
					'title'  => __( 'Cookie banner & page cache', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'select', __( 'When both show at the same time', 'advanced-age-verification-popup' ), array( __( 'Age check first, cookie banner after (recommended)', 'advanced-age-verification-popup' ), __( 'Cookie banner on top of the age check', 'advanced-age-verification-popup' ) ) ),
						array( 'toggle', __( 'Clear the page cache when settings are saved', 'advanced-age-verification-popup' ), true ),
					),
				),
				array(
					'title'  => __( 'Hide parts of a page', 'advanced-age-verification-popup' ),
					'desc'   => __( 'Keep the page open but hide one section — a video, a price list, a gallery — until the visitor is verified.', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'chips', '', array( __( 'Gutenberg block “Age restricted”', 'advanced-age-verification-popup' ), __( 'Elementor widget', 'advanced-age-verification-popup' ), '[age_restricted]' ) ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Advanced & Tools */
		'tools'         => array(
			'icon'     => 'tools',
			'group'    => 'pro',
			'title'    => __( 'Advanced & Tools', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Faster loading, cookie control, developer hooks, import / export and a site health check.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Load the popup files only on the pages that need them', 'advanced-age-verification-popup' ),
				__( 'Secure / SameSite cookies, your own cookie name and path', 'advanced-age-verification-popup' ),
				__( 'Import and export all settings between sites', 'advanced-age-verification-popup' ),
				__( 'A health check that finds missing keys, cache problems and open pages', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(
				array(
					'title'  => __( 'Performance & cookies', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'toggle', __( 'Smart asset loading', 'advanced-age-verification-popup' ), true, __( 'CSS and JavaScript load only where the gate can appear.', 'advanced-age-verification-popup' ) ),
						array( 'toggle', __( 'Enforce “Secure” & “SameSite” cookie flags', 'advanced-age-verification-popup' ), true ),
						array( 'text', __( 'Custom cookie name', 'advanced-age-verification-popup' ), 'avp_verified' ),
						array( 'text', __( 'Cookie path', 'advanced-age-verification-popup' ), '/' ),
					),
				),
				array(
					'title'  => __( 'Developer hooks & shortcodes', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'text', __( 'Manual trigger CSS class', 'advanced-age-verification-popup' ), 'avp-open' ),
						array( 'code', '', "[age_restricted]…[/age_restricted]\ndo_action( 'avp_verification_passed', \$method );" ),
					),
				),
				array(
					'title'  => __( 'Import, export & reset', 'advanced-age-verification-popup' ),
					'fields' => array(
						array( 'buttons', '', array( __( 'Export settings', 'advanced-age-verification-popup' ), __( 'Import settings', 'advanced-age-verification-popup' ), __( 'Factory reset', 'advanced-age-verification-popup' ) ) ),
					),
				),
			),
		),

		/* ------------------------------------------------------------------ Reports */
		'compliance'    => array(
			'icon'     => 'report',
			'group'    => 'reports',
			'report'   => 'logs',
			'title'    => __( 'Compliance Logs', 'advanced-age-verification-popup' ),
			'desc'     => __( 'Proof of every check for inspectors, payment providers and card networks — plus a compliance assistant that suggests the right settings for your country and products.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Audit log of every verification with time, country, device and masked IP', 'advanced-age-verification-popup' ),
				__( 'CSV export and a ready-to-send PDF compliance report', 'advanced-age-verification-popup' ),
				__( 'Mandatory “I agree to the terms” box with a record of each agreement', 'advanced-age-verification-popup' ),
				__( 'Compliance assistant: pick your products and country, get the recommended age and check', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(),
		),
		'analytics'     => array(
			'icon'     => 'chart',
			'group'    => 'reports',
			'report'   => 'analytics',
			'title'    => __( 'Analytics', 'advanced-age-verification-popup' ),
			'desc'     => __( 'See how many visitors you keep and where you lose them: pass rate, drop-offs, devices, methods and countries.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Popup views, pass rate, under-age and drop-offs over time', 'advanced-age-verification-popup' ),
				__( 'Breakdown by device, verification method and country', 'advanced-age-verification-popup' ),
				__( 'GA4 and Meta pixel events when a visitor passes', 'advanced-age-verification-popup' ),
				__( 'CSV export and A/B test results', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(),
		),
		'identity'      => array(
			'icon'     => 'id',
			'group'    => 'reports',
			'report'   => 'identity',
			'title'    => __( 'Identity Requests', 'advanced-age-verification-popup' ),
			'desc'     => __( 'A review queue for uploaded ID documents with approve / reject in one click and automatic emails to the customer.', 'advanced-age-verification-popup' ),
			'benefits' => array(
				__( 'Approve or reject IDs one by one or in bulk', 'advanced-age-verification-popup' ),
				__( 'Custom approval and rejection emails with your logo', 'advanced-age-verification-popup' ),
				__( 'Private, encrypted vault with automatic shredding of documents', 'advanced-age-verification-popup' ),
				__( 'AI pre-check notes next to each document', 'advanced-age-verification-popup' ),
			),
			'cards'    => array(),
		),
	);
	return $tabs;
}

/* ------------------------------------------------------------------ Drawing */

/** One read-only control. Controls are disabled and have no name, so they are never submitted or saved. */
function avp_free_pro_field( $f ) {
	$type  = $f[0];
	$label = isset( $f[1] ) ? $f[1] : '';
	$data  = isset( $f[2] ) ? $f[2] : '';
	$desc  = isset( $f[3] ) ? $f[3] : '';

	if ( 'toggle' === $type ) {
		?>
		<div class="avpf-toggle-row">
			<div>
				<p class="avpf-toggle-title"><?php echo esc_html( $label ); ?></p>
				<?php if ( $desc ) : ?><p class="avpf-desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<span class="avpf-switch is-locked" aria-hidden="true"><input type="checkbox" disabled tabindex="-1" <?php checked( (bool) $data ); ?> /><span class="avpf-slider"></span></span>
		</div>
		<?php
		return;
	}

	echo '<div class="avpf-field">';
	if ( '' !== $label ) {
		echo '<span class="avpf-label">' . esc_html( $label ) . '</span>';
	}
	switch ( $type ) {
		case 'select':
			echo '<select class="avpf-input" disabled tabindex="-1" aria-hidden="true">';
			foreach ( (array) $data as $opt ) {
				echo '<option>' . esc_html( $opt ) . '</option>';
			}
			echo '</select>';
			break;
		case 'text':
		case 'number':
			echo '<input type="text" class="avpf-input' . ( 'number' === $type ? ' avpf-input-sm' : '' ) . '" value="' . esc_attr( $data ) . '" disabled tabindex="-1" aria-hidden="true" />';
			break;
		case 'textarea':
			echo '<textarea class="avpf-input" rows="2" disabled tabindex="-1" aria-hidden="true">' . esc_textarea( $data ) . '</textarea>';
			break;
		case 'code':
			echo '<pre class="avpf-code">' . esc_html( $data ) . '</pre>';
			break;
		case 'chips':
			echo '<div class="avpf-chips">';
			foreach ( (array) $data as $chip ) {
				echo '<span>' . esc_html( $chip ) . '</span>';
			}
			echo '<span class="is-add">+ ' . esc_html__( 'Add', 'advanced-age-verification-popup' ) . '</span></div>';
			break;
		case 'buttons':
			echo '<div class="avpf-lbtns">';
			foreach ( (array) $data as $b ) {
				echo '<span class="avpf-btn-ghost is-fake">' . esc_html( $b ) . '</span>';
			}
			echo '</div>';
			break;
		case 'options':
			echo '<div class="avpf-lopts">';
			foreach ( (array) $data as $i => $o ) {
				echo '<div class="avpf-lopt' . ( 0 === $i ? ' is-on' : '' ) . '"><i aria-hidden="true"></i><b>' . esc_html( $o[0] ) . '</b><span>' . esc_html( $o[1] ) . '</span></div>';
			}
			echo '</div>';
			break;
		case 'styles':
			echo '<div class="avpf-lstyles">';
			foreach ( (array) $data as $s ) {
				echo '<div class="avpf-lstyle"><span class="avpf-lsw" style="background:' . esc_attr( $s[1] ) . '"><i style="background:' . esc_attr( $s[3] ) . '"></i><i style="background:' . esc_attr( $s[2] ) . '"></i></span><b>' . esc_html( $s[0] ) . '</b></div>';
			}
			echo '</div>';
			break;
		case 'table':
			$rows = (array) $data;
			$head = array_shift( $rows );
			echo '<div class="avpf-ltable" style="--cols:' . absint( count( $head ) ) . '"><div class="is-head">';
			foreach ( $head as $h ) {
				echo '<span>' . esc_html( $h ) . '</span>';
			}
			echo '</div>';
			foreach ( $rows as $r ) {
				echo '<div>';
				foreach ( $r as $c ) {
					echo '<span>' . esc_html( $c ) . '</span>';
				}
				echo '</div>';
			}
			echo '</div>';
			break;
	}
	if ( $desc && 'toggle' !== $type ) {
		echo '<p class="avpf-desc">' . esc_html( $desc ) . '</p>';
	}
	echo '</div>';
}

/** Banner at the top of each Pro screen. */
function avp_free_pro_banner( $id, $tab ) {
	?>
	<div class="avpf-lockbar">
		<span class="avpf-lockbar-ic"><?php avp_free_icon_e( 'lock', 20 ); ?></span>
		<div>
			<p class="avpf-lockbar-title"><?php esc_html_e( 'This is a preview of Advanced Age Verification Pro', 'advanced-age-verification-popup' ); ?></p>
			<p><?php esc_html_e( 'Look around — these are the real Pro settings. They become available when you install the Pro plugin, and everything you set up here comes with you.', 'advanced-age-verification-popup' ); ?></p>
		</div>
		<a class="avpf-btn-primary" href="<?php echo esc_url( avp_free_pro_link( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Unlock with Pro', 'advanced-age-verification-popup' ); ?> ↗</a>
	</div>
	<?php
}

/** Example report screens (static pictures of the Pro pages, clearly marked as examples). */
function avp_free_pro_report( $kind ) {
	echo '<div class="avpf-card avpf-report" data-pro-card="1">';
	echo '<span class="avpf-example">' . esc_html__( 'Example data', 'advanced-age-verification-popup' ) . '</span>';
	if ( 'analytics' === $kind ) {
		$kpis = array(
			array( __( 'Popup views', 'advanced-age-verification-popup' ), '12,480', '#8b5cf6' ),
			array( __( 'Pass rate', 'advanced-age-verification-popup' ), '91%', '#10b981' ),
			array( __( 'Under-age', 'advanced-age-verification-popup' ), '312', '#ef4444' ),
			array( __( 'Drop-offs', 'advanced-age-verification-popup' ), '806', '#0f172a' ),
		);
		echo '<div class="avpf-kpis">';
		foreach ( $kpis as $k ) {
			echo '<div style="--c:' . esc_attr( $k[2] ) . '"><span>' . esc_html( $k[0] ) . '</span><b>' . esc_html( $k[1] ) . '</b></div>';
		}
		echo '</div>';
		echo '<p class="avpf-label">' . esc_html__( 'Traffic & verification trends', 'advanced-age-verification-popup' ) . '</p>';
		echo '<svg class="avpf-chart" viewBox="0 0 600 160" preserveAspectRatio="none" aria-hidden="true"><path d="M0 120 L60 104 L120 110 L180 80 L240 86 L300 60 L360 70 L420 44 L480 52 L540 30 L600 36" fill="none" stroke="#8b5cf6" stroke-width="3"/><path d="M0 132 L60 120 L120 124 L180 98 L240 102 L300 80 L360 88 L420 64 L480 70 L540 50 L600 56" fill="none" stroke="#10b981" stroke-width="3"/><path d="M0 150 L60 148 L120 149 L180 146 L240 147 L300 144 L360 146 L420 142 L480 144 L540 141 L600 142" fill="none" stroke="#ef4444" stroke-width="2"/></svg>';
		$bars = array(
			array( __( 'Mobile', 'advanced-age-verification-popup' ), 64 ),
			array( __( 'Desktop', 'advanced-age-verification-popup' ), 31 ),
			array( __( 'Tablet', 'advanced-age-verification-popup' ), 5 ),
		);
		$geo  = array(
			array( __( 'United States', 'advanced-age-verification-popup' ), 42 ),
			array( __( 'United Kingdom', 'advanced-age-verification-popup' ), 23 ),
			array( __( 'Germany', 'advanced-age-verification-popup' ), 14 ),
		);
		echo '<div class="avpf-two"><div><p class="avpf-label">' . esc_html__( 'Devices', 'advanced-age-verification-popup' ) . '</p>';
		foreach ( $bars as $b ) {
			echo '<div class="avpf-hbar"><span>' . esc_html( $b[0] ) . '</span><i style="width:' . absint( $b[1] ) . '%"></i><em>' . absint( $b[1] ) . '%</em></div>';
		}
		echo '</div><div><p class="avpf-label">' . esc_html__( 'Countries', 'advanced-age-verification-popup' ) . '</p>';
		foreach ( $geo as $b ) {
			echo '<div class="avpf-hbar"><span>' . esc_html( $b[0] ) . '</span><i style="width:' . absint( $b[1] ) . '%"></i><em>' . absint( $b[1] ) . '%</em></div>';
		}
		echo '</div></div>';
	} elseif ( 'logs' === $kind ) {
		echo '<div class="avpf-lbtns"><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Download CSV report', 'advanced-age-verification-popup' ) . '</span><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Download PDF report', 'advanced-age-verification-popup' ) . '</span><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Compliance assistant', 'advanced-age-verification-popup' ) . '</span></div>';
		$rows = array(
			array( __( 'Date', 'advanced-age-verification-popup' ), __( 'Country', 'advanced-age-verification-popup' ), __( 'Method', 'advanced-age-verification-popup' ), __( 'Device', 'advanced-age-verification-popup' ), __( 'IP (masked)', 'advanced-age-verification-popup' ), __( 'Result', 'advanced-age-verification-popup' ) ),
			array( '2026-11-26 14:02', 'US-CA', __( 'ID check (Stripe)', 'advanced-age-verification-popup' ), __( 'Mobile', 'advanced-age-verification-popup' ), '203.0.113.xxx', __( 'Passed', 'advanced-age-verification-popup' ) ),
			array( '2026-11-26 13:47', 'GB', __( 'Face estimation', 'advanced-age-verification-popup' ), __( 'Desktop', 'advanced-age-verification-popup' ), '198.51.100.xxx', __( 'Passed', 'advanced-age-verification-popup' ) ),
			array( '2026-11-26 13:31', 'DE', __( 'Date of birth', 'advanced-age-verification-popup' ), __( 'Mobile', 'advanced-age-verification-popup' ), '192.0.2.xxx', __( 'Under-age', 'advanced-age-verification-popup' ) ),
			array( '2026-11-26 12:58', 'SE', __( 'Date of birth', 'advanced-age-verification-popup' ), __( 'Tablet', 'advanced-age-verification-popup' ), '203.0.113.xxx', __( 'Passed', 'advanced-age-verification-popup' ) ),
		);
		echo '<div class="avpf-field">';
		avp_free_pro_table( $rows );
		echo '</div>';
	} else {
		$rows = array(
			array( __( 'Customer', 'advanced-age-verification-popup' ), __( 'Document', 'advanced-age-verification-popup' ), __( 'AI pre-check', 'advanced-age-verification-popup' ), __( 'Submitted', 'advanced-age-verification-popup' ), __( 'Status', 'advanced-age-verification-popup' ) ),
			array( 'j.smith@…', __( 'Driving licence', 'advanced-age-verification-popup' ), __( 'Clear photo · 34 years', 'advanced-age-verification-popup' ), __( '5 min ago', 'advanced-age-verification-popup' ), __( 'Pending review', 'advanced-age-verification-popup' ) ),
			array( 'm.berg@…', __( 'Passport', 'advanced-age-verification-popup' ), __( 'Clear photo · 27 years', 'advanced-age-verification-popup' ), __( '1 hour ago', 'advanced-age-verification-popup' ), __( 'Approved', 'advanced-age-verification-popup' ) ),
			array( 'a.lee@…', __( 'ID card', 'advanced-age-verification-popup' ), __( 'Too dark — ask again', 'advanced-age-verification-popup' ), __( 'Yesterday', 'advanced-age-verification-popup' ), __( 'Rejected', 'advanced-age-verification-popup' ) ),
		);
		echo '<div class="avpf-lbtns"><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Approve selected', 'advanced-age-verification-popup' ) . '</span><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Reject selected', 'advanced-age-verification-popup' ) . '</span><span class="avpf-btn-ghost is-fake">' . esc_html__( 'Email & automation settings', 'advanced-age-verification-popup' ) . '</span></div>';
		echo '<div class="avpf-field">';
		avp_free_pro_table( $rows );
		echo '</div>';
	}
	echo '<button type="button" class="avpf-lock-cta">' . wp_kses( avp_free_icon( 'lock', 16 ), avp_free_svg_allowed() ) . ' ' . esc_html__( 'Unlock with Pro', 'advanced-age-verification-popup' ) . '</button>';
	echo '</div>';
}

/** Small read-only table. */
function avp_free_pro_table( $rows ) {
	$head = array_shift( $rows );
	echo '<div class="avpf-ltable" style="--cols:' . absint( count( $head ) ) . '"><div class="is-head">';
	foreach ( $head as $h ) {
		echo '<span>' . esc_html( $h ) . '</span>';
	}
	echo '</div>';
	foreach ( $rows as $r ) {
		echo '<div>';
		foreach ( $r as $c ) {
			echo '<span>' . esc_html( $c ) . '</span>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/** All Pro screens as hidden panes of the settings screen. */
function avp_free_pro_panes() {
	foreach ( avp_free_pro_tabs() as $id => $tab ) {
		?>
		<section id="tab-<?php echo esc_attr( $id ); ?>" class="avpf-pane avpf-pane-locked" data-pane="<?php echo esc_attr( $id ); ?>" data-pro-url="<?php echo esc_url( avp_free_pro_link( $id ) ); ?>" hidden>
			<div class="avpf-pane-head"><h2><?php echo esc_html( $tab['title'] ); ?> <span class="avpf-pro-pill">PRO</span></h2><p><?php echo esc_html( $tab['desc'] ); ?></p></div>
			<?php avp_free_pro_banner( $id, $tab ); ?>
			<ul class="avpf-benefits">
				<?php foreach ( $tab['benefits'] as $b ) : ?>
					<li><?php avp_free_icon_e( 'check', 16 ); ?><?php echo esc_html( $b ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php
			if ( ! empty( $tab['report'] ) ) {
				avp_free_pro_report( $tab['report'] );
			}
			foreach ( $tab['cards'] as $card ) :
				?>
				<div class="avpf-card avpf-lcard" data-pro-card="1">
					<h3><?php echo esc_html( $card['title'] ); ?> <span class="avpf-pro-pill">PRO</span></h3>
					<?php if ( ! empty( $card['desc'] ) ) : ?><p class="avpf-desc avpf-desc-top"><?php echo esc_html( $card['desc'] ); ?></p><?php endif; ?>
					<div class="avpf-lbody" inert>
						<?php
						foreach ( $card['fields'] as $f ) {
							avp_free_pro_field( $f );
						}
						?>
					</div>
					<button type="button" class="avpf-lock-cta"><?php avp_free_icon_e( 'lock', 16 ); ?> <?php esc_html_e( 'Unlock with Pro', 'advanced-age-verification-popup' ); ?></button>
				</div>
			<?php endforeach; ?>
			<div class="avpf-cta avpf-cta-sm">
				<div>
					<h3><?php echo esc_html( sprintf( /* translators: %s: name of a Pro settings screen */ __( 'Get %s with Pro', 'advanced-age-verification-popup' ), $tab['title'] ) ); ?></h3>
					<p><?php esc_html_e( 'One plugin, every Pro feature. Your current popup, texts and colours carry over automatically.', 'advanced-age-verification-popup' ); ?></p>
				</div>
				<a class="avpf-btn-primary avpf-btn-lg" href="<?php echo esc_url( avp_free_pro_link( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'advanced-age-verification-popup' ); ?> ↗</a>
			</div>
		</section>
		<?php
	}
}

/** Sidebar links to the Pro screens. */
function avp_free_pro_nav() {
	$groups = array(
		'pro'     => __( 'Pro features', 'advanced-age-verification-popup' ),
		'reports' => __( 'Pro reports', 'advanced-age-verification-popup' ),
	);
	foreach ( $groups as $g => $label ) {
		echo '<p class="avpf-nav-label">' . esc_html( $label ) . '</p>';
		foreach ( avp_free_pro_tabs() as $id => $tab ) {
			if ( $tab['group'] !== $g ) {
				continue;
			}
			echo '<a href="#tab-' . esc_attr( $id ) . '" class="avpf-nav-link avpf-nav-locked" data-tab="' . esc_attr( $id ) . '">' . wp_kses( avp_free_icon( $tab['icon'] ), avp_free_svg_allowed() ) . '<span>' . esc_html( $tab['title'] ) . '</span><i class="avpf-nav-lock" aria-label="' . esc_attr__( 'Pro', 'advanced-age-verification-popup' ) . '">' . wp_kses( avp_free_icon( 'lock', 13 ), avp_free_svg_allowed() ) . '</i></a>';
		}
	}
}

/** The “unlock” window shown when a Pro setting is clicked. Filled in by admin.js. */
function avp_free_pro_modal() {
	?>
	<div class="avpf-umodal" hidden role="dialog" aria-modal="true" aria-labelledby="avpf-um-title">
		<div class="avpf-um-card">
			<button type="button" class="avpf-um-x" aria-label="<?php esc_attr_e( 'Close', 'advanced-age-verification-popup' ); ?>">×</button>
			<span class="avpf-um-ic"><?php avp_free_icon_e( 'lock', 26 ); ?></span>
			<p class="avpf-eyebrow"><?php esc_html_e( 'Pro feature', 'advanced-age-verification-popup' ); ?></p>
			<h2 id="avpf-um-title"></h2>
			<p class="avpf-um-desc"></p>
			<ul class="avpf-um-list"></ul>
			<div class="avpf-um-btns">
				<a class="avpf-btn-primary avpf-btn-lg avpf-um-go" href="<?php echo esc_url( avp_free_pro_link( 'modal' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Unlock with Pro', 'advanced-age-verification-popup' ); ?> ↗</a>
				<a class="avpf-btn-ghost avpf-um-cmp" href="#tab-pro" data-tab-link="pro"><?php esc_html_e( 'Compare Free vs Pro', 'advanced-age-verification-popup' ); ?></a>
			</div>
			<p class="avpf-um-note"><?php esc_html_e( 'Your current settings carry over automatically.', 'advanced-age-verification-popup' ); ?></p>
		</div>
	</div>
	<?php
}

/** Texts for the unlock window, per Pro screen (passed to admin.js). */
function avp_free_pro_modal_data() {
	$out = array();
	foreach ( avp_free_pro_tabs() as $id => $tab ) {
		$out[ $id ] = array(
			't' => $tab['title'],
			'd' => $tab['desc'],
			'b' => array_values( $tab['benefits'] ),
			'u' => avp_free_pro_link( $id ),
		);
	}
	return $out;
}
