/* =====================================================================
 * Fenêtre de réglages : l'engrenage de la barre de navigation ouvre la page
 * « Paramètres » dans une fenêtre par-dessus la page en cours, pour ne pas
 * perdre ce qui est saisi dans le formulaire. Fermeture : × , clic ou
 * double-clic sur le fond gris, ou Échap.
 * La page est chargée avec ?embed=1 (apparence seule). Le thème choisi
 * est enregistré dans localStorage ; la page d'origine le reçoit par
 * l'événement « storage ». Fichier externe (Content-Security-Policy).
 * ===================================================================== */
(function () {
  'use strict';

  // Dans la fenêtre elle-même (iframe), rien à faire
  if (window.self !== window.top) { return; }

  var racine = document.documentElement;
  var fond = null;
  var cadre = null;
  var dernier = null;

  /** Applique le thème enregistré à la page d'origine (même logique que parametres.js) */
  function appliquerTheme() {
    var v = null;
    try { v = window.localStorage.getItem('mahara-theme'); } catch (e) { v = null; }
    var sombre = v === 'sombre' ||
      (v === 'auto' && !!window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    if (sombre) {
      racine.setAttribute('data-theme', 'sombre');
      racine.classList.add('theme-sombre');
    } else {
      racine.removeAttribute('data-theme');
      racine.classList.remove('theme-sombre');
    }
  }

  function construire() {
    fond = document.createElement('div');
    fond.className = 'rf-fond';
    fond.hidden = true;
    fond.innerHTML =
      '<div class="rf-boite" role="dialog" aria-modal="true" aria-labelledby="rf-titre">' +
        '<div class="rf-entete">' +
          '<h2 id="rf-titre">Paramètres</h2>' +
          '<button type="button" class="rf-fermer" aria-label="Fermer">&times;</button>' +
        '</div>' +
        '<iframe class="rf-cadre" title="Paramètres"></iframe>' +
      '</div>';
    document.body.appendChild(fond);
    cadre = fond.querySelector('.rf-cadre');

    fond.querySelector('.rf-fermer').addEventListener('click', fermer);
    fond.addEventListener('click', function (e) { if (e.target === fond) { fermer(); } });
    fond.addEventListener('dblclick', function (e) { if (e.target === fond) { fermer(); } });
  }

  function ouvrir(url) {
    if (!fond) { construire(); }
    dernier = document.activeElement;
    cadre.src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'embed=1';
    fond.hidden = false;
    racine.classList.add('rf-ouvert');
    fond.querySelector('.rf-fermer').focus();
  }

  function fermer() {
    if (!fond || fond.hidden) { return; }
    fond.hidden = true;
    cadre.src = 'about:blank';
    racine.classList.remove('rf-ouvert');
    if (dernier && dernier.focus) { dernier.focus(); }
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
    var lien = e.target.closest ? e.target.closest('a.js-reglages') : null;
    if (!lien) { return; }
    e.preventDefault();
    ouvrir(lien.getAttribute('href'));
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { fermer(); }
  });

  window.addEventListener('storage', function (e) {
    if (e.key === 'mahara-theme' || e.key === null) { appliquerTheme(); }
  });
})();
