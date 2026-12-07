/* Notice Facile pour Shopify : lien vers la notice du produit (notice-facile.com).
   23/11/2026 : le bloc arrive avec un lien de repli (recherche notice-facile.com) déjà écrit dans le HTML ;
   ce script le remplace par le lien EXACT quand notice-facile.com a la notice du modèle. Sans jeton dans le
   métachamp (page de l'appli jamais ouverte), il le demande au serveur par le domaine myshopify de la boutique.
   Dans l'éditeur de thème, il écrit dans l'encadré d'aperçu ce qu'il a trouvé.
   Lien en nofollow : c'est un service rendu aux clients de la boutique, pas un lien publicitaire. */
(function () {
  var BASE = 'https://www.notice-facile.com';
  // Libellé du lien exact dans la langue de la boutique (réglage « Texte du lien » laissé vide).
  var LIBELLES = {
    fr: "Notice et mode d'emploi", en: 'User manual', de: 'Bedienungsanleitung',
    es: 'Manual de instrucciones', it: "Manuale d'uso", nl: 'Handleiding',
    pt: 'Manual de instruções', pl: 'Instrukcja obsługi'
  };
  // Lignes d'état de l'aperçu (éditeur de thème seulement) : français ou anglais.
  var ETATS = {
    fr: { trouve: 'Notice exacte trouvée : ', repli: "Pas de notice exacte pour ce modèle : le lien de recherche ci-dessus s'affiche sur la boutique.",
          cache: "Pas de notice exacte pour ce modèle : rien ne s'affichera sur la boutique (lien de recherche désactivé).",
          jeton: 'Jeton de la boutique : ', sansjeton: 'Jeton de la boutique indisponible pour le moment (nouvel essai au prochain chargement).' },
    en: { trouve: 'Exact manual found: ', repli: 'No exact manual for this model: the search link above is shown on the storefront.',
          cache: 'No exact manual for this model: nothing will be shown on the storefront (search link turned off).',
          jeton: 'Store token: ', sansjeton: 'Store token not available right now (retried on next load).' }
  };
  var jetonBoutique = null;

  function reference(marque, modele) {
    marque = (marque || '').trim();
    modele = (modele || '').trim();
    // « Bosch » + « Bosch WAN28208FF » : la marque n'est pas répétée.
    if (!marque || modele.toLowerCase().indexOf(marque.toLowerCase()) !== -1) return modele;
    return marque + ' ' + modele;
  }

  // Mots qui ressemblent à une référence de modèle : lettres ET chiffres, au moins 4 signes
  // (« WW90T534DAW », « HD9252/70 »), pas « 9 kg » ni « 2024 ».
  function referencesDuTexte(texte) {
    var vus = {}, refs = [];
    (texte || '').split(/[\s,;()[\]]+/).forEach(function (m) {
      m = m.replace(/^[-–.]+|[-–.:]+$/g, '');
      if (m.length >= 4 && /[a-z]/i.test(m) && /\d/.test(m) && !vus[m.toLowerCase()]) {
        vus[m.toLowerCase()] = 1;
        refs.push(m);
      }
    });
    return refs.slice(0, 2);
  }

  // Jeton : celui du métachamp, sinon demandé une fois par page au serveur.
  function jeton(el) {
    var j = el.getAttribute('data-nf-token');
    if (j) return Promise.resolve(j);
    if (!jetonBoutique) {
      var shop = el.getAttribute('data-nf-shop') || '';
      jetonBoutique = fetch(BASE + '/shopify-app/jeton.php?shop=' + encodeURIComponent(shop), { credentials: 'omit' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) { return d && d.ok && d.jeton ? d.jeton : ''; })
        .catch(function () { return ''; });
    }
    return jetonBoutique;
  }

  function cherche(j, langue, ref) {
    var url = BASE + '/embed_match.php?token=' + encodeURIComponent(j) +
      '&lang=' + encodeURIComponent(langue) + '&ref=' + encodeURIComponent(ref);
    return fetch(url, { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        return d && d.found && d.url && /^https:\/\/www\.notice-facile\.com\//.test(d.url) ? d : null;
      })
      .catch(function () { return null; });
  }

  // Références soumises, de la plus précise à la plus large ; le service exige le modèle exact.
  function essais(el) {
    var marque = el.getAttribute('data-nf-brand');
    var modele = el.getAttribute('data-nf-model');
    var sku = el.getAttribute('data-nf-sku');
    var source = el.getAttribute('data-nf-source');
    var liste = [];
    if (source === 'title') {
      // Titre (« Lave-linge Samsung WW90T534DAW 9 kg ») : d'abord les mots qui ressemblent à une
      // référence, puis le SKU s'il en a l'air, puis le titre entier.
      referencesDuTexte(modele).forEach(function (m) { liste.push(reference(marque, m)); });
      // SKU qui a l'air d'une référence (« ECAM 22.110 », « GSB 18V-55 ») ; pas un code interne « 1042 ».
      if (sku && sku.length >= 4 && /\d/.test(sku) && /[a-z]/i.test(sku)) liste.push(reference(marque, sku));
    }
    liste.push(reference(marque, modele));
    return liste.filter(function (e, i) { return e.length >= 2 && liste.indexOf(e) === i; }).slice(0, 4);
  }

  // 03/12/2026 : signe le lien (validité 1 h) pour que notice-facile.com l'ouvre sans défi anti-robots.
  // En cas d'échec, le lien reste tel quel : un vrai visiteur passe le défi invisible comme avant.
  function signe(el, a) {
    if (!a || a.getAttribute('data-nf-signe')) return;
    var u;
    try { u = new URL(a.href); } catch (e) { return; }
    if (u.origin !== BASE) return;
    a.setAttribute('data-nf-signe', '1');
    fetch(BASE + '/shopify-app/lien.php?shop=' + encodeURIComponent(el.getAttribute('data-nf-shop') || '') +
      '&u=' + encodeURIComponent(u.pathname + u.search), { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && d.ok && /^https:\/\/www\.notice-facile\.com\//.test(d.url)) a.href = d.url; })
      .catch(function () {});
  }

  function etat(el, texte, lien) {
    var zone = el.querySelector('.nf-notice__resultat');
    if (!zone) return;
    zone.textContent = texte;
    if (lien) {
      var a = document.createElement('a');
      a.href = lien.url; a.target = '_blank'; a.rel = 'nofollow noopener';
      a.textContent = lien.title || lien.url;
      zone.appendChild(a);
    }
  }

  function lienExact(el, d, langue) {
    var a = el.querySelector('.nf-notice__lien');
    if (!a) {
      a = document.createElement('a');
      a.className = 'nf-notice__lien';
      a.target = '_blank';
      a.rel = 'nofollow noopener';
      var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), p = document.createElementNS(ns, 'path');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('aria-hidden', 'true');
      p.setAttribute('fill', 'currentColor');
      p.setAttribute('d', 'M6 2h9l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm8 1.5V8h4.5L14 3.5zM8 12v1.6h8V12H8zm0 3.4V17h8v-1.6H8zm0-6.8v1.6h4V8.6H8z');
      svg.appendChild(p);
      a.appendChild(svg);
      a.appendChild(document.createElement('span'));
      el.insertBefore(a, el.firstChild);
    }
    a.href = d.url;
    a.querySelector('span').textContent = el.getAttribute('data-nf-label') || LIBELLES[langue] || LIBELLES.en;
    if (d.title) a.title = d.title;
    el.hidden = false;
  }

  function traite(el) {
    if (el.getAttribute('data-nf-done')) return;
    el.setAttribute('data-nf-done', '1');
    var langue = el.getAttribute('data-nf-lang') || 'en';
    var editeur = el.getAttribute('data-nf-editor') === '1';
    var E = ETATS[langue] || ETATS.en;
    jeton(el).then(function (j) {
      if (!j) {
        if (editeur) etat(el, E.sansjeton);
        return;
      }
      var suite = Promise.resolve(null);
      essais(el).forEach(function (e) {
        suite = suite.then(function (trouve) { return trouve || cherche(j, langue, e); });
      });
      return suite.then(function (d) {
        if (d) {
          lienExact(el, d, langue);
          if (editeur) etat(el, E.trouve, d);
        } else if (editeur) {
          etat(el, el.getAttribute('data-nf-fallback') === '1' ? E.repli : E.cache);
        }
        signe(el, el.querySelector('a.nf-notice__lien'));
        if (editeur) {
          var z = el.querySelector('.nf-notice__resultat');
          if (z) z.appendChild(document.createTextNode(' ' + E.jeton + j));
        }
      });
    }).catch(function () {});
  }

  function lance() {
    var blocs = document.querySelectorAll('.nf-notice');
    for (var i = 0; i < blocs.length; i++) traite(blocs[i]);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', lance);
  else lance();
  // Éditeur de thème : le bloc est réinséré à chaque changement de réglage.
  document.addEventListener('shopify:section:load', lance);
  document.addEventListener('shopify:block:select', lance);
})();
