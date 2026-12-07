# notice-facile-embed

Show a link to the **free user manual** of each product on your product pages. Manuals are hosted on [notice-facile.com](https://www.notice-facile.com/), a free library of user manuals in many languages. Nothing is displayed when no manual exists for the model.

```
 Bosch GSB 18V-55
 Cordless combi drill ...
 User manual: Bosch GSB 18V-55 instruction manual  .  Manuals by Notice Facile
```

| Folder | What | License |
|---|---|---|
| [`widget/`](widget) | Generic JavaScript (any shop or CMS), npm package `notice-facile-embed` | MIT |
| [`woocommerce/`](woocommerce) | WordPress plugin "Notice Facile Manuals for WooCommerce" (wordpress.org format) | GPLv2 or later |
| [`shopify/`](shopify) | Liquid snippet, and the theme app extension (app block) | MIT |

You need a free **token** that identifies your shop (no account, no subscription). WooCommerce: one click in the plugin settings. Others: write to valentin@notice-facile.com with your shop address.

## Install

### Any website (widget)

```html
<!-- once, before </body> -->
<script src="https://cdn.jsdelivr.net/npm/notice-facile-embed@1/nf-embed.js" data-nf-token="YOUR_TOKEN" defer></script>

<!-- on each product page, where the link should appear -->
<span data-nf-ref="Bosch GSB 18V-55"></span>
```

Options: `data-nf-lang="de"` on the script (default: the `lang` attribute of the page), `data-nf-credit="off"` on the script (hides the credit line), `data-nf-label="Mode d'emploi : "` on the element. A full page is in [`widget/example.html`](widget/example.html).

### WooCommerce

1. Download `woocommerce/notice-facile-manuals/` (or install "Notice Facile Manuals for WooCommerce" from the WordPress plugin directory once published) and activate it.
2. WooCommerce > Product manuals: tick the consent box, click "Get my token".
3. Choose where the brand and the model are stored (Brands taxonomy, attribute, custom field, SKU, title), where the link appears (tab, below the short description, shortcode `[notice_facile_manual]`), and save.

### Shopify

* Snippet (2 minutes): copy [`shopify/snippet/notice-facile.liquid`](shopify/snippet/notice-facile.liquid) into your theme and add `{% render 'notice-facile', token: 'YOUR_TOKEN' %}` to your product template.
* App block: see [`shopify/README.md`](shopify/README.md).

## Links and credit

The widget adds two links, both visible, both `rel="nofollow noopener"`: the link to the manual (its text is the manual title, for example "Bosch GSB 18V-55 instruction manual") and a small credit "Manuals by Notice Facile" (brand name only, no keywords). No hidden link, no link injected outside the element you placed. The credit can be turned off (`data-nf-credit="off"`; WooCommerce: it is opt-in and off by default, as wordpress.org requires). Links to the manual open the manual page on notice-facile.com without advertising for your visitors; the link carries a `?p=` parameter that identifies the shop that sent the visit.

## FAQ

**Privacy: what is sent, and to whom?**
Widget and Shopify: the visitor's browser requests `https://www.notice-facile.com/embed_match.php` with your token, the language and the product reference (brand + model). Like any request to a third-party server, this exposes the visitor's IP address and the page address (Referer) to notice-facile.com. The request is sent without cookies and no cookie, local storage or fingerprinting is used by the script. WooCommerce: the lookup is done by your server (not the visitor's browser) and cached, so no visitor data is sent at all; see "External services" in [`readme.txt`](woocommerce/notice-facile-manuals/readme.txt). The shop address and contact email are sent once, only when you request a token. There is no analytics or tracking code in this repository. Privacy policy: https://www.notice-facile.com/confidentialite

**Performance?**
The widget is about 3 KB, has no dependency, loads with `defer`, makes one small cached request per product (24 h browser cache) and fails silently: it can never block or break your page. The WooCommerce plugin adds no script at all: the link is in the HTML, the result is cached 7 days (1 day when no manual, 1 hour on error).

**Languages?**
The manual is looked up in the page language (`lang` attribute, or `data-nf-lang`; WooCommerce: site language or a setting). Supported manual languages: fr, en, de, es, it, nl, pt, pl (more are added over time). The plugin interface is translated into fr, de, es, it, nl. Nothing is shown if no manual exists in that language.

**Is it free? Any ads?**
Free, no ads shown to your visitors, no monetization of your traffic.

**My product shows nothing.**
The manual must exist on notice-facile.com for this exact model and language. WooCommerce has a coverage dashboard listing the products without manual; tell us which ones matter, they can often be added.

## Development

```
npx eslint@8 --no-eslintrc -c .eslintrc.json widget/nf-embed.js
find woocommerce -name '*.php' -exec php -l {} \;
```
CI: `.github/workflows/lint.yml`. Publication notes: [`docs/PUBLISHING.md`](docs/PUBLISHING.md). Contact: valentin@notice-facile.com.
