/* =====================================================================
 * Module P3 · Recrutement — confort et accessibilité (front office)
 *   1. Onde au clic sur les boutons
 *   2. Impression / enregistrement PDF d'une offre (window.print + feuille d'impression)
 *   3. Logo de l'entreprise : aperçu de l'image choisie avant l'envoi
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * Thème clair / sombre : pas de bouton sur ces pages, il se choisit dans la page
 * « Paramètres » (icône engrenage de la barre de navigation) ; parametres.js
 * l'applique avant l'affichage et recrutement.css suit html[data-theme="sombre"].
 * ===================================================================== */
(function () {
  'use strict';

  /* ---------- 1. Onde au clic sur les boutons ---------- */
  var animationsReduites = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!animationsReduites) {
    document.addEventListener('pointerdown', function (e) {
      var bouton = e.target.closest ? e.target.closest('.btn') : null;
      if (!bouton) { return; }
      var zone = bouton.getBoundingClientRect();
      var taille = Math.max(zone.width, zone.height);
      var onde = document.createElement('span');
      onde.className = 'onde';
      onde.style.width = onde.style.height = taille + 'px';
      onde.style.left = (e.clientX - zone.left - taille / 2) + 'px';
      onde.style.top = (e.clientY - zone.top - taille / 2) + 'px';
      bouton.appendChild(onde);
      setTimeout(function () { onde.remove(); }, 600);
    });
  }

  /* ---------- 2. Impression / PDF ---------- */
  document.querySelectorAll('[data-imprimer]').forEach(function (bouton) {
    bouton.addEventListener('click', function () { window.print(); });
  });

  /* ---------- 3. Logo de l'entreprise : aperçu de l'image choisie avant l'envoi ---------- */
  var champLogo = document.getElementById('logo');
  var apercuLogo = document.querySelector('[data-apercu-logo]');
  if (champLogo && apercuLogo && window.FileReader) {
    var apercuInitial = apercuLogo.innerHTML;
    champLogo.addEventListener('change', function () {
      var fichier = champLogo.files && champLogo.files[0];
      if (!fichier || !/^image\/(png|jpeg|webp)$/.test(fichier.type)) { apercuLogo.innerHTML = apercuInitial; return; }
      var lecteur = new FileReader();
      lecteur.onload = function () {
        var img = document.createElement('img');
        img.className = 'logo-ent';
        img.alt = 'Aperçu du logo';
        img.width = 72; img.height = 72;
        img.style.cssText = 'width:72px;height:72px;border-radius:50%;object-fit:cover;background:#fff';
        img.src = lecteur.result;                // image locale (data:), autorisée par la CSP
        apercuLogo.innerHTML = '';
        apercuLogo.appendChild(img);
      };
      lecteur.readAsDataURL(fichier);
    });
  }
})();

/* Date limite : les 3 listes (jour, mois, année) remplissent le champ caché envoyé au serveur */
(function () {
  var champ = document.getElementById('limite');
  var jour = document.getElementById('dl-jour');
  var mois = document.getElementById('dl-mois');
  var annee = document.getElementById('dl-annee');
  if (!champ || !jour || !mois || !annee) return;

  function majDate() {
    var j = jour.value, m = mois.value, a = annee.value;
    if (!j || !m || !a) { champ.value = ''; return; }
    var d = new Date(+a, +m - 1, +j);
    if (d.getMonth() !== +m - 1) { champ.value = ''; return; }   // ex. 31 février
    champ.value = a + '-' + ('0' + m).slice(-2) + '-' + ('0' + j).slice(-2);
  }
  [jour, mois, annee].forEach(function (s) { s.addEventListener('change', majDate); });
  majDate();
})();
