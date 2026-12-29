/* =====================================================================
   MAHARA · Réclamation : la liste « Élément concerné » suit le module choisi
   ---------------------------------------------------------------------
   - Chaque module a son groupe d'options (<optgroup data-module="mission">…).
   - Seul le groupe du module choisi reste visible ; s'il n'y a rien à choisir
     (Mon compte, Autre…), le champ entier est caché.
   - Fichier externe : la Content-Security-Policy bloque les scripts écrits dans la page.
   - Le PHP vérifie de nouveau que l'élément appartient bien au module et à l'utilisateur.
   ===================================================================== */
(function () {
  'use strict';

  var form = document.getElementById('form-reclamation');
  if (!form) return;

  var module  = form.elements.type_probleme;
  var element = form.elements.id_element;
  var champ   = form.querySelector('[data-champ-element]');
  if (!module || !element || !champ) return;

  function majElements() {
    var groupeVisible = null;

    element.querySelectorAll('optgroup').forEach(function (groupe) {
      var visible = groupe.getAttribute('data-module') === module.value;
      groupe.hidden = !visible;
      groupe.disabled = !visible;            // une option cachée ne peut pas être envoyée
      if (visible) groupeVisible = groupe;
    });

    // L'élément choisi n'appartient plus au module : retour à « Aucun en particulier »
    var choisi = element.options[element.selectedIndex];
    if (choisi && choisi.parentNode.tagName === 'OPTGROUP' && choisi.parentNode !== groupeVisible) {
      element.value = '';
    }

    champ.hidden = groupeVisible === null;

    // P4 · Remboursement : paiement obligatoire + motif ; le champ reste visible même sans paiement remboursable
    var remboursement = module.value === 'remboursement';
    var champMotif = form.querySelector('[data-champ-remboursement]');
    var mention = form.querySelector('[data-mention-element]');
    if (champMotif) champMotif.hidden = !remboursement;
    if (mention) mention.textContent = remboursement ? '(obligatoire)' : '(facultatif)';
    if (remboursement) champ.hidden = false;
    // la pièce jointe concerne les réclamations ; une demande de remboursement s'explique par son motif
    var champPiece = form.querySelector('[data-champ-piece]');
    if (champPiece) champPiece.hidden = remboursement;
  }

  module.addEventListener('change', majElements);
  majElements();
})();
