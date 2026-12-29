/* =====================================================================
 * Mahara Pass. Le chapeau de la barre de navigation ouvre le passeport
 * dans une fenêtre ; sans JavaScript, le lien mène à la page mahara-pass.
 * Grand écran : une double page à la fois. Téléphone : une page à la fois.
 * Clavier : flèches pour tourner, Échap pour refermer.
 * ===================================================================== */
(function () {
  'use strict';

  var FEUILLES = 3, DERNIERE = 6;
  var petit = window.matchMedia('(max-width: 640px)');

  function calme() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.getAttribute('data-animations') === 'reduites';
  }

  /** Rend un passeport interactif ; renvoie { fermer(callback), pas(sens) } */
  function installer(pass) {
    var livre = pass.querySelector('.pass-livre');
    var scene = pass.querySelector('.pass-scene');
    var feuilles = pass.querySelectorAll('.pass-feuille');
    var faces = pass.querySelectorAll('[data-face]');
    var noms = pass.dataset.pages.split('|');
    var bouton = pass.querySelector('[data-pass-texte]');
    var face = 0, tournees = 0;
    var depart = +pass.dataset.depart || 1;                    // 6 : page du code, après un réglage

    pass.querySelectorAll('.pass-tampons li').forEach(function (n, i) { n.style.setProperty('--n', i); });
    pass.querySelectorAll('.plein').forEach(function (n, i) { n.style.setProperty('--n', i); });

    function visibles() {
      if (face === 0) { return [0]; }
      return petit.matches ? [face] : [tournees * 2 - 1, tournees * 2];
    }

    function afficher(nouvelle) {
      var avant = tournees;
      face = Math.max(0, Math.min(DERNIERE, nouvelle));
      tournees = Math.ceil(face / 2);
      var ecart = Math.abs(tournees - avant);
      feuilles.forEach(function (f) {
        var i = +f.dataset.feuille, tournee = i < tournees;
        // En refermant tout d'un coup, les feuilles partent l'une après l'autre
        f.style.setProperty('--retard', ecart > 1 ? (tournees < avant ? avant - 1 - i : i - avant) * 0.11 + 's' : '0s');
        f.style.setProperty('--z', (tournee ? i + 1 : FEUILLES - i) + 'px');
        f.classList.toggle('tournee', tournee);
      });
      pass.toggleAttribute('data-ouvert', face > 0);
      livre.style.setProperty('--camera', face === 0 ? '0px' : petit.matches ? (face % 2 ? '100%' : '0px') : '50%');
      livre.style.removeProperty('--rx'); livre.style.removeProperty('--ry');

      var vues = visibles();
      faces.forEach(function (n) {
        var vue = vues.indexOf(+n.dataset.face) !== -1;
        n.inert = !vue;                                        // ni clavier ni lecteur d'écran sur les pages cachées
        n.classList.toggle('arrive', vue);
      });
      bouton.textContent = face > 0 ? pass.dataset.fermer : pass.dataset.ouvrir;
      pass.querySelector('[data-pass-pas="-1"]').disabled = face === 0;
      pass.querySelector('[data-pass-pas="1"]').disabled = vues.indexOf(DERNIERE) !== -1;
      pass.querySelector('[data-pass-statut]').textContent = vues.map(function (v) { return noms[v]; }).join(' · ');
    }

    function pas(sens) {
      if (petit.matches || face === 0) { afficher(face + sens); return; }
      var t = Math.max(0, Math.min(FEUILLES, tournees + sens));
      afficher(t === 0 ? 0 : t * 2 - 1);
    }

    pass.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) { return; }
      if (b.hasAttribute('data-pass-basculer')) {
        var clavier = b.closest('.pass-couverture') && document.activeElement === b;
        afficher(face > 0 ? 0 : 1);
        if (clavier) { bouton.focus({ preventScroll: true }); }   // la couverture vient de se cacher
      } else if (b.dataset.passPas) { pas(+b.dataset.passPas);
      } else if (b.hasAttribute('data-pass-copier')) {
        var champ = b.parentNode.querySelector('input'), texte = b.textContent;
        champ.select();
        var fini = function () { b.textContent = b.dataset.copie; setTimeout(function () { b.textContent = texte; }, 1500); };
        // Presse-papiers moderne : seulement en HTTPS ou sur localhost ; sinon l'ancienne commande
        if (navigator.clipboard) { navigator.clipboard.writeText(champ.value).then(fini, function () {}); } else if (document.execCommand('copy')) { fini(); }
      }
    });

    // Glisser du doigt pour tourner la page
    var departX = null, departY = 0;
    scene.addEventListener('touchstart', function (e) { departX = e.touches[0].clientX; departY = e.touches[0].clientY; }, { passive: true });
    scene.addEventListener('touchend', function (e) {
      if (departX === null) { return; }
      var dx = e.changedTouches[0].clientX - departX, dy = e.changedTouches[0].clientY - departY;
      departX = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.5) { pas(dx < 0 ? 1 : -1); }
    }, { passive: true });

    // Fermé, le passeport suit légèrement la souris
    scene.addEventListener('pointermove', function (e) {
      if (face > 0 || e.pointerType !== 'mouse' || calme()) { return; }
      var r = scene.getBoundingClientRect();
      livre.style.setProperty('--ry', ((e.clientX - r.left) / r.width - 0.5) * 34 + 'deg');
      livre.style.setProperty('--rx', (0.5 - (e.clientY - r.top) / r.height) * 18 + 'deg');
    });

    petit.addEventListener('change', function () { afficher(face); });
    afficher(0);
    var minuterie = setTimeout(function () { if (face === 0 && pass.isConnected) { afficher(petit.matches || depart < 2 ? depart : 5); } }, calme() ? 0 : 1100);

    return {
      pas: pas,
      fermer: function (suite) {
        clearTimeout(minuterie);
        var attente = face === 0 || calme() ? 0 : 950 + (tournees - 1) * 110;
        afficher(0);
        setTimeout(suite, attente);
      }
    };
  }

  // ---------- Passeport affiché dans la page ----------
  var dansPage = document.querySelector('.pass-page [data-pass]');
  var actif = dansPage ? installer(dansPage) : null;

  // ---------- Passeport dans une fenêtre, depuis le chapeau ----------
  var lien = document.querySelector('a.js-pass');
  var fenetre = null, controle = null, occupe = false;

  function quitter() {
    if (occupe || !controle) { return; }
    occupe = true;
    controle.fermer(function () {
      fenetre.classList.add('sort');
      setTimeout(function () {
        fenetre.close();
        fenetre.remove();
        fenetre = controle = null;
        occupe = false;
        lien.focus({ preventScroll: true });
        lien.classList.add('saute');                           // le chapeau salue le retour du passeport
        setTimeout(function () { lien.classList.remove('saute'); }, 1600);
      }, calme() ? 0 : 220);
    });
  }

  if (lien && typeof HTMLDialogElement === 'function') {
    lien.addEventListener('click', function (e) {
      if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
      e.preventDefault();
      if (dansPage) { dansPage.scrollIntoView({ block: 'center' }); return; }
      if (occupe || fenetre) { return; }
      occupe = true;
      fetch(lien.href + '&fragment=1', { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
        .then(function (html) {
          fenetre = document.createElement('dialog');
          fenetre.className = 'pass-fenetre';
          fenetre.setAttribute('aria-label', 'Mahara Pass');
          fenetre.innerHTML = '<button type="button" class="pass-quitter"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' + html;
          var croix = fenetre.querySelector('.pass-quitter');
          croix.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Close' : 'Fermer');
          croix.addEventListener('click', quitter);
          fenetre.addEventListener('cancel', function (ev) { ev.preventDefault(); quitter(); });
          document.body.appendChild(fenetre);
          fenetre.showModal();
          controle = installer(fenetre.querySelector('[data-pass]'));
          fenetre.querySelector('[data-pass-texte]').focus({ preventScroll: true });
          occupe = false;
        })
        .catch(function () { window.location.href = lien.href; });   // repli : la page complète
    });
  }

  document.addEventListener('keydown', function (e) {
    var c = controle || actif;
    if (!c || document.querySelector('dialog.confirmation[open]') || (e.target.tagName && /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName))) { return; }
    if (e.key === 'ArrowRight') { c.pas(1); }
    if (e.key === 'ArrowLeft') { c.pas(-1); }
  });
})();
