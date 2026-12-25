/* ==========================================================
   Mahara · Messagerie intégrée (fil de discussion d'une candidature)
   - nouveaux messages récupérés toutes les 4 s (index.php?page=messages-live)
   - envoi en AJAX (index.php?page=message-envoyer), sans recharger la page
   ========================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var chat = document.querySelector('[data-chat]');
    if (!chat || !window.fetch) return;

    var fil = chat.querySelector('[data-chat-fil]');
    var form = chat.querySelector('[data-chat-form]');
    var champ = form.querySelector('textarea');
    var erreur = chat.querySelector('[data-chat-erreur]');
    var id = chat.getAttribute('data-id');
    var depuis = parseInt(chat.getAttribute('data-depuis'), 10) || 0;
    var csrf = chat.getAttribute('data-csrf');
    var enCours = false;

    function enBas() { fil.scrollTop = fil.scrollHeight; }

    function ajouter(m) {
      var vide = fil.querySelector('[data-chat-vide]');
      if (vide) vide.remove();
      var bulle = document.createElement('div');
      bulle.className = 'chat-bulle' + (m.moi ? ' moi' : '');
      bulle.textContent = m.texte;                       // textContent : aucun HTML interprété (anti XSS)
      var date = document.createElement('small');
      date.textContent = m.date;
      bulle.appendChild(date);
      fil.appendChild(bulle);
    }

    function rafraichir() {
      if (enCours || document.hidden) return;
      enCours = true;
      fetch('index.php?page=messages-live&id=' + encodeURIComponent(id) + '&depuis=' + depuis, { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.ok || !data.messages.length) return;
          var etaitEnBas = fil.scrollHeight - fil.scrollTop - fil.clientHeight < 80;
          data.messages.forEach(function (m) { ajouter(m); depuis = Math.max(depuis, m.id); });
          if (etaitEnBas) enBas();
        })
        .catch(function () {})
        .then(function () { enCours = false; });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var texte = champ.value.trim();
      if (!texte) return;
      var corps = new FormData();
      corps.append('csrf_token', csrf);
      corps.append('id_candidature', id);
      corps.append('contenu', texte);
      champ.disabled = true;
      fetch('index.php?page=message-envoyer', { method: 'POST', body: corps, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok) { erreur.textContent = data.erreur || 'Envoi impossible.'; return; }
          erreur.textContent = '';
          champ.value = '';
          rafraichir();
          setTimeout(enBas, 250);
        })
        .catch(function () { erreur.textContent = 'Connexion perdue : réessayez.'; })
        .then(function () { champ.disabled = false; champ.focus(); });
    });

    champ.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit')); }
    });

    enBas();
    setInterval(rafraichir, 4000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) rafraichir(); });
  });
})();
