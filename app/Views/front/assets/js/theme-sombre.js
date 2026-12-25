/* =====================================================================
 * Mode sombre — tout le front office
 *   1. Applique le thème choisi AVANT l'affichage (fichier chargé dans <head>).
 *   2. Met le logo à fond noir quand le mode sombre est actif.
 * Pas de bouton dans les pages : le thème se choisit seulement dans la page
 * « Paramètres » (icône engrenage de la barre de navigation), comme tous les réglages.
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * ===================================================================== */
(function () {
  'use strict';

  var racine = document.documentElement;
  var lire = function (cle) { try { return window.localStorage.getItem(cle); } catch (e) { return null; } };

  /* ---------- 1. Thème appliqué tout de suite ---------- */
  if (lire('mahara-theme') === 'sombre') { racine.setAttribute('data-theme', 'sombre'); racine.classList.add('theme-sombre'); }

  /* ---------- Logo : version à fond noir en mode sombre (logo-icone-sombre.png) ---------- */
  function majLogos() {
    var sombre = racine.getAttribute('data-theme') === 'sombre';
    document.querySelectorAll('img[src*="logo-icone"]').forEach(function (img) {
      var src = img.getAttribute('src');
      var voulu = sombre ? src.replace(/logo-icone(-sombre)?\.png/, 'logo-icone-sombre.png') : src.replace('logo-icone-sombre.png', 'logo-icone.png');
      if (voulu !== src) { img.setAttribute('src', voulu); }
    });
  }
  // suit chaque changement de thème (page « Paramètres » ou mode Automatique)
  new MutationObserver(majLogos).observe(racine, { attributes: true, attributeFilter: ['data-theme'] });

  document.addEventListener('DOMContentLoaded', majLogos);
})();
