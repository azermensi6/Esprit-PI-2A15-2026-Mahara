/* ==========================================================
   Mahara · Tableau de bord admin en direct
   Interroge index.php?page=admin-live-data toutes les 10 s et redessine
   indicateurs, graphiques SVG, carte des gouvernorats et fil d'activité.
   ========================================================== */
(function () {
  'use strict';
  var SVGNS = 'http://www.w3.org/2000/svg';
  var COULEURS = { inscriptions: '#2675B8', missions: '#F3852C', candidatures: '#22A55B' };
  var ICONES = { mission: '📋', candidature: '📨', paiement: '💳', compte: '👤', reclamation: '🛟' };
  var precedent = {};
  var filVu = {};

  function el(nom, attrs, parent) {
    var e = document.createElementNS(SVGNS, nom);
    for (var k in attrs) e.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(e);
    return e;
  }
  function texte(parent, x, y, t, attrs) {
    var e = el('text', Object.assign({ x: x, y: y, 'font-size': 11, fill: '#5b6b86', 'font-family': 'Nunito, Arial' }, attrs || {}), parent);
    e.textContent = t;
    return e;
  }
  function format(v, f) {
    return f === 'tnd' ? Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 0 }) : String(v);
  }

  function kpis(k) {
    Array.prototype.forEach.call(document.querySelectorAll('[data-kpi]'), function (n) {
      var cle = n.getAttribute('data-kpi');
      if (!(cle in k)) return;
      var v = format(k[cle], n.getAttribute('data-format'));
      if (precedent[cle] !== undefined && precedent[cle] !== v && n.tagName === 'STRONG') {
        n.classList.add('flash'); setTimeout(function () { n.classList.remove('flash'); }, 1500);
      }
      precedent[cle] = v;
      n.textContent = v;
    });
  }

  // Courbes : 3 séries sur 14 jours
  function graphJours(svg, jours) {
    svg.textContent = '';
    var L = 640, H = 260, g = 34, b = 30, h = H - b - 14;
    var max = 1;
    jours.forEach(function (j) { max = Math.max(max, j.inscriptions, j.missions, j.candidatures); });
    max = Math.max(4, Math.ceil(max / 4) * 4);                // graduations entières (0, 1, 2, 3, 4…)
    for (var i = 0; i <= 4; i++) {
      var y = 14 + h - h * i / 4;
      el('line', { x1: g, x2: L - 8, y1: y, y2: y, stroke: '#E6EEF8' }, svg);
      texte(svg, 4, y + 4, String(Math.round(max * i / 4)));
    }
    var pas = (L - g - 16) / (jours.length - 1);
    jours.forEach(function (j, i) { if (i % 2 === 0) texte(svg, g + i * pas - 12, H - 8, j.jour); });
    Object.keys(COULEURS).forEach(function (serie) {
      var pts = jours.map(function (j, i) { return (g + i * pas) + ',' + (14 + h - h * j[serie] / max); }).join(' ');
      el('polyline', { points: pts, fill: 'none', stroke: COULEURS[serie], 'stroke-width': 2.5, 'stroke-linejoin': 'round' }, svg);
      jours.forEach(function (j, i) {
        var c = el('circle', { cx: g + i * pas, cy: 14 + h - h * j[serie] / max, r: 3, fill: COULEURS[serie] }, svg);
        el('title', {}, c).textContent = j.jour + ' : ' + j[serie] + ' ' + serie;
      });
    });
  }

  // Barres horizontales : missions par catégorie
  function graphCategories(svg, cats) {
    svg.textContent = '';
    var max = 1;
    cats.forEach(function (c) { max = Math.max(max, +c.valeur); });
    var hauteur = Math.min(34, 240 / Math.max(1, cats.length));
    cats.forEach(function (c, i) {
      var y = 10 + i * hauteur;
      texte(svg, 0, y + hauteur / 2 + 4, c.label.length > 18 ? c.label.slice(0, 17) + '…' : c.label, { 'font-size': 12, fill: '#1C335F' });
      var w = (400 - 150) * (+c.valeur) / max;
      el('rect', { x: 130, y: y + 4, width: Math.max(2, w), height: hauteur - 10, rx: 5, fill: i % 2 ? '#2675B8' : '#F3852C' }, svg);
      texte(svg, 136 + w, y + hauteur / 2 + 4, String(c.valeur), { 'font-weight': 800, fill: '#1C335F' });
    });
  }

  // Carte : intensité par gouvernorat (titres des chemins de carte-tunisie.php)
  function carte(gouv) {
    var svg = document.querySelector('[data-carte-live]');
    var info = document.querySelector('[data-info-gouv]');
    var top = document.querySelector('[data-top-gouv]');
    if (!svg) return;
    var max = 1;
    Object.keys(gouv).forEach(function (k) { max = Math.max(max, gouv[k].total); });
    Array.prototype.forEach.call(svg.querySelectorAll('.carte-gouvernorats path'), function (p) {
      var t = p.querySelector('title');
      var nom = t ? t.textContent : '';
      var d = gouv[nom] || { missions: 0, etudiants: 0, offres: 0, total: 0 };
      var k = d.total / max;
      p.style.fill = d.total ? 'rgb(' + Math.round(230 - 200 * k) + ',' + Math.round(238 - 140 * k) + ',' + Math.round(248 - 60 * k) + ')' : '#E6EEF8';
      p.onmouseenter = function () {
        info.innerHTML = '';
        var s = document.createElement('strong'); s.textContent = nom; info.appendChild(s);
        info.appendChild(document.createTextNode(' · ' + d.missions + ' mission(s), ' + d.etudiants + ' étudiant(s), ' + d.offres + ' offre(s)'));
      };
    });
    top.textContent = '';
    Object.keys(gouv).sort(function (a, b) { return gouv[b].total - gouv[a].total; }).slice(0, 5).forEach(function (nom) {
      var li = document.createElement('li');
      li.textContent = nom + ' : ' + gouv[nom].total;
      top.appendChild(li);
    });
  }

  function fil(activite) {
    var ul = document.querySelector('[data-fil]');
    var premier = Object.keys(filVu).length === 0;
    ul.textContent = '';
    activite.forEach(function (a) {
      var cle = a.type + a.texte + a.date;
      var li = document.createElement('li');
      if (!premier && !filVu[cle]) li.className = 'nouveau';
      filVu[cle] = true;
      var ic = document.createElement('span'); ic.textContent = ICONES[a.type] || '•';
      var t = document.createElement('span'); t.style.flex = '1'; t.textContent = a.texte;
      var d = document.createElement('small'); d.textContent = a.date;
      li.appendChild(ic); li.appendChild(t); li.appendChild(d);
      ul.appendChild(li);
    });
  }

  function charger() {
    if (document.hidden) return;
    fetch('index.php?page=admin-live-data', { cache: 'no-store', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        document.querySelector('[data-live-heure]').textContent = 'à jour à ' + d.heure;
        kpis(d.kpi);
        graphJours(document.querySelector('[data-graph-jours]'), d.jours);
        graphCategories(document.querySelector('[data-graph-categories]'), d.categories);
        carte(d.gouvernorats);
        fil(d.activite);
      })
      .catch(function () { document.querySelector('[data-live-heure]').textContent = 'connexion perdue, nouvel essai…'; });
  }

  document.addEventListener('DOMContentLoaded', function () {
    charger();
    setInterval(charger, 10000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) charger(); });
  });
})();
