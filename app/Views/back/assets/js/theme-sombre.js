/* =====================================================================
 * Mode sombre — back office
 *   1. Applique le thème choisi AVANT l'affichage (fichier chargé dans <head>).
 *   2. Met le logo à fond noir quand le mode sombre est actif.
 * Pas de bouton dans l'en-tête : le thème se choisit dans « Affichage (thème, accessibilité) »
 * du menu. Même réglage que le front office (localStorage « mahara-theme »).
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * ===================================================================== */
(function () {
  'use strict';

  var racine = document.documentElement;
  var lire = function (cle) { try { return window.localStorage.getItem(cle); } catch (e) { return null; } };

  /* ---------- 1. Thème appliqué tout de suite ---------- */
  if (lire('mahara-theme') === 'sombre') { racine.setAttribute('data-theme', 'sombre'); }

  /* ---------- Logo : version à fond noir en mode sombre (logo-icone-sombre.png) ---------- */
  function majLogos() {
    var sombre = racine.getAttribute('data-theme') === 'sombre';
    document.querySelectorAll('img[src*="logo-icone"]').forEach(function (img) {
      var src = img.getAttribute('src');
      var voulu = sombre ? src.replace(/logo-icone(-sombre)?\.png/, 'logo-icone-sombre.png') : src.replace('logo-icone-sombre.png', 'logo-icone.png');
      if (voulu !== src) { img.setAttribute('src', voulu); }
    });
  }
  new MutationObserver(majLogos).observe(racine, { attributes: true, attributeFilter: ['data-theme'] });

  document.addEventListener('DOMContentLoaded', majLogos);
})();
