=== Notice Facile Manuals for WooCommerce ===
Contributors: noticefacile
Tags: user manual, product manual, instructions, woocommerce, product page
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows a "User manual" link on your product pages, pointing to the free manual of the exact model on notice-facile.com.

== Description ==

Customers often ask for the user manual before or after buying. This plugin adds, on each product page, a link to the free user manual of the same model on [notice-facile.com](https://www.notice-facile.com/), a free library of user manuals in many languages.

* No code to write: install, get your free token in one click, choose where the link appears.
* The manual is matched on the server, by brand and model, and the link is part of the page HTML (no script added to your pages).
* Products without a manual show nothing at all.
* Results are cached per product: 7 days when a manual was found, 1 day when none was found, 1 hour when notice-facile.com could not be reached. A product page triggers a request only when its cached result has expired.
* Visitors who follow the link see the manual without advertising.
* A coverage dashboard tells you which of your products have a manual and which do not.

Settings:

* **Brand**: Brands taxonomy (product_brand), a product attribute (for example pa_brand or pa_marque), a custom field, or the same brand for every product.
* **Model**: SKU, a product attribute, a custom field (for example an MPN field) or the product title.
* **Placement**: a "User manual" tab, below the short description, or anywhere with the `[notice_facile_manual]` shortcode (`[notice_facile_manual id="123"]` outside a product page).
* **Label** and **language** of the manuals (the site language by default).

* **Credit** (optional, off by default): a small visible "Manuals by Notice Facile" line next to the link.

The link uses `rel="nofollow"`.

== External services ==

This plugin connects to the notice-facile.com service, operated by Notice Facile, to find the manual of your products. Nothing is sent until the administrator has entered or requested a token.

1. **Token request** (`https://www.notice-facile.com/embed_inscription.php`), only when the administrator clicks "Get my token" and has ticked the consent box. Data sent: the shop address, the contact email typed in the form, the platform ("woocommerce") and the plugin version. The address of the server making the request is also recorded, to limit abuse.
2. **Manual lookup** (`https://www.notice-facile.com/embed_match.php`), on the front end, when a product page is displayed and no cached result exists (at most once per product every 7 days when a manual was found, once a day when none was found, once an hour when the service could not be reached). Data sent: the shop token, the brand and model of the product (as configured in the settings), the language, the address of the product page (as Referer), the address of the shop (in the User-Agent) and the address of the server making the request. No data about your visitors or customers is sent.
3. **Coverage dashboard** (`https://www.notice-facile.com/embed_couverture.php`), opened in a new tab only when the administrator clicks "Open my coverage dashboard".

Terms of use: https://www.notice-facile.com/cgu
Privacy policy: https://www.notice-facile.com/confidentialite

== Installation ==

1. Install and activate the plugin (WooCommerce must be active).
2. Go to WooCommerce > Product manuals, check the shop address and email, tick the consent box and click "Get my token".
3. Choose where the brand and the model of your products are stored and where the link should appear, then save.

== Frequently Asked Questions ==

= Does it slow down my product pages? =

No in normal use. The manual is looked up once per product, then cached for 7 days (1 day when there is no manual). If notice-facile.com cannot be reached, the page is displayed without the link and the lookup is retried one hour later.

= Nothing appears on my product pages =

Check that a token is saved, that the brand and the model fields chosen in the settings are filled in for the product, and that a manual exists on notice-facile.com for this model in the language of your shop. After changing the settings, the cache is cleared automatically.

= Which field should I use for the model? =

The manufacturer model reference (for example "GSB 18V-55" or "ECAM 22.110"). If your SKU is an internal code, use an attribute or a custom field holding the model, or the product title.

= Is it free? =

Yes. No account and no subscription are needed.

= Is it an SEO plugin? =

No. The link helps your customers find the manual. It uses rel="nofollow".

= What happens on uninstall? =

The plugin settings are deleted. Cached results expire on their own.

== Screenshots ==

1. The "User manual" tab on a product page.
2. The link below the short description.
3. The settings page with the "Get my token" button.
4. The coverage dashboard.

== Changelog ==

= 1.1.0 =
* New optional visible credit "Manuals by Notice Facile" (off by default, brand name only, rel=nofollow).
* Translations bundled in /languages.

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.1.0 =
Adds an optional credit setting. Nothing changes unless you tick it.
