/* =====================================================================
   MAHARA · Section vidéo (pause/lecture) + barre flottante « 2 min »
   Fichier externe : la Content-Security-Policy interdit les scripts dans la page.
   ===================================================================== */
(function () {
  'use strict';

  /* ---------- 1. Bouton pause / lecture de l'animation ---------- */
  document.querySelectorAll('[data-demo]').forEach(function (ecran) {
    var bouton = ecran.querySelector('.demo-play');
    if (!bouton) return;
    bouton.addEventListener('click', function () {
      var enPause = ecran.classList.toggle('is-paused');
      bouton.setAttribute('aria-label', enPause ? 'Lire l\'animation' : 'Mettre l\'animation en pause');
      bouton.setAttribute('aria-pressed', enPause ? 'true' : 'false');
    });
    // Économie : l'animation tourne seulement quand elle est visible à l'écran
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (bouton.getAttribute('aria-pressed') === 'true') return;   // pause choisie par l'utilisateur
          ecran.classList.toggle('is-paused', !e.isIntersecting);
        });
      }, { threshold: 0.2 }).observe(ecran);
    }
  });

  /* ---------- 2. Barre flottante ---------- */
  var barre = document.querySelector('[data-barre-cta]');
  if (!barre) return;

  var CLE = 'mahara_barre_cta_fermee';
  function lire() { try { return window.sessionStorage.getItem(CLE) === '1'; } catch (e) { return false; } }
  function ecrire() { try { window.sessionStorage.setItem(CLE, '1'); } catch (e) { /* stockage indisponible */ } }

  if (lire()) { barre.hidden = true; return; }
  barre.hidden = false;

  var hero = document.getElementById('haut');
  var cta = document.getElementById('rejoindre');
  function mettreAJour() {
    var seuil = hero ? hero.offsetHeight * 0.6 : 400;
    var visible = window.scrollY > seuil;
    // on la cache quand le grand bloc « Rejoindre » est déjà à l'écran (doublon)
    if (visible && cta) {
      var r = cta.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) visible = false;
    }
    barre.classList.toggle('visible', visible);
    barre.setAttribute('aria-hidden', visible ? 'false' : 'true');
    barre.querySelectorAll('a, button').forEach(function (el) { el.tabIndex = visible ? 0 : -1; });
  }
  var attente = false;
  window.addEventListener('scroll', function () {
    if (attente) return;
    attente = true;
    window.requestAnimationFrame(function () { mettreAJour(); attente = false; });
  }, { passive: true });
  mettreAJour();

  var fermer = barre.querySelector('.barre-cta-fermer');
  if (fermer) {
    fermer.addEventListener('click', function () {
      barre.classList.remove('visible');
      ecrire();
      setTimeout(function () { barre.hidden = true; }, 450);
    });
  }
})();
