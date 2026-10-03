=== Advanced Age Verification Popup ===
Contributors: yeasin1
Tags: age verification, adult content, popup, age gate, woocommerce
Requires at least: 5.0
Tested up to: 7.1
Stable tag: 1.1.8
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add an age verification popup with Yes/No and Date of Birth check for WooCommerce or adult sites.

== Description ==

**Advanced Age Verification Popup** is a powerful, lightweight, and heavily customizable WordPress plugin that allows you to add a modern age verification popup to your website. Ideal for websites selling age-restricted products like vaping supplies, alcohol, CBD, or adult content.

### Premium Key Features (100% Free)

* **100% Cache Friendly:** Works flawlessly out-of-the-box with WP Rocket, LiteSpeed, W3 Total Cache, and Cloudflare. No complex configuration needed!
* **Multilingual Support (WPML/Polylang):** Fully integrated with WPML and Polylang! Translate your custom titles, subtitles, and button text directly from your String Translation dashboard.
* **Dynamic Minimum Age:** Set the required age to 18, 21, or any custom number.
* **SEO Friendly (Crawler Bypass):** Automatically detects Googlebot, Bing, etc., and hides the popup so your SEO ranking is never negatively impacted!
* **Multiple Verification Methods:** Choose between Yes/No Buttons, Date of Birth (Calendar), or Both.
* **Custom Color Picker:** Fully customize the background, buttons, and text colors from the backend to match your theme.
* **"Remember Me" Consent:** Let users opt-in to a 30-day cookie, or opt-out for a single-session cookie.
* **Bypass Logged-in Users:** Avoid annoying administrators by hiding the popup when logged in.
* **Modern UI:** Features a sleek glassmorphism aesthetic with smooth CSS animations.
* **Custom Logo Upload:** Use the native WordPress Media Uploader.
* **Redirect Underage Users:** Send failed verifications to a custom URL.
* **WooCommerce Compatible:** Works perfectly on all pages and is highly responsive for mobile devices.

### 🚀 Pro Features Available Now!

* **Manual Identity Verification (KYC):** Enforce strict compliance by requiring users to upload a photo of their ID (NID, Passport, Driver's License) alongside their Date of Birth. Admins receive beautiful HTML email notifications with attachments and can review/approve users via a backend Lightbox. Approvals send a "Magic Link" that instantly grants the user access!
* **Strict Anti-Bypass Lockout (Underage Honeypot):** Stop teenagers from simply clicking "Back" and faking their age. Failed age checks instantly drop a 24-hour cookie and IP-based lockout to physically block underage users from returning.
* **Frictionless Inline WooCommerce Checkout:** Hate homepage popups? Embed the age verification directly into your WooCommerce checkout page. Customers can browse your store freely, but the payment form remains completely locked until their age is verified.
* **Secure Legal Vault & ID Watermarking:** Automatically stamp uploaded IDs with your site name and the current date to prevent reuse. Documents are safely moved to a hidden, `.htaccess`-protected vault for secure legal compliance storage.
* **Geo-Location & Country-Based Rules:** Set different minimum ages per country (e.g., US:21, UK:18) and completely block or redirect visitors from specific countries or illegal US states.
* **Advanced WooCommerce Integrations:** Apply the age gate strictly to specific product categories or product IDs, protect cart/checkout stages, and automatically bypass verification for past verified customers.
* **Premium Design & Templates:** Instantly apply 1-click aesthetic themes (Winery, Cyber Vape, Minimalist CBD), pick custom Google Fonts, and add full-screen background images or looping MP4 background videos.
* **Terms & Conditions Compliance:** Force visitors to check a mandatory terms/privacy agreement box before they are allowed to verify and enter the website.
* **Legal Audit Trail Logging:** Securely log the IP addresses, timestamps, and countries of successful entries into a lightweight custom database table, complete with 1-click CSV exporting for state audits.
* **Analytics & Marketing Pixels:** Track views, passes, and drop-off rates on an interactive Chart.js dashboard, and fire native conversion events directly into GA4 and Meta Pixel for razor-sharp ad retargeting.
* **Developer & Agency Tools:** Export your perfect settings configuration into a clean JSON file to deploy instantly on other client sites, and customize cookie prefixes to easily bypass aggressive server caching.

### Use Cases

* Vape and E-Cigarette Shops
* Alcohol, Wine, and Spirits Stores
* CBD / Cannabis Dispensaries
* Adult Content Sites

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory, or install it directly from the WordPress Plugin Repository.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Settings > Age Verification** to configure your popup.
4. Set your colors, text, logo, and choose the verification method.
5. Save changes and you are done!

== Frequently Asked Questions ==

= Does it work with WooCommerce? =
Yes, the plugin works perfectly on all pages, including WooCommerce shop, cart, and checkout pages.

= Will this popup hurt my SEO? =
No! Version 1.1.0 introduces a smart "Crawler Bypass" feature that prevents search engines (like Googlebot) from seeing the popup, ensuring your site gets indexed correctly.

= Can I change the age limit from 18 to 21? =
Yes! You can set a custom dynamic Minimum Age requirement directly in the General Settings tab.

= Does this plugin support translations? =
Yes, it is translation-ready and officially supports WPML, Polylang, and Loco Translate.

== Screenshots ==

1. Frontend Yes/No verification popup.
2. Frontend Date of Birth verification calendar popup.
3. Pro: Identity verification (KYC) document upload popup.
4. Admin settings: Text and Images customization tab.
5. Admin settings: Colors and Styling tab.
6. Admin settings: Advanced configuration tab.
7. Pro feature discovery and landing page inside the dashboard.
8. Pro: Geo-Location and country-based targeting rules.
9. Pro: WooCommerce inline checkout and product category rules.
10. Pro: Premium design themes and templates.
11. Pro: Strict security and anti-bypass lockout settings.
12. Pro: Compliance audit logging and secure legal vault.

== Changelog ==

= 1.1.8 =
* Tweak: Re-engineered the core to allow the Pro version to function as a 100% standalone, independent plugin.
* Tweak: Added smart fallback logic to prevent accidental redirect loops when switching between verification methods and plugin licenses.
* Tweak: Minor UI layout adjustments to support wider monitors in the settings panel.

= 1.1.7 =
* New Feature: Added seamless AJAX settings saving. Your configuration now saves instantly without page reloads, accompanied by a modern premium toast notification.
* Tweak: Completely redesigned the internal Pro landing page to match the clean, modern SaaS aesthetic of the settings dashboard.
* Tweak: Removed the "Support Development" sidebar widget to provide a cleaner, distraction-free interface.
* Tweak: Updated external links to open safely in new tabs.

= 1.1.6 =
* Bug Fix: 100% Cache Compatibility! Moved the cookie check to client-side JavaScript so the popup works flawlessly with WP Rocket, LiteSpeed, and Cloudflare out of the box.
* Tweak: Maxed out the popup's z-index to ensure it always sits on top of aggressive cookie banners and chat widgets.
* New Feature: 100% WPML & Polylang Compatibility! Added a `wpml-config.xml` file and text domain loading so you can easily translate your custom admin settings (titles, buttons) directly from your String Translation dashboard.
* Tweak: Added interactive "Feature Discovery" premium blur tabs to the settings panel to preview Pro capabilities.

= 1.1.5 =
* Tweak: Reorganized the admin dashboard to move heavy Pro modules (Identity, Analytics, Compliance) into dedicated sidebar submenus for a much cleaner workspace.
* Tweak: Optimized mobile responsiveness and added native internal scrolling for the popup UI on smaller screens (iPhone SE, etc.).
* Pro: Added full architecture support for Strict Anti-Bypass Lockouts (Underage Honeypot), Frictionless Inline WooCommerce Checkout, and Secure Document Vault with Auto-Watermarking.

= 1.1.4 =
* Bug Fix: Fixed a critical responsive layout issue on iOS (iPhone/Safari) where the Date of Birth calendar input would break out of its container and trigger unwanted screen auto-zooming.
* Tweak: Streamlined the admin settings interface. When the Pro plugin is active, settings tabs intelligently merge into a unified "General" view for a cleaner workspace.
* Pro: Added full architecture support for the new Manual KYC Identity Verification module (Global ID uploads, Admin Lightbox Review, HTML Emails, and Magic Link approvals).

= 1.1.3 =
* New: Added an elegant "Get Pro" tab in the settings menu to showcase upcoming premium features.
* New: Added quick "Settings" and "Upgrade to Pro" action links on the WordPress Plugins page.
* Tweak: Added internal developer hooks (filters and actions) to allow future Pro extensibility.
* Tweak: Updated frontend JavaScript to better handle cookie pathing in strictly cached environments.

= 1.1.2 =
* Bug Fix: Added client-side cookie detection to fix popup re-appearing on cached pages.

= 1.1.1 =
* Tweak: Added a "Review us on WordPress" request widget to the settings page sidebar.
* Tweak: Optimized plugin repository assets (changed banner format from PNG to JPG for better performance).

= 1.1.0 =
* Major UI Redesign: Added modern glassmorphism aesthetic and smooth CSS animations.
* New Feature: Dynamic Minimum Age limit (e.g., 18, 21+).
* New Feature: SEO Crawler Bypass (Googlebot friendly).
* New Feature: Logged-in User Bypass.
* New Feature: "Remember Me" checkbox for user cookie consent.
* New Feature: Custom Color Pickers in the backend to match any theme.
* Tweak: Replaced browser alerts with inline smooth error messages.
* Tweak: Added native WordPress Media Uploader for the logo.
* Tweak: Organized backend settings into clean navigational tabs.
* Compatibility: Tested up to WordPress 7.1 and requires PHP 7.4.

= 1.0.1 =
* Compatibility update for WordPress 7.0.
* Increased minimum PHP requirement to 7.4.

= 1.0 =
* Initial release.
* Added Yes/No verification.
* Added Date of Birth verification with Flatpickr.
* Customizable settings in WordPress admin.
* Cookie storage for verified users.

== Upgrade Notice ==

= 1.1.8 =
Update to 1.1.8 to ensure seamless compatibility with the new standalone Advanced Age Verification Pro version. 

= 1.1.6 =
Crucial update to fix conflicts with caching plugins (WP Rocket, LiteSpeed), aggressive cookie banners, and introduces official support for WPML and Polylang multilingual plugins. Please update to ensure your age gate runs flawlessly!

= 1.1.5 =
Important updates to mobile scrolling responsiveness and dashboard organization, alongside new hooks for Pro features (Lockout, Inline Checkout, Secure Vault).