/* =====================================================================
   MAHARA · Fenêtre de confirmation commune au site et au back office
   <button data-confirm="Question ?"> : remplace la fenêtre grise du navigateur (window.confirm).
   data-confirm-oui / data-confirm-non : libellés des deux boutons (facultatif).
   ===================================================================== */
(function () {
  'use strict';

  var fenetre = null, bouton = null, accepte = null;
  var ICONES = {
    question: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 9a3 3 0 1 1 4.2 2.8c-.8.4-1.2 1-1.2 2.2"/><path d="M12 18h.01"/></svg>',
    danger: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l10 18H2z"/><path d="M12 10v5"/><path d="M12 18h.01"/></svg>'
  };

  function creer() {
    fenetre = document.createElement('dialog');
    fenetre.className = 'confirmation';
    fenetre.setAttribute('aria-labelledby', 'confirmation-titre');
    fenetre.setAttribute('aria-describedby', 'confirmation-texte');
    fenetre.innerHTML = '<div class="confirmation-icone"></div><h2 id="confirmation-titre"></h2><p id="confirmation-texte"></p>'
      + '<div class="confirmation-actions"><button type="button" class="confirmation-non">Annuler</button><button type="button" class="confirmation-oui"></button></div>';
    document.body.appendChild(fenetre);
    fenetre.querySelector('.confirmation-non').addEventListener('click', function () { fenetre.close(); });
    fenetre.querySelector('.confirmation-oui').addEventListener('click', function () {
      var cible = bouton;
      fenetre.close();
      accepte = cible;
      cible.click();                 // rejoue le clic : le formulaire part avec le nom et la valeur du bouton
      accepte = null;
    });
    fenetre.addEventListener('click', function (e) { if (e.target === fenetre) fenetre.close(); });   // clic à côté
  }

  document.addEventListener('click', function (e) {
    var cible = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (!cible || cible === accepte) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    if (!fenetre) creer();
    bouton = cible;
    var question = cible.getAttribute('data-confirm');
    var danger = /^(Supprimer|Refuser|Retirer|Suspendre|Rembourser|Annuler)/.test(question);
    // « Question ? Explication. » : la question devient le titre, le reste le texte (caché s'il n'y en a pas)
    var fin = question.indexOf('?') + 1;
    var courte = fin > 0 && fin <= 90;
    var suite = courte ? question.slice(fin).trim() : question;
    var texte = fenetre.querySelector('#confirmation-texte');
    var oui = cible.getAttribute('data-confirm-oui') || cible.textContent.trim() || 'Confirmer';
    fenetre.classList.toggle('danger', danger);
    fenetre.querySelector('.confirmation-icone').innerHTML = danger ? ICONES.danger : ICONES.question;
    fenetre.querySelector('h2').textContent = courte ? question.slice(0, fin) : 'Confirmation';
    texte.textContent = suite;
    texte.hidden = suite === '';
    fenetre.querySelector('.confirmation-oui').textContent = oui;
    // Jamais deux boutons « Annuler » dans la même fenêtre
    fenetre.querySelector('.confirmation-non').textContent = cible.getAttribute('data-confirm-non') || (/annuler/i.test(oui) ? 'Retour' : 'Annuler');
    fenetre.showModal();
    fenetre.querySelector(danger ? '.confirmation-non' : '.confirmation-oui').focus();
  }, true);
})();
