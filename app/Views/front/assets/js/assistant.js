/* ==========================================================
   Mahara · Assistant (chatbot)
   - questions et CV envoyés en AJAX, sans recharger la page
   - réponses écrites avec textContent : aucun HTML interprété (anti XSS)
   - assistant vocal : question dictée (SpeechRecognition) et réponse lue à voix haute (speechSynthesis)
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

    /* ---------- Assistant vocal : lire une réponse ---------- */
    var synthese = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window ? window.speechSynthesis : null;
    var boutonLu = null, lecture = null;
    if (synthese) synthese.getVoices();                                  // les voix se chargent en arrière-plan

    function taire() {
      lecture = null;                                                    // les événements de l'ancienne lecture sont ignorés
      if (synthese) synthese.cancel();
      if (boutonLu) { boutonLu.textContent = boite.dataset.ecouter; boutonLu.classList.remove('lit'); boutonLu = null; }
    }
    function lireReponse(texte, b) {
      taire();
      var langue = /[\u0600-\u06FF]/.test(texte) ? 'ar' : boite.dataset.langue;
      var voix = synthese.getVoices(), court = langue.slice(0, 2);
      var choix = voix.filter(function (v) { return /^ar[-_]TN/i.test(v.lang) && court === 'ar'; })[0]
               || voix.filter(function (v) { return v.lang.slice(0, 2).toLowerCase() === court; })[0];
      if (court === 'ar' && !choix) { erreur.textContent = boite.dataset.sansVoix; return; }
      var u = new SpeechSynthesisUtterance(texte.replace(/\*\*|[«»#]/g, '').replace(/^\s*[-•]\s+/gm, '').replace(/\n+/g, '. '));
      u.lang = choix ? choix.lang : langue;
      if (choix) u.voice = choix;
      u.onend = u.onerror = function () { if (lecture === u) taire(); };
      lecture = u; boutonLu = b; b.textContent = boite.dataset.arreter; b.classList.add('lit');
      synthese.speak(u);
    }
    function boutonEcouter(bulle, texte) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'assistant-copier assistant-ecouter'; b.textContent = boite.dataset.ecouter;
      b.addEventListener('click', function () { erreur.textContent = ''; if (boutonLu === b) taire(); else lireReponse(texte, b); });
      bulle.appendChild(b);
    }

    function afficher(m) {
      var bulle = document.createElement('div');
      bulle.className = 'assistant-bulle' + (m.moi ? ' moi' : '');
      bulle.dir = 'auto';                                              // arabe : de droite à gauche
      if (m.moi) bulle.textContent = m.texte; else mettreEnForme(bulle, m.texte);
      if (m.copier) {
        var c = document.createElement('button');
        c.type = 'button'; c.className = 'assistant-copier'; c.textContent = boite.dataset.copier;
        c.addEventListener('click', function () {
          if (navigator.clipboard) navigator.clipboard.writeText(m.texte.replace(/\*\*/g, '')).then(function () { c.textContent = boite.dataset.copie; });
        });
        bulle.appendChild(c);
      }
      if (!m.moi && !m.copier && synthese) boutonEcouter(bulle, m.texte);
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
      return bulle;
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
      var a = document.createElement('p'); a.className = 'assistant-attente'; a.setAttribute('aria-label', '…');
      for (var i = 0; i < 3; i++) a.appendChild(document.createElement('span'));
      fil.appendChild(a); fil.scrollTop = fil.scrollHeight; return a;
    }

    function demander(texte, vocal) {
      texte = texte.trim();
      if (!texte || occupe) return;
      var s = $('[data-suggestions]'); if (s) s.remove();
      ajouter({ moi: true, texte: texte });
      champ.value = ''; ajuster();
      var a = attente();
      envoyer('assistant-message', { message: texte }).then(function (d) {
        a.remove();
        if (!d) champ.value = texte;                                     // rien n'est perdu en cas de panne
        else {
          var b = ajouter({ texte: d.reponse, liens: d.liens }).querySelector('.assistant-ecouter');
          if (vocal && b && !fenetre.hidden) lireReponse(d.reponse, b);   // question parlée : réponse parlée
        }
        if (!vocal) champ.focus();
      });
    }

    /* ---------- Assistant vocal : dicter une question (Chrome et Edge ; bouton caché ailleurs) ---------- */
    var Reconnaissance = window.SpeechRecognition || window.webkitSpeechRecognition, reco = null;
    var zoneVoix = $('[data-voix]'), micro = $('[data-micro-assistant]'), choixLangue = $('[data-langue-voix]'), etat = $('[data-etat-voix]');

    function ecouter() {
      if (reco) { reco.stop(); return; }                                 // 2e clic : fin de la dictée
      if (occupe) return;
      taire();
      erreur.textContent = '';
      var r = new Reconnaissance(), entendu = '', probleme = '', avant = champ.value;
      r.lang = choixLangue.value;
      r.interimResults = true;                                           // le texte s'écrit pendant que l'on parle
      r.onstart = function () { micro.classList.add('ecoute'); micro.setAttribute('aria-pressed', 'true'); etat.textContent = boite.dataset.parlez; };
      r.onresult = function (e) {
        entendu = Array.prototype.map.call(e.results, function (x) { return x[0].transcript; }).join('');
        champ.value = entendu.slice(0, 1000); ajuster();
      };
      r.onerror = function (e) { probleme = e.error; };
      r.onend = function () {
        reco = null;
        micro.classList.remove('ecoute'); micro.setAttribute('aria-pressed', 'false'); etat.textContent = '';
        if (probleme === 'aborted') { champ.value = avant; return; }
        if (probleme && probleme !== 'no-speech') {
          champ.value = avant;
          erreur.textContent = /not-allowed|audio-capture/.test(probleme) ? boite.dataset.microRefuse : boite.dataset.microPanne;
          return;
        }
        if (entendu.trim()) demander(entendu.slice(0, 1000), true); else erreur.textContent = boite.dataset.microVide;
      };
      reco = r;
      try { r.start(); } catch (e) { reco = null; erreur.textContent = boite.dataset.microPanne; }
    }
    if (Reconnaissance) {
      zoneVoix.hidden = micro.hidden = false;
      choixLangue.value = boite.dataset.langue;
      try { var l = localStorage.getItem('mahara-voix'); if (/^(fr-FR|ar-TN|en-US)$/.test(l)) choixLangue.value = l; } catch (e) { /* navigation privée */ }
      choixLangue.addEventListener('change', function () { try { localStorage.setItem('mahara-voix', choixLangue.value); } catch (e) { /* navigation privée */ } });
      micro.addEventListener('click', ecouter);
    }
    window.addEventListener('pagehide', taire);

    /* Le champ grandit avec le texte, jusqu'à 4 lignes environ */
    function ajuster() { champ.style.height = 'auto'; champ.style.height = Math.min(champ.scrollHeight, 110) + 'px'; }
    champ.addEventListener('input', ajuster);

    function onglet(nom) {
      boite.querySelectorAll('[data-onglet]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.onglet === nom)); });
      fil.hidden = formChat.hidden = nom !== 'discussion';
      formCv.hidden = nom !== 'cv';
      zoneVoix.hidden = nom !== 'discussion' || !Reconnaissance;
      if (nom === 'cv') { taire(); if (reco) reco.abort(); }
      erreur.textContent = '';
    }
    function ouvrir(oui, focus) {
      if (!oui) { taire(); if (reco) reco.abort(); }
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
