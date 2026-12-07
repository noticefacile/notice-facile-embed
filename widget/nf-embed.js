/*! notice-facile-embed 1.1.0 | MIT | https://github.com/notice-facile/notice-facile-embed
 *
 * Adds a link to the free user manual of a product (hosted on notice-facile.com) on your product pages.
 *
 *   <script src="nf-embed.js" data-nf-token="YOUR_TOKEN" defer></script>
 *   <span data-nf-ref="Bosch GSB 18V-55"></span>
 *
 * For every [data-nf-ref] element the script asks notice-facile.com whether a manual exists for this model in
 * the page language. If so, it inserts a visible link plus a small visible credit "Manuals by Notice Facile"
 * (brand name only, both links rel="nofollow noopener"). If not, nothing is shown. Errors are silent.
 *
 * Script attributes: data-nf-token (required), data-nf-lang (force the language), data-nf-credit="off" (hide the credit).
 * Element attributes: data-nf-ref (brand + model, required), data-nf-label (text before the manual title).
 */
(function () {
  'use strict';
  var script = document.currentScript;
  var token = (script && script.getAttribute('data-nf-token')) || window.NF_EMBED_TOKEN || '';
  if (!token) { return; }

  var BASE = 'https://www.notice-facile.com';
  // Language: explicit data-nf-lang on the script, else the lang attribute of the page, else English.
  var lang = (
    (script && script.getAttribute('data-nf-lang')) ||
    (document.documentElement.getAttribute('lang') || '').slice(0, 2) ||
    'en'
  ).toLowerCase();
  var showCredit = !(script && script.getAttribute('data-nf-credit') === 'off');

  function isNfUrl(u) {
    return typeof u === 'string' && u.indexOf(BASE + '/') === 0;
  }

  function link(href, text, className) {
    var a = document.createElement('a');
    a.href = href;
    a.target = '_blank';
    a.rel = 'nofollow noopener';
    a.className = className;
    a.textContent = text;
    return a;
  }

  function inject(el) {
    var ref = el.getAttribute('data-nf-ref');
    if (!ref || el.getAttribute('data-nf-done')) { return; }
    el.setAttribute('data-nf-done', '1');
    var url = BASE + '/embed_match.php?token=' + encodeURIComponent(token) +
      '&lang=' + encodeURIComponent(lang) + '&ref=' + encodeURIComponent(ref);
    fetch(url, { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.found || !isNfUrl(d.url)) { return; }
        var label = el.getAttribute('data-nf-label');
        el.appendChild(link(d.url, (label !== null ? label : 'Manual: ') + (d.title || ''), 'nf-embed-link'));
        if (showCredit) {
          var small = document.createElement('small');
          small.className = 'nf-embed-credit';
          small.appendChild(document.createTextNode(' · Manuals by '));
          small.appendChild(link(BASE + '/', 'Notice Facile', 'nf-embed-credit-link'));
          el.appendChild(small);
        }
      })
      .catch(function () { /* silent: never break the host page */ });
  }

  function run() {
    var nodes = document.querySelectorAll('[data-nf-ref]');
    for (var i = 0; i < nodes.length; i++) { inject(nodes[i]); }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
})();
