=== Advanced Age Verification Popup ===
Contributors: yeasin1
Tags: age verification, age gate, woocommerce, adult content, popup
Requires at least: 5.0
Tested up to: 7.1
Stable tag: 1.4.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fast, cache-friendly age verification popup for WordPress and WooCommerce with Yes / No buttons or a Day / Month / Year date-of-birth check.

== Description ==

**Advanced Age Verification Popup** adds a clean, modern age gate to your website in minutes. It is built for shops and sites that sell or show age-restricted content — vape and e-cigarette shops, wine and spirits stores, CBD shops and adult content sites.

A setup wizard walks you through the essentials, a live preview shows every change before you save, and the popup works with every page cache out of the box.

= Free features =

* **Yes / No buttons, date of birth or both** — the date-of-birth check uses separate Day / Month / Year fields in the visitor's own order and language, with the native scroll wheel on phones.
* **Any minimum age** — 18, 21 or any number you need.
* **Setup wizard and live preview** — get set up in under two minutes and see the popup before you save.
* **Test mode** — only administrators see the gate while you set it up.
* **Cache friendly** — works with WP Rocket, LiteSpeed Cache, W3 Total Cache, Cloudflare and server caching.
* **SEO friendly** — search engine crawlers such as Googlebot and Bingbot skip the popup so your pages stay indexed.
* **Colour styles** — five ready-made styles or your own colours, plus your logo and texts.
* **“Remember me”** — visitors choose between the full cookie duration or a single browser session.
* **Skip for logged-in users** — members and customers who are logged in are not asked again.
* **Links in the popup** — link to your terms or privacy policy from the subtitle or warning line with one click, so visitors can read what they agree to. Linked pages open in a new tab and never show the popup.
* **Under-age page** — send visitors who are too young to one of your own pages or any address.
* **Pages without the popup** — keep your privacy policy, terms or contact page open (from the settings screen or the editor of any post, page or product).
* **Verification counter** — see how many visitors passed or were turned away in the last 30 days, plus a small “this week” widget on your WordPress dashboard.
* **One-click “Sorry” page** — create a friendly page for under-age visitors with one click; it is kept free of the popup automatically.
* **Multilingual** — WPML and Polylang support for all popup texts; translation ready.
* **Accessible** — keyboard friendly dialog with focus handling and screen reader labels.
* **Lightweight** — no external requests and no heavy libraries.

= Pro version =

[Advanced Age Verification Pro](https://yeasinwp.com/plugin/advanced-age-verification-pro) is a separate plugin for stores that need stronger compliance tools. Your free settings carry over automatically.

You can look through every Pro screen from the free plugin: the **Pro features** and **Pro reports** sections of the settings sidebar show read-only previews. They are only previews — the free plugin contains no Pro code and nothing in them is saved or run.

**Verification methods**

* ID check with Stripe Identity, Veriff or AgeChecker.Net, with an optional matching selfie.
* EU Digital Identity Wallet and any OpenID Connect provider.
* AI face age estimation on the visitor's device, with a QR code hand-off to the phone and a stronger check (step-up) when the estimate is too close.
* Manual ID document upload with a review queue, plus an optional ID document with the date-of-birth check.
* AI ID pre-check: photo quality and an optional AI reading of the document with your own API key.

**Rules and geo-location**

* A different minimum age and check per country, US state or the whole EU.
* Show the gate only in the countries you choose, and set the age per country.
* Block countries, US states or provinces, VPNs, proxies and Tor.
* Show the popup only on some paths (for example /shop/*), or everywhere except them.
* Strict content gating: page content is only sent after the visitor has passed.
* Hide parts of a page with a Gutenberg block, an Elementor widget or the `[age_restricted]` shortcode.
* Schedule the gate by dates, days and hours, and ask returning visitors again after 1 to 24 months.

**WooCommerce**

* Show the check on the whole site, only on restricted products, only at cart / checkout, or inside the checkout form.
* Restrict products, categories, tags or shipping classes; bulk changes with the WooCommerce CSV import.
* Date of birth at checkout (classic checkout and Checkout block), checked on the server and saved on the order.
* Minimum age per product or category.
* Block or hold orders from buyers who are too young, require an account for restricted products and let some user roles skip the gate.
* Adult-signature notice in order emails, the thank-you page and PDF packing slips.

**Design**

* Quick start looks for wine, spirits, vape, CBD, gaming and cigar shops, and designer templates.
* Centered, split-screen and bottom-bar layouts, entrance animations and self-hosted fonts.
* Background image or video, corner radius, glass effect, close button / soft exit, custom CSS and JavaScript.
* A/B test two versions of the popup.

**Security and privacy**

* Lockout after a failed check, so visitors can't simply try another birthday.
* Signed, server-side verification that can't be faked with a cookie.
* Bot protection with Cloudflare Turnstile or Google reCAPTCHA v3, developer-console blocker and a maximum-age limit.
* Encrypted ID vault with watermarks and automatic deletion of documents and log entries.

**Compliance and reports**

* Audit log of every check, CSV export and a PDF compliance report.
* Compliance assistant that suggests the age and check for your products and country.
* Mandatory terms agreement with a record of each agreement.
* Analytics: pass rate, drop-offs, devices, methods and countries, plus GA4 and Meta pixel events.

**Integrations and tools**

* Email and Slack alerts and a weekly email report.
* Signed webhooks (Zapier, Make, n8n) and a REST API.
* Team access for staff, multisite network settings and the popup translated into 20+ languages.
* Smart asset loading, cookie settings, page-cache clearing, cookie-banner order, import / export and a site health check.
* Priority email support.

== Installation ==

1. Install the plugin from **Plugins → Add New** (search for “Advanced Age Verification Popup”) or upload the zip file.
2. Activate it. The setup wizard opens on the **Age Verification** screen in your admin menu.
3. Choose the minimum age, the verification method, a colour style and your texts.
4. Turn off test mode when you are ready and clear your page cache.

== Frequently Asked Questions ==

= Does it work with WooCommerce? =
Yes. The popup works on every page, including the shop, cart and checkout. The Pro version can limit the gate to certain products or categories and check the date of birth at checkout.

= Does it work with caching plugins? =
Yes. The visitor's verification is checked in the browser, so cached pages work correctly with WP Rocket, LiteSpeed Cache, W3 Total Cache, Cloudflare and others. After changing the popup, clear your page cache once.

= Will the popup hurt my SEO? =
No. Search engine crawlers skip the popup when “Let search engines crawl without the popup” is on (default).

= Can I set the age to 21? =
Yes. Set any minimum age on the General tab or in the setup wizard.

= How do I see the popup while I am logged in? =
Click **Preview** at the top of the settings screen, or turn on test mode — administrators always see the gate in test mode.

= Does the plugin store personal data or contact external services? =
No. The plugin stores a small cookie (`age_verified`) in the visitor's browser to remember the answer. It does not store a date of birth and makes no requests to external services. The optional verification counter only stores daily totals (how many visitors passed and how many were turned away) in your own database — no IP addresses, no personal data. You can turn it off under Behaviour → Count verifications. Links to the documentation, the support forum, WordPress.org reviews and the Pro version are plain links you can choose to open; nothing is loaded from them until you click.

= Can I keep some pages free of the popup? =
Yes. Tick them under Behaviour → Pages without the popup, or use the “Age verification” box in the editor of any post, page or product. These pages stay open after an upgrade to Pro too.

= Can I link to my terms or privacy policy in the popup? =
Yes. On the Popup content tab, use the "+ Terms link", "+ Privacy link" or "+ Custom link" buttons under the subtitle or warning line, or type `{terms}` or `{privacy}` in the text. `{terms}` links to your WooCommerce terms page or a page with a slug such as "terms-and-conditions"; `{privacy}` links to the privacy policy page set in Settings → Privacy. To change the link text, write `{terms|Read our terms}`. Simple HTML links such as `<a href="https://example.com/terms/">our terms</a>` work too. Linked pages open in a new tab and never show the popup.

= Will my settings be kept if I upgrade to Pro? =
Yes. Pro uses the same settings, so your popup keeps working without any setup. If you later delete the free plugin while Pro is installed, your settings are kept.

= Is it translation ready? =
Yes. The plugin uses the text domain `advanced-age-verification-popup`, and the popup texts you enter can be translated with WPML or Polylang.

== Screenshots ==

1. Date-of-birth popup with Day / Month / Year fields.
2. Yes / No popup.
3. Settings: General tab with verification counter and live preview.
4. Settings: Popup content (logo and texts).
5. Settings: Design tab with colour styles.
6. Settings: Behaviour tab with test mode and pages without the popup.
7. Setup wizard.
8. Free vs Pro comparison.
9. Read-only preview of the Pro settings.

== Changelog ==

= 1.4.0 =
* New: Read-only previews of every Advanced Age Verification Pro screen (Verification & Rules, Geo-Location, WooCommerce, Design & Themes, Security & Lockout, Schedule & A/B Test, Integrations & Access, Rules & Compatibility, Advanced & Tools, Compliance Logs, Analytics and Identity Requests) in the settings sidebar. Nothing in a preview is saved or run.
* New: A complete Free vs Pro comparison with a "Preview the settings" link for each Pro feature.
* Tweak: The Pro verification methods on the General tab now open their settings preview.
* Tweak: Removed the large Pro banner and the tour video link from the top of the settings screen, so your settings come first.

= 1.3.1 =
* New: Links in the popup subtitle and warning line, for example to your terms and conditions or privacy policy.
* New: "+ Terms link", "+ Privacy link" and "+ Custom link" buttons under the popup texts.
* New: Smart links `{terms}` and `{privacy}` find your terms and privacy pages automatically; `{terms|Your text}` sets the link text.
* New: Pages linked from the popup never show the popup, so visitors can read them before they agree.
* Tweak: Links in the popup open in a new tab, so the popup is still there when visitors come back.
* Tweak: The live preview shows links as you type.
* Tweak: When the popup opens, keyboard focus goes to the first button instead of a link.
* Security: Popup texts allow only links and simple formatting (bold, italic, line breaks); everything else is removed on save and on display.

= 1.3.0 =
* New: Redesigned settings screen with sidebar navigation, live desktop / mobile preview and a sticky save bar.
* New: Setup wizard that opens after the first activation (also available from the settings header).
* New: Date-of-birth check with separate Day / Month / Year fields in the visitor's own order and language. The calendar library was removed, making the plugin much lighter.
* New: "Both" verification method (Yes / No buttons with a date-of-birth option).
* New: Test mode and an administrator preview link.
* New: Five ready-made colour styles.
* New: Choose one of your own pages as the under-age page.
* New: Pages without the popup (settings screen and an “Age verification” box in the editor).
* New: Verification counter on the General tab (daily totals only, stored on your site, can be turned off).
* New: “Age verification this week” dashboard widget.
* New: One-click “Sorry, come back later” page for under-age visitors.
* New: Free vs Pro comparison page.
* Fix: The popup no longer appears on the under-age page itself.
* Tweak: Larger, easier-to-read settings screen and live preview.
* New: Accessible popup dialog (focus handling, keyboard support and screen reader labels).
* Security: All settings are validated and sanitized on save (verification method, ages, URLs and colours).
* Fix: Apostrophes in popup texts no longer get extra backslashes after saving.
* Fix: Special characters such as "&" in the popup texts are shown correctly.
* Fix: The "Remember me" label now shows the cookie duration you set.
* Fix: If a verification method from the Pro version is stored, the free popup now falls back to the date-of-birth check instead of showing no buttons.
* Tweak: The verification cookie now uses the SameSite and Secure flags.
* Tweak: Removed external font loading and stopped hiding other plugins' notices.
* Tweak: Deleting the plugin removes its settings, except when the Pro version is installed.

= 1.2.0 =
* Major UX Update: Overhauled the admin sidebar with a modern SaaS layout, featuring a dedicated support widget and dynamic cross-sell grid.
* UX Enhancement: Added a sticky "Save Changes" action button to the top header for faster workflow navigation.
* Tweak: Restricted plugin admin notices strictly to the plugin's own settings page to prevent dashboard clutter.

= 1.1.9 =
* Major UI Update: Overhauled the admin dashboard with a modern, responsive full-width layout.

= 1.1.8 =
* Tweak: Allowed the Pro version to run as a standalone plugin.

= 1.1.7 =
* New Feature: AJAX settings saving with toast notifications.

= 1.1.6 =
* Fix: Full cache compatibility by moving the cookie check to the browser.
* New: WPML and Polylang support.

= 1.1.5 =
* Tweak: Better mobile scrolling inside the popup.

= 1.1.4 =
* Fix: Date-of-birth field layout on iOS.

= 1.1.3 =
* New: Settings and upgrade links on the Plugins screen.

= 1.1.2 =
* Fix: Popup re-appearing on cached pages.

= 1.1.1 =
* Tweak: Review request widget in the settings sidebar.

= 1.1.0 =
* New: Redesigned popup, minimum age, SEO crawler bypass, logged-in bypass, "Remember me", colour pickers, logo upload and settings tabs.

= 1.0.1 =
* Compatibility update for WordPress 7.0.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.4.0 =
See every Pro setting in read-only previews and a full Free vs Pro comparison. No changes to your popup.

= 1.3.1 =
Add links to your terms and privacy policy in the popup. Linked pages stay open for visitors.

= 1.3.0 =
New settings design with setup wizard and live preview, a lighter Day / Month / Year date-of-birth check, test mode, and security and bug fixes. Recommended for everyone.