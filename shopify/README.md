# Shopify

Two options.

## Option A: snippet (no app, 2 minutes)

1. Get a free token (see the main README).
2. Online Store > Themes > Edit code > Snippets > Add a new snippet named `notice-facile`, paste `snippet/notice-facile.liquid`.
3. In your product section (for example `sections/main-product.liquid`), where the link should appear:
   `{% render 'notice-facile', token: 'YOUR_TOKEN' %}`
4. Options: `brand: 'Bosch'` (otherwise the product vendor, ignored when it equals your shop name), `model: product.metafields.custom.model` (otherwise the first variant SKU, then the title), `credit: false` to hide the visible credit.

The snippet loads `nf-embed.js` from jsDelivr (npm package `notice-facile-embed`). Pin a version in the URL if you want.

## Option B: theme app extension (theme editor block)

`theme-app-extension/` is the extension of the "Notice Facile" Shopify app: an app block "Product manual" that you add from the theme editor, with settings (text, model source = title / SKU / metafield, fixed brand, search fallback link, credit).

* It is meant to be deployed with the Shopify CLI inside your own app (`shopify app deploy`). The `uid` of our app was removed from `shopify.extension.toml`; the CLI generates yours.
* `assets/notice-facile.js` calls `https://www.notice-facile.com/embed_match.php` (manual lookup) and, when the shop token is not given in the block settings, `https://www.notice-facile.com/shopify-app/jeton.php` (token of the shop, looked up by `*.myshopify.com` domain) and `.../shopify-app/lien.php` (signs the manual URL so it opens without a bot challenge). These two endpoints belong to the hosted Notice Facile app; if you fork, give the token in the block settings and the script works with `embed_match.php` only.
* The "search link when no exact manual is found" option is OFF by default in this repository.
