/* ==========================================================
   Mahara · Préférences d'affichage (panneau Paramètres)
   Chargé dans <head> AVANT l'affichage : applique tout de suite le thème
   et les réglages d'accessibilité (pas de « flash » blanc en mode sombre).
   Stockage : cookie « mahara_prefs » (1 an), sur cet appareil.
     theme     : clair | sombre | systeme
     taille    : 90 à 130 (% de la taille du texte)
     contraste, animations (1 = réduites), dys, liens : 0 | 1
     devise    : TND | EUR | USD (affichage indicatif)
   ========================================================== */
(function () {
  'use strict';

  var DEFAUT = { theme: 'clair', taille: '100', contraste: '0', animations: '0', dys: '0', liens: '0', devise: 'TND' };
  // Taux indicatifs (1 EUR = 3,40 TND ; 1 USD = 3,10 TND) : à mettre à jour ici si besoin
  var TAUX = { TND: 1, EUR: 3.40, USD: 3.10 };
  var SYMBOLE = { TND: 'TND', EUR: '€', USD: '$' };

  function lire() {
    var prefs = {}, k;
    for (k in DEFAUT) prefs[k] = DEFAUT[k];
    var m = document.cookie.match(/(?:^|;\s*)mahara_prefs=([^;]*)/);
    if (m) {
      decodeURIComponent(m[1]).split('&').forEach(function (paire) {
        var p = paire.split('=');
        if (p.length === 2 && Object.prototype.hasOwnProperty.call(DEFAUT, p[0])) prefs[p[0]] = p[1];
      });
    }
    return prefs;
  }

  function ecrire(prefs) {
    var parts = [], k;
    for (k in DEFAUT) parts.push(k + '=' + String(prefs[k]).replace(/[^A-Za-z0-9]/g, ''));
    document.cookie = 'mahara_prefs=' + encodeURIComponent(parts.join('&')) + ';path=/;max-age=31536000;SameSite=Lax';
  }

  function appliquer(prefs) {
    var html = document.documentElement;
    var sombre = prefs.theme === 'sombre' ||
      (prefs.theme === 'systeme' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    html.classList.toggle('theme-sombre', sombre);
    html.setAttribute('data-theme', sombre ? 'sombre' : 'clair');     // même thème pour le module Recrutement (recrutement.css)
    try { window.localStorage.setItem('mahara-theme', sombre ? 'sombre' : 'clair'); } catch (e) { /* stockage bloqué */ }
    html.classList.toggle('a11y-contraste', prefs.contraste === '1');
    html.classList.toggle('a11y-animations', prefs.animations === '1');
    html.classList.toggle('a11y-dys', prefs.dys === '1');
    html.classList.toggle('a11y-liens', prefs.liens === '1');
    var taille = Math.min(130, Math.max(90, parseInt(prefs.taille, 10) || 100));
    html.classList.toggle('a11y-taille', taille !== 100);   // body { zoom: var(--echelle-texte) } (metiers.css)
    html.style.setProperty('--echelle-texte', taille / 100);
  }

  // Prix : <span data-prix-tnd="150.00">150 TND</span> -> « ≈ 44 € » si la devise choisie est l'euro
  function convertirPrix(prefs) {
    var devise = TAUX[prefs.devise] ? prefs.devise : 'TND';
    var els = document.querySelectorAll('[data-prix-tnd]');
    Array.prototype.forEach.call(els, function (el) {
      if (!el.hasAttribute('data-prix-original')) el.setAttribute('data-prix-original', el.textContent);
      if (devise === 'TND') { el.textContent = el.getAttribute('data-prix-original'); el.removeAttribute('title'); return; }
      var tnd = parseFloat(el.getAttribute('data-prix-tnd')) || 0;
      var montant = tnd / TAUX[devise];
      el.textContent = '≈ ' + montant.toLocaleString('fr-FR', { maximumFractionDigits: montant < 100 ? 2 : 0 }) + ' ' + SYMBOLE[devise];
      el.title = el.getAttribute('data-prix-original') + ' (taux indicatif)';
    });
  }

  var prefs = lire();
  appliquer(prefs);

  // API utilisée par la page Paramètres
  window.MaharaPrefs = {
    lire: lire,
    changer: function (cle, valeur) {
      prefs = lire();
      prefs[cle] = String(valeur);
      ecrire(prefs);
      appliquer(prefs);
      convertirPrix(prefs);
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    convertirPrix(prefs);

    // Page Paramètres : chaque contrôle [data-pref="cle"] modifie la préférence immédiatement
    var controles = document.querySelectorAll('[data-pref]');
    Array.prototype.forEach.call(controles, function (c) {
      var cle = c.getAttribute('data-pref');
      if (c.type === 'checkbox') c.checked = prefs[cle] === '1';
      else if (c.type === 'radio') c.checked = c.value === prefs[cle];
      else c.value = prefs[cle];
      c.addEventListener(c.type === 'range' ? 'input' : 'change', function () {
        var v = c.type === 'checkbox' ? (c.checked ? '1' : '0') : c.value;
        window.MaharaPrefs.changer(cle, v);
        var sortie = document.querySelector('[data-pref-sortie="' + cle + '"]');
        if (sortie) sortie.textContent = v + ' %';
        var ok = document.querySelector('[data-pref-ok]');
        if (ok) { ok.hidden = false; clearTimeout(ok._t); ok._t = setTimeout(function () { ok.hidden = true; }, 1800); }
      });
      var sortie = document.querySelector('[data-pref-sortie="' + cle + '"]');
      if (sortie) sortie.textContent = prefs[cle] + ' %';
    });
  });

  // Thème « comme mon appareil » : suivre le changement du système en direct
  if (window.matchMedia) {
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    var suivre = function () { if (lire().theme === 'systeme') appliquer(lire()); };
    if (mq.addEventListener) mq.addEventListener('change', suivre); else if (mq.addListener) mq.addListener(suivre);
  }
})();
