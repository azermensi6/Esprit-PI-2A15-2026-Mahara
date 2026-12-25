/* ==========================================================
   Mahara · Assistant (chatbot)
   - questions et CV envoyés en AJAX, sans recharger la page
   - réponses écrites avec textContent : aucun HTML interprété (anti XSS)
   - la conversation reste affichée d'une page à l'autre (sessionStorage), effacée si le compte change
   ========================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var boite = document.querySelector('[data-assistant]');
    if (!boite || !window.fetch) return;
    var $ = function (s) { return boite.querySelector(s); };
    var bouton = $('[data-ouvrir]'), fenetre = $('.assistant-fenetre'), fil = $('[data-fil]'), erreur = $('[data-erreur]');
    var formChat = $('[data-form-discussion]'), champ = formChat.querySelector('textarea');
    var formCv = $('[data-form-cv]'), texteCv = formCv.querySelector('textarea'), poste = formCv.querySelector('input');
    var CLE = 'mahara-assistant', membre = boite.dataset.membre, messages = [], occupe = false;

    function lire() {
      try { var d = JSON.parse(sessionStorage.getItem(CLE)); return d && d.membre === membre ? d : null; } catch (e) { return null; }
    }
    function garder() {
      try { sessionStorage.setItem(CLE, JSON.stringify({ membre: membre, ouvert: !fenetre.hidden, messages: messages.slice(-20) })); } catch (e) { /* navigation privée */ }
    }

    /* **gras** et listes « - » seulement */
    function ligne(parent, texte) {
      texte.split(/\*\*(.+?)\*\*/).forEach(function (bout, i) {
        if (!bout) return;
        if (i % 2) { var b = document.createElement('strong'); b.textContent = bout; parent.appendChild(b); }
        else parent.appendChild(document.createTextNode(bout));
      });
    }
    function mettreEnForme(bulle, texte) {
      var liste = null;
      texte.split('\n').forEach(function (l) {
        var puce = l.match(/^\s*[-*•]\s+(.*)$/), titre = l.match(/^#{1,4}\s+(.*)$/);
        if (puce) {
          if (!liste) { liste = document.createElement('ul'); bulle.appendChild(liste); }
          var li = document.createElement('li'); ligne(li, puce[1]); liste.appendChild(li); return;
        }
        liste = null;
        if (!l.trim()) return;
        var p = document.createElement('p'); ligne(p, titre ? '**' + titre[1].replace(/\*\*/g, '') + '**' : l); bulle.appendChild(p);
      });
    }

    function afficher(m) {
      var bulle = document.createElement('div');
      bulle.className = 'assistant-bulle' + (m.moi ? ' moi' : '');
      if (m.moi) bulle.textContent = m.texte; else mettreEnForme(bulle, m.texte);
      if (m.copier) {
        var c = document.createElement('button');
        c.type = 'button'; c.className = 'assistant-copier'; c.textContent = boite.dataset.copier;
        c.addEventListener('click', function () {
          if (navigator.clipboard) navigator.clipboard.writeText(m.texte.replace(/\*\*/g, '')).then(function () { c.textContent = boite.dataset.copie; });
        });
        bulle.appendChild(c);
      }
      fil.appendChild(bulle);
      if (m.liens && m.liens.length) {
        var zone = document.createElement('div'); zone.className = 'assistant-liens';
        m.liens.forEach(function (l) {
          if (!/^index\.php\?page=/.test(l.url)) return;            // liens internes seulement
          var a = document.createElement('a'); a.href = l.url; a.textContent = l.libelle; zone.appendChild(a);
        });
        fil.appendChild(zone);
      }
      return bulle;
    }
    function ajouter(m) {
      messages.push(m);
      var bulle = afficher(m);
      if (m.moi) fil.scrollTop = fil.scrollHeight;
      else fil.scrollTop = Math.max(0, bulle.offsetTop - fil.offsetTop - 12);   // longue réponse : on la lit depuis le début
      garder();
    }

    function envoyer(page, champs) {
      var corps = new FormData();
      corps.append('csrf_token', boite.dataset.csrf);
      Object.keys(champs).forEach(function (k) { corps.append(k, champs[k]); });
      erreur.textContent = '';
      occupe = true;
      boite.querySelectorAll('[type="submit"], [data-brouillon]').forEach(function (b) { b.disabled = true; });
      return fetch('index.php?page=' + page, { method: 'POST', body: corps, credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (!d.ok) { erreur.textContent = d.erreur || boite.dataset.panne; return null; } return d; })
        .catch(function () { erreur.textContent = boite.dataset.panne; return null; })
        .then(function (d) {
          occupe = false;
          boite.querySelectorAll('[type="submit"], [data-brouillon]').forEach(function (b) { b.disabled = false; });
          return d;
        });
    }
    function attente() {
      var a = document.createElement('p'); a.className = 'assistant-attente'; a.textContent = '…'; fil.appendChild(a); fil.scrollTop = fil.scrollHeight; return a;
    }

    function demander(texte) {
      texte = texte.trim();
      if (!texte || occupe) return;
      var s = $('[data-suggestions]'); if (s) s.remove();
      ajouter({ moi: true, texte: texte });
      champ.value = '';
      var a = attente();
      envoyer('assistant-message', { message: texte }).then(function (d) {
        a.remove();
        if (d) ajouter({ texte: d.reponse, liens: d.liens }); else champ.value = texte;    // rien n'est perdu en cas de panne
        champ.focus();
      });
    }

    function onglet(nom) {
      boite.querySelectorAll('[data-onglet]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.onglet === nom)); });
      fil.hidden = formChat.hidden = nom !== 'discussion';
      formCv.hidden = nom !== 'cv';
      erreur.textContent = '';
    }
    function ouvrir(oui, focus) {
      fenetre.hidden = !oui;
      bouton.setAttribute('aria-expanded', String(oui));
      if (focus) (oui ? champ : bouton).focus();
      garder();
    }

    bouton.addEventListener('click', function () { ouvrir(fenetre.hidden, true); });
    $('[data-fermer]').addEventListener('click', function () { ouvrir(false, true); });
    boite.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !fenetre.hidden) ouvrir(false, true); });
    boite.querySelectorAll('[data-onglet]').forEach(function (b) { b.addEventListener('click', function () { onglet(b.dataset.onglet); }); });
    boite.querySelectorAll('[data-suggestion]').forEach(function (b) { b.addEventListener('click', function () { demander(b.textContent); }); });
    formChat.addEventListener('submit', function (e) { e.preventDefault(); demander(champ.value); });
    champ.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); demander(champ.value); } });

    formCv.addEventListener('submit', function (e) {
      e.preventDefault();
      if (occupe) return;
      var libelle = formCv.querySelector('[type="submit"]').textContent;
      envoyer('assistant-cv', { cv: texteCv.value, poste: poste.value }).then(function (d) {
        if (!d) return;
        onglet('discussion');
        ajouter({ moi: true, texte: libelle + (poste.value ? ' : ' + poste.value : '') });
        ajouter({ texte: d.reponse, liens: [], copier: true });
      });
    });
    var brouillon = $('[data-brouillon]');
    if (brouillon) brouillon.addEventListener('click', function () {
      if (occupe) return;
      envoyer('assistant-brouillon', {}).then(function (d) { if (d) { texteCv.value = d.cv; texteCv.focus(); texteCv.setSelectionRange(0, 0); } });
    });

    var ancien = lire();
    if (ancien && ancien.messages && ancien.messages.length) {
      var s = $('[data-suggestions]'); if (s) s.remove();
      messages = ancien.messages; messages.forEach(afficher);
    }
    if (ancien && ancien.ouvert && window.innerWidth > 560) { ouvrir(true, false); fil.scrollTop = fil.scrollHeight; }
  });
})();
