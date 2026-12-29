/* =====================================================================
   MAHARA · Accueil : annonce les missions publiées pendant la visite
   Interroge index.php?page=missions-live&depuis=ID toutes les 20 secondes.
   (auparavant dans morph3d.js, avec l'animation 3D)
   ===================================================================== */
(function () {
  'use strict';

  var zone = document.querySelector('[data-missions-direct]');
  if (!zone || !window.fetch) return;

  var POLL_SECONDES = 20, POLL_MAX_MINUTES = 30, DUREE_AFFICHAGE = 7000;
  var derniere = parseInt(zone.getAttribute('data-derniere') || '0', 10) || 0;
  var file = [], affichage = null, debut = Date.now();

  function ligne(balise, texte) {
    var el = document.createElement(balise);
    el.textContent = texte;                       // jamais innerHTML : le titre vient d'un membre
    return el;
  }

  function suivante() {
    var m = file.shift();
    zone.textContent = '';
    affichage = null;
    if (!m) return;
    var lien = document.createElement('a');
    lien.href = 'index.php?page=missions' + (m.ville ? '&ville=' + encodeURIComponent(m.ville) : '');
    lien.appendChild(ligne('span', 'Nouvelle mission'));
    lien.appendChild(ligne('strong', m.titre));
    lien.appendChild(ligne('small', [m.ville || 'À distance', m.budget ? (+m.budget) + ' TND' : '', m.categorie || ''].filter(Boolean).join(' · ')));
    zone.appendChild(lien);
    affichage = setTimeout(suivante, DUREE_AFFICHAGE);
  }

  function verifier() {
    if (Date.now() - debut > POLL_MAX_MINUTES * 60000) return;      // page oubliée ouverte : on arrête
    if (!document.hidden) {
      fetch('index.php?page=missions-live&depuis=' + derniere, { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          ((data && data.missions) || []).forEach(function (m) {
            derniere = Math.max(derniere, m.id_mission | 0);
            file.push(m);
          });
          if (!affichage) suivante();
        })
        .catch(function () { /* hors ligne : on réessaiera */ });
    }
    setTimeout(verifier, POLL_SECONDES * 1000);
  }
  setTimeout(verifier, POLL_SECONDES * 1000);
})();
