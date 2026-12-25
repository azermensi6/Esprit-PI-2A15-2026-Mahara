/* ==========================================================
   Mahara · Cloche des notifications (toutes les pages, membre connecté)
   - interroge index.php?page=notifications-live toutes les 15 s (onglet visible)
   - badge = nombre de non lues ; clic = panneau des 15 dernières
   - clic sur une notification : marquée lue puis ouverture de son lien
   ========================================================== */
(function () {
  'use strict';

  var ICONES = {
    info: '💡', mission: '📋', candidature: '📨', paiement: '💳', message: '💬',
    reclamation: '🛟', formation: '🎓', avis: '⭐', securite: '🔐'
  };
  var INTERVALLE = 15000;

  document.addEventListener('DOMContentLoaded', function () {
    var cloche = document.querySelector('[data-cloche]');
    if (!cloche || !window.fetch) return;

    var bouton = cloche.querySelector('.cloche-bouton');
    var panneau = cloche.querySelector('[data-cloche-panneau]');
    var liste = cloche.querySelector('[data-cloche-liste]');
    var badge = cloche.querySelector('[data-cloche-badge]');
    var toutLire = cloche.querySelector('[data-cloche-tout-lire]');
    var csrf = cloche.getAttribute('data-csrf');
    var dernierNonLu = null;
    var titreOrigine = document.title;

    function majBadge(n) {
      badge.hidden = n === 0;
      badge.textContent = n > 9 ? '9+' : String(n);
      bouton.setAttribute('aria-label', 'Notifications' + (n ? ' (' + n + ' non lue' + (n > 1 ? 's' : '') + ')' : ''));
      document.title = (n ? '(' + n + ') ' : '') + titreOrigine;
    }

    function afficher(notifs) {
      liste.textContent = '';
      if (!notifs.length) {
        var vide = document.createElement('li');
        vide.className = 'cloche-vide';
        vide.textContent = liste.getAttribute('data-vide') || 'Aucune notification pour le moment.';
        liste.appendChild(vide);
        return;
      }
      notifs.forEach(function (n) {
        var li = document.createElement('li');
        var a = document.createElement(n.lien ? 'a' : 'div');
        a.className = 'cloche-item' + (n.lu ? '' : ' non-lue');
        if (n.lien) a.href = n.lien;
        var ic = document.createElement('span'); ic.className = 'cloche-icone'; ic.textContent = ICONES[n.type] || ICONES.info;
        var txt = document.createElement('span'); txt.className = 'cloche-texte';
        var msg = document.createElement('span'); msg.textContent = n.message;
        var date = document.createElement('small'); date.textContent = n.date;
        txt.appendChild(msg); txt.appendChild(date);
        a.appendChild(ic); a.appendChild(txt);
        a.addEventListener('click', function () { if (!n.lu) marquer(n.id); });
        li.appendChild(a);
        liste.appendChild(li);
      });
    }

    function charger() {
      if (document.hidden) return;
      fetch('index.php?page=notifications-live', { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.connecte) return;
          // petite animation quand une nouvelle notification arrive
          if (dernierNonLu !== null && data.nonLues > dernierNonLu) {
            bouton.classList.remove('sonne'); void bouton.offsetWidth; bouton.classList.add('sonne');
          }
          dernierNonLu = data.nonLues;
          majBadge(data.nonLues);
          afficher(data.notifications || []);
        })
        .catch(function () { /* hors ligne : nouvel essai au prochain tour */ });
    }

    function marquer(id) {
      var corps = new FormData();
      corps.append('csrf_token', csrf);
      if (id) corps.append('id', id);
      return fetch('index.php?page=notifications-lues', { method: 'POST', body: corps, credentials: 'same-origin', keepalive: true })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) { if (data && data.ok) { dernierNonLu = data.nonLues; majBadge(data.nonLues); } })
        .catch(function () {});
    }

    function ouvrir(etat) {
      panneau.hidden = !etat;
      bouton.setAttribute('aria-expanded', etat ? 'true' : 'false');
    }

    bouton.addEventListener('click', function (e) {
      e.stopPropagation();
      ouvrir(panneau.hidden);
    });
    document.addEventListener('click', function (e) { if (!cloche.contains(e.target)) ouvrir(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panneau.hidden) { ouvrir(false); bouton.focus(); } });
    toutLire.addEventListener('click', function () {
      marquer(null).then(charger);
    });

    liste.setAttribute('data-vide', (liste.querySelector('.cloche-vide') || {}).textContent || '');
    charger();
    setInterval(charger, INTERVALLE);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) charger(); });
  });
})();
