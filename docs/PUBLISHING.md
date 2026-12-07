# Publication material

## wordpress.org (plugin "Notice Facile Manuals for WooCommerce", slug notice-facile-manuals)

Short description (150 characters max):
> Shows a "User manual" link on your WooCommerce product pages, pointing to the free manual of the exact model on notice-facile.com.

Long description: see `woocommerce/notice-facile-manuals/readme.txt` (Description, External services, FAQ, Changelog).
Tags (5 max): user manual, product manual, instructions, woocommerce, product page.
Assets for the SVN `/assets` folder: `woocommerce/assets-wordpress-org/`. Do NOT ship them inside the plugin zip.
Release: copy `woocommerce/notice-facile-manuals/` to SVN `trunk/`, then `svn cp trunk tags/1.1.0`.
Guideline 10 (no "powered by" link by default): the credit is opt-in in this plugin.

## npm (package `notice-facile-embed`, folder `widget/`)

Keywords: user-manual, product-manual, instruction-manual, owner-manual, manuals, product-page, ecommerce, woocommerce, shopify, widget, embed, notice-facile, pdf-manual, i18n.
Publish: `cd widget && npm publish --access public` (requires npm login by the owner). The file is then served by jsDelivr/unpkg.

## Announcement text (short)

> notice-facile-embed is open source: a tiny script, a WooCommerce plugin and a Shopify snippet that add a link to the free user manual of each product on your product pages. Free, no sign-up beyond a token, no ads and no tracking of your visitors, nothing shown when no manual exists. Manuals in 8+ languages. MIT / GPLv2+. https://github.com/notice-facile/notice-facile-embed

French version:
> notice-facile-embed est open source : un script minuscule, une extension WooCommerce et un snippet Shopify qui ajoutent sur vos fiches produits un lien vers la notice gratuite du modèle. Gratuit, sans publicité, aucun suivi de vos visiteurs, rien ne s'affiche si la notice n'existe pas.
