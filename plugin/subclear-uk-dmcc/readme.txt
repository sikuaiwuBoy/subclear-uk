=== SubClear UK — DMCC Subscription Checkout & Cancellation Guard for WooCommerce ===
Contributors: ysff2036
Tags: woocommerce, dmcc, uk, subscriptions, compliance
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

UK DMCC Act (SI 2026/1365) checkout key pre-contract summary box, explicit recurring consent button, online cancellation hub, and statutory reminder schedule for WooCommerce.

== Description ==

**SubClear UK** helps UK WooCommerce stores implement the practical storefront requirements of the **Digital Markets, Competition and Consumers (DMCC) Act 2024** subscription contract rules (SI 2026/1365, effective 1 January 2027).

Everything runs locally inside your WordPress installation with zero third-party SaaS connections or external scripts.

= Included in Free Core =
* **Key Pre-Contract Information Summary Box (DMCC s. 256 / Schedule 23)** — displayed directly above the WooCommerce checkout button whenever a subscription item is in the cart, summarizing trader name, recurring charge & frequency, trial terms, 14-day cooling-off rights, and online cancellation link.
* **Explicit Recurring Payment Button & Consent (DMCC s. 257)** — makes the recurring payment obligation unmistakable on the order button and optionally requires a non-pre-ticked acknowledgment checkbox, logging a UTC timestamp in WooCommerce order meta (HPOS compatible).
* **Online Cancellation Hub (`[subclear_cancel_hub]`, DMCC s. 260)** — embed on any WordPress page to let UK subscribers cancel directly online without phone traps, sending durable email confirmation to both customer and store admin and recording a local audit trail.
* **Statutory Reminder Schedule Preview (DMCC s. 258–259)** — shows exact initial cooling-off, post-trial conversion, 6-month periodic, and annual pre-renewal reminder milestones inside `WooCommerce > SubClear UK`.

= Compatibility =
* WooCommerce High-Performance Order Storage (HPOS) compatible.
* Works alongside WooCommerce Subscriptions, Subscriptions for WooCommerce (WP Swings), YITH WooCommerce Subscription, or custom recurring products via the `_subclear_uk_recurring` meta key.

= Important Notice =
This plugin provides technical checkout, disclosure, and cancellation workflow tooling. It does not constitute legal advice; UK merchants should verify final wording with their own legal adviser.

== Installation ==

1. Upload the `subclear-uk-dmcc` folder to `/wp-content/plugins/` or install the ZIP via `Plugins > Add New > Upload Plugin`.
2. Activate the plugin through the `Plugins` menu in WordPress.
3. Open `WooCommerce > SubClear UK (DMCC)` to set your trader name, billing cycle summary, and online cancellation page URL.
4. Create a WordPress page containing `[subclear_cancel_hub]` and link it in your settings and store footer.

== Frequently Asked Questions ==

= Does this plugin send customer data to an external server? =
No. All checkout disclosures, order meta timestamps, emails (via WordPress `wp_mail`), and cancellation logs remain strictly inside your own WordPress database.

= Does it work with WooCommerce HPOS? =
Yes. HPOS compatibility is explicitly declared and order consent metadata uses the WooCommerce CRUD API (`update_meta_data` / `save`).

== Changelog ==

= 1.0.0 =
* Initial release with Key Pre-Contract Information checkout box, explicit recurring consent & button label, `[subclear_cancel_hub]` online cancellation form with email confirmation & audit log, and statutory DMCC reminder calculator.
