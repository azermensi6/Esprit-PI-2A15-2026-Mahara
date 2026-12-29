/* =====================================================================
   MAHARA · Template Front Office · scripts communs
   ===================================================================== */
(function () {
  'use strict';

  // 1. Spinner : on le cache quand la page est chargée
  window.addEventListener('load', function () {
    var spinner = document.getElementById('spinner');
    if (spinner) spinner.classList.add('hide');
  });

  // 2. Menu mobile : ouvrir / fermer
  var toggler = document.querySelector('.navbar-toggler');
  var collapse = document.querySelector('.navbar-collapse');
  if (toggler && collapse) {
    toggler.addEventListener('click', function () {
      var open = collapse.classList.toggle('open');
      toggler.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    // Fermer le menu mobile après un clic sur un lien
    collapse.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        collapse.classList.remove('open');
        toggler.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // 2b. Accueil : surligner dans la navbar la section visible à l'écran
  var sectionLinks = document.querySelectorAll('.navbar-nav a.nav-link[href^="#"]');
  if (sectionLinks.length && 'IntersectionObserver' in window) {
    var linkFor = {};
    sectionLinks.forEach(function (link) { linkFor[link.getAttribute('href').slice(1)] = link; });
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        sectionLinks.forEach(function (l) { l.classList.remove('active'); });
        var link = linkFor[entry.target.id];
        if (link) link.classList.add('active');
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(linkFor).forEach(function (id) {
      var section = document.getElementById(id);
      if (section) observer.observe(section);
    });
  }

  // 3. Bouton « retour en haut »
  var backToTop = document.querySelector('.back-to-top');
  if (backToTop) {
    window.addEventListener('scroll', function () {
      backToTop.classList.toggle('show', window.scrollY > 300);
    });
    backToTop.addEventListener('click', function (e) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Bouton « Imprimer » (facture) : remplace onclick="window.print()" bloqué par la CSP
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });

  // 5. Navbar : ombre et fond flouté dès qu'on fait défiler la page + barre de progression de lecture
  var navbar = document.querySelector('.navbar');
  var progress = document.createElement('div');
  progress.className = 'scroll-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);
  var ticking = false;
  function onScroll() {
    var max = document.documentElement.scrollHeight - window.innerHeight;
    progress.style.transform = 'scaleX(' + (max > 0 ? window.scrollY / max : 0) + ')';
    if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 10);
    ticking = false;
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { window.requestAnimationFrame(onScroll); ticking = true; }
  }, { passive: true });
  onScroll();

  // 6. Apparition progressive des éléments [data-reveal] quand ils entrent à l'écran
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var reveals = document.querySelectorAll('[data-reveal]');
  if (reveals.length && 'IntersectionObserver' in window && !reduceMotion) {
    document.documentElement.classList.add('js-reveal');
    var revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        // léger décalage entre les éléments voisins d'une même grille
        var siblings = entry.target.parentElement ? entry.target.parentElement.querySelectorAll(':scope > [data-reveal]') : [];
        var index = Array.prototype.indexOf.call(siblings, entry.target);
        var delai = index > 0 ? Math.min(index, 6) * 80 : 0;
        var cible = entry.target;
        cible.style.transitionDelay = delai + 'ms';
        cible.classList.add('revealed');
        // une fois apparu, on retire le décalage pour que les effets de survol restent instantanés
        setTimeout(function () { cible.style.transitionDelay = ''; cible.removeAttribute('data-reveal'); }, delai + 750);
        revealObserver.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el) { revealObserver.observe(el); });
  }

  // 7. Petit message temporaire (toast)
  window.maharaToast = function (message) {
    var toast = document.createElement('div');
    toast.className = 'toast';
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    document.body.appendChild(toast);
    window.requestAnimationFrame(function () { toast.classList.add('show'); });
    setTimeout(function () {
      toast.classList.remove('show');
      setTimeout(function () { toast.remove(); }, 400);
    }, 3200);
  };

  // 8. Menu du compte (navbar) : se ferme avec Échap ou un clic à côté
  document.querySelectorAll('details.menu-compte').forEach(function (menu) {
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.open = false; });
    menu.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape' || !menu.open) return;
      menu.open = false;
      menu.querySelector('summary').focus();
    });
  });

  // 9. Téléphone : filtres de la liste des missions repliés derrière un bouton
  document.querySelectorAll('[data-ouvre-filtres]').forEach(function (btn) {
    var filtres = document.getElementById(btn.getAttribute('aria-controls'));
    if (!filtres) return;
    btn.addEventListener('click', function () {
      btn.setAttribute('aria-expanded', filtres.classList.toggle('ouvert') ? 'true' : 'false');
    });
  });

  // 4. Inscription : carte du type de compte sélectionnée
  var options = document.querySelectorAll('.role-option');
  options.forEach(function (option) {
    var input = option.querySelector('input[type="radio"]');
    if (!input) return;
    input.addEventListener('change', function () {
      options.forEach(function (o) { o.classList.remove('selected'); });
      option.classList.add('selected');
      var label = document.getElementById('form-role-label');
      if (label) label.textContent = option.dataset.label || '';
    });
  });
})();
