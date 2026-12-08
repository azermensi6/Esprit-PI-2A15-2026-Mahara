/* =====================================================================
   MAHARA · Portfolio : animations des récompenses
   - confettis quand un badge vient d'être débloqué ([data-celebrate])
   - compteur de points animé ([data-count])
   Fichier externe (CSP) ; désactivé si l'utilisateur préfère moins d'animations.
   ===================================================================== */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Compteur de points ---------- */
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var cible = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduceMotion || cible === 0) return;
    var debut = null;
    function etape(t) {
      if (debut === null) debut = t;
      var p = Math.min((t - debut) / 1200, 1);
      el.textContent = Math.round(cible * (1 - Math.pow(1 - p, 3)));
      if (p < 1) window.requestAnimationFrame(etape);
    }
    el.textContent = '0';
    window.addEventListener('load', function () { window.requestAnimationFrame(etape); });
  });

  /* ---------- Confettis ---------- */
  if (!document.querySelector('[data-celebrate]') || reduceMotion) return;

  function lancerConfettis() {
    var canvas = document.createElement('canvas');
    canvas.className = 'confetti-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    var w = canvas.width = window.innerWidth;
    var h = canvas.height = window.innerHeight;
    var couleurs = ['#F3852C', '#2675B8', '#1C335F', '#FFD2A8', '#22A55B'];
    var pieces = [];
    for (var i = 0; i < 160; i++) {
      pieces.push({
        x: w / 2 + (Math.random() - 0.5) * 200,
        y: h / 3,
        vx: (Math.random() - 0.5) * 16,
        vy: Math.random() * -14 - 4,
        taille: Math.random() * 8 + 5,
        angle: Math.random() * Math.PI,
        rotation: (Math.random() - 0.5) * 0.3,
        couleur: couleurs[i % couleurs.length]
      });
    }
    var debut = null;
    function frame(t) {
      if (debut === null) debut = t;
      ctx.clearRect(0, 0, w, h);
      pieces.forEach(function (p) {
        p.vy += 0.35;            // gravité
        p.vx *= 0.99;
        p.x += p.vx;
        p.y += p.vy;
        p.angle += p.rotation;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.angle);
        ctx.fillStyle = p.couleur;
        ctx.fillRect(-p.taille / 2, -p.taille / 4, p.taille, p.taille / 2);
        ctx.restore();
      });
      if (t - debut < 3500) window.requestAnimationFrame(frame);
      else canvas.remove();
    }
    window.requestAnimationFrame(frame);
  }

  window.addEventListener('load', function () { setTimeout(lancerConfettis, 300); });
})();
