# Changelog

## 1.1.0 - 2026-12-07

First public release of the repository (code previously distributed from notice-facile.com).

* widget: visible credit "Manuals by Notice Facile" (brand name only, rel="nofollow noopener"), `data-nf-credit="off"` to hide it.
* widget: `data-nf-lang` on the script now takes priority over the page `lang` (it was ignored before); default language `en`.
* widget: the returned URL is checked (must start with https://www.notice-facile.com/), requests sent without cookies.
* woocommerce: optional credit setting (off by default, as wordpress.org requires). Translations are provided by translate.wordpress.org (no bundled `languages/`).
* shopify: credit setting (off by default), "search link when no exact manual" stays ON by default (as in the published app), token-only snippet added.

## 1.0.0 - 2026-11

Initial versions: `nf-embed.js` (13/11/2026), WooCommerce plugin 1.0.0, Shopify theme app extension.
