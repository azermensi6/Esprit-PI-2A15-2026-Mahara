/* =====================================================================
 * En-tête du back office : ouvrir / fermer la liste des notifications
 * (clic sur la cloche, clic ailleurs ou touche Échap pour fermer).
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * ===================================================================== */
(function () {
  'use strict';

  var bouton = document.querySelector('.notif-toggle');
  var panneau = document.getElementById('notif-panel');
  if (!bouton || !panneau) { return; }

  function ouvrir(etat) {
    panneau.hidden = !etat;
    bouton.setAttribute('aria-expanded', etat ? 'true' : 'false');
    if (etat) {
      var premier = panneau.querySelector('a');
      if (premier) { premier.focus(); }
    }
  }

  bouton.addEventListener('click', function (e) {
    e.stopPropagation();
    ouvrir(panneau.hidden);
  });
  document.addEventListener('click', function (e) {
    if (!panneau.hidden && !panneau.contains(e.target)) { ouvrir(false); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panneau.hidden) { ouvrir(false); bouton.focus(); }
  });
})();
