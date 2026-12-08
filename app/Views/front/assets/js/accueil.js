/* =====================================================================
   MAHARA · Effets de la page d'accueil
   - texte qui s'écrit / s'efface dans le titre (data-rotate)
   - compteurs animés (data-count)
   - cartes inclinées en 3D au survol (data-tilt)
   - halo lumineux qui suit la souris (.spotlight)
   - formes du hero en parallaxe (data-parallax)
   - boutons « aimantés » (.magnetic)
   - onglets « Comment ça marche » (.tabs)
   Fichier externe : la Content-Security-Policy interdit les scripts écrits dans la page.
   Tous les effets sont désactivés si l'utilisateur a demandé moins d'animations.
   ===================================================================== */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- 1. Texte qui s'écrit puis s'efface ---------- */
  document.querySelectorAll('[data-rotate]').forEach(function (el) {
    var mots;
    try { mots = JSON.parse(el.getAttribute('data-rotate')); } catch (e) { return; }
    if (!Array.isArray(mots) || mots.length < 2 || reduceMotion) return;

    var i = 0, lettres = mots[0].length, efface = false;
    function boucle() {
      var mot = mots[i];
      if (!efface) {
        lettres++;
        el.textContent = mot.slice(0, lettres);
        if (lettres >= mot.length) { efface = true; return setTimeout(boucle, 2200); }
        return setTimeout(boucle, 70);
      }
      lettres--;
      el.textContent = mot.slice(0, lettres);
      if (lettres <= 0) { efface = false; i = (i + 1) % mots.length; return setTimeout(boucle, 300); }
      setTimeout(boucle, 35);
    }
    setTimeout(function () { efface = true; boucle(); }, 2600);
  });

  /* ---------- 2. Compteurs animés quand ils deviennent visibles ---------- */
  var compteurs = document.querySelectorAll('[data-count]');
  function animer(el) {
    var cible = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduceMotion || cible === 0) { el.textContent = cible; return; }
    var debut = null, duree = Math.min(1600, 600 + cible * 40);
    function etape(t) {
      if (debut === null) debut = t;
      var p = Math.min((t - debut) / duree, 1);
      var ease = 1 - Math.pow(1 - p, 3);            // ralentit à la fin
      el.textContent = Math.round(cible * ease);
      if (p < 1) window.requestAnimationFrame(etape);
    }
    el.textContent = '0';
    window.requestAnimationFrame(etape);
  }
  if (compteurs.length && 'IntersectionObserver' in window) {
    var obs = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { animer(entry.target); obs.unobserve(entry.target); }
      });
    }, { threshold: 0.4 });
    compteurs.forEach(function (c) { obs.observe(c); });
  }

  /* ---------- 3. Halo lumineux qui suit la souris ---------- */
  if (finePointer) {
    document.querySelectorAll('.spotlight').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect();
        card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        card.style.setProperty('--my', (e.clientY - r.top) + 'px');
      });
    });
  }

  if (reduceMotion || !finePointer) return;   // la suite ne concerne que la souris et les animations

  /* ---------- 4. Inclinaison 3D des cartes ---------- */
  document.querySelectorAll('[data-tilt]').forEach(function (card) {
    var max = 6;  // degrés
    card.addEventListener('pointermove', function (e) {
      var r = card.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5;
      var y = (e.clientY - r.top) / r.height - 0.5;
      card.style.transform = 'perspective(900px) rotateX(' + (-y * max) + 'deg) rotateY(' + (x * max) + 'deg) translateY(-4px)';
    });
    card.addEventListener('pointerleave', function () { card.style.transform = ''; });
  });

  /* ---------- 5. Parallaxe des formes du hero ---------- */
  var hero = document.querySelector('.hero-modern');
  var formes = document.querySelectorAll('[data-parallax]');
  if (hero && formes.length) {
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5;
      var y = (e.clientY - r.top) / r.height - 0.5;
      formes.forEach(function (f) {
        var force = parseFloat(f.getAttribute('data-parallax')) || 0;
        f.style.translate = (x * force) + 'px ' + (y * force) + 'px';
      });
    });
  }

  /* ---------- 6. Boutons aimantés ---------- */
  document.querySelectorAll('.magnetic').forEach(function (btn) {
    btn.addEventListener('pointermove', function (e) {
      var r = btn.getBoundingClientRect();
      var x = e.clientX - r.left - r.width / 2;
      var y = e.clientY - r.top - r.height / 2;
      btn.style.transform = 'translate(' + x * 0.15 + 'px,' + y * 0.25 + 'px)';
    });
    btn.addEventListener('pointerleave', function () { btn.style.transform = ''; });
  });
})();

/* ---------- 7. Onglets « Comment ça marche » (fonctionne aussi sans animations) ---------- */
(function () {
  'use strict';
  var tablist = document.querySelector('.tabs[role="tablist"]');
  if (!tablist) return;
  var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
  var indicator = tablist.querySelector('.tab-indicator');

  function placer(tab) {
    if (!indicator) return;
    indicator.style.width = tab.offsetWidth + 'px';
    indicator.style.transform = 'translateX(' + tab.offsetLeft + 'px)';
  }
  function activer(tab, focus) {
    tabs.forEach(function (t) {
      var actif = t === tab;
      t.classList.toggle('active', actif);
      t.setAttribute('aria-selected', actif ? 'true' : 'false');
      t.tabIndex = actif ? 0 : -1;
      var panel = document.getElementById(t.getAttribute('aria-controls'));
      if (!panel) return;
      panel.hidden = !actif;
      if (actif) {
        panel.querySelectorAll('[data-reveal]').forEach(function (el) { el.removeAttribute('data-reveal'); });
        panel.classList.remove('tab-enter');
        void panel.offsetWidth;                  // relance l'animation d'entrée
        panel.classList.add('tab-enter');
      }
    });
    placer(tab);
    if (focus) tab.focus();
  }
  tabs.forEach(function (tab, i) {
    tab.tabIndex = tab.classList.contains('active') ? 0 : -1;
    tab.addEventListener('click', function () { activer(tab, false); });
    tab.addEventListener('keydown', function (e) {   // flèches gauche / droite au clavier
      if (e.key === 'ArrowRight') { e.preventDefault(); activer(tabs[(i + 1) % tabs.length], true); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); activer(tabs[(i - 1 + tabs.length) % tabs.length], true); }
    });
  });
  var actif = tablist.querySelector('.tab.active') || tabs[0];
  window.addEventListener('load', function () { placer(actif); });
  window.addEventListener('resize', function () { placer(tablist.querySelector('.tab.active') || tabs[0]); });
})();
