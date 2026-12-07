/*! notice-facile.com — script d'integration des notices (13/11/2026).
 * Pose sur une fiche produit :
 *   <script src="https://www.notice-facile.com/nf-embed.js" data-nf-token="VOTRE_JETON"></script>
 *   <span data-nf-ref="MARQUE MODELE"></span>   (la ou on veut le lien ; data-nf-label optionnel)
 * Pour chaque element [data-nf-ref], on cherche la notice du modele et, si elle existe dans la langue de la page,
 * on injecte un lien vers notice-facile (sans publicite pour le visiteur). Lien en rel="nofollow" : c'est un lien
 * de widget, on respecte les consignes des moteurs (pas d'ancre optimisee imposee a grande echelle). */
(function () {
  var s = document.currentScript;
  var token = (s && s.getAttribute('data-nf-token')) || window.NF_EMBED_TOKEN || '';
  if (!token) { return; }
  var base = 'https://www.notice-facile.com';
  // 07/12/2026 : data-nf-lang (posé par le partenaire) prime sur la langue de la page, comme promis sur
  // /integration-notices.html ; à défaut, langue de la page, puis français.
  var lang = ((s && s.getAttribute('data-nf-lang'))
             || (document.documentElement.getAttribute('lang') || '').slice(0, 2) || 'fr').toLowerCase();

  function inject(el) {
    var ref = el.getAttribute('data-nf-ref');
    if (!ref || el.getAttribute('data-nf-done')) { return; }
    el.setAttribute('data-nf-done', '1');
    var u = base + '/embed_match.php?token=' + encodeURIComponent(token)
          + '&lang=' + encodeURIComponent(lang) + '&ref=' + encodeURIComponent(ref);
    // Sans cookies ; lien posé seulement s'il pointe bien vers notice-facile.com (07/12/2026).
    fetch(u, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d || !d.found || typeof d.url !== 'string' || d.url.indexOf(base + '/') !== 0) { return; }
      var a = document.createElement('a');
      a.href = d.url;
      a.target = '_blank';
      a.rel = 'nofollow noopener';
      a.className = 'nf-embed-link';
      var label = el.getAttribute('data-nf-label');
      a.textContent = (label !== null ? label : 'Notice : ') + (d.title || '');
      el.appendChild(a);
    }).catch(function () { /* silencieux : ne jamais casser la page du partenaire */ });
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
