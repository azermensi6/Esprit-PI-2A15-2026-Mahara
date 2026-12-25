/* Calendrier de date dessiné dans le site (clair ou sombre selon le thème).
   Le champ .dp (data-cible, data-min, data-max) remplit un champ caché au format AAAA-MM-JJ. */
(function () {
  var MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var JOURS = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];

  function lire(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
  }
  function iso(d) {
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }
  function memeJour(a, b) {
    return !!a && !!b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
  }
  function el(tag, classe, texte) {
    var e = document.createElement(tag);
    if (classe) e.className = classe;
    if (texte !== undefined) e.textContent = texte;
    return e;
  }

  document.querySelectorAll('.dp').forEach(function (dp) {
    var champ = document.getElementById(dp.getAttribute('data-cible'));
    var ouvrir = dp.querySelector('.dp-champ');
    var texte = dp.querySelector('.dp-texte');
    if (!champ || !ouvrir || !texte) return;

    var min = lire(dp.getAttribute('data-min'));
    var max = lire(dp.getAttribute('data-max'));
    var auj = new Date();
    auj = new Date(auj.getFullYear(), auj.getMonth(), auj.getDate());
    var choisie = lire(champ.value);
    var vue = new Date((choisie || auj).getFullYear(), (choisie || auj).getMonth(), 1);
    var panneau = null;

    function afficher() {
      texte.textContent = choisie ? choisie.getDate() + ' ' + MOIS[choisie.getMonth()] + ' ' + choisie.getFullYear() : 'Choisir une date';
      texte.classList.toggle('dp-vide', !choisie);
    }

    function fermer() {
      if (!panneau) return;
      panneau.remove();
      panneau = null;
      ouvrir.setAttribute('aria-expanded', 'false');
    }

    function dessiner() {
      panneau.innerHTML = '';

      var entete = el('div', 'dp-entete');
      var precedent = el('button', 'dp-nav', '‹');
      var suivant = el('button', 'dp-nav', '›');
      precedent.type = suivant.type = 'button';
      precedent.setAttribute('aria-label', 'Mois précédent');
      suivant.setAttribute('aria-label', 'Mois suivant');
      var titre = el('span', 'dp-titre', MOIS[vue.getMonth()].charAt(0).toUpperCase() + MOIS[vue.getMonth()].slice(1) + ' ' + vue.getFullYear());
      precedent.addEventListener('click', function () { vue = new Date(vue.getFullYear(), vue.getMonth() - 1, 1); dessiner(); });
      suivant.addEventListener('click', function () { vue = new Date(vue.getFullYear(), vue.getMonth() + 1, 1); dessiner(); });
      entete.appendChild(precedent);
      entete.appendChild(titre);
      entete.appendChild(suivant);

      var grille = el('div', 'dp-grille');
      JOURS.forEach(function (j) { grille.appendChild(el('span', 'dp-jour-nom', j)); });

      var decalage = (vue.getDay() + 6) % 7;     // semaine qui commence le lundi
      for (var v = 0; v < decalage; v++) grille.appendChild(el('span', ''));

      var nb = new Date(vue.getFullYear(), vue.getMonth() + 1, 0).getDate();
      for (var n = 1; n <= nb; n++) {
        (function (d) {
          var b = el('button', 'dp-jour', String(d.getDate()));
          b.type = 'button';
          b.setAttribute('aria-label', d.getDate() + ' ' + MOIS[d.getMonth()] + ' ' + d.getFullYear());
          if (memeJour(d, choisie)) b.classList.add('dp-choisi');
          if (memeJour(d, auj)) b.classList.add('dp-aujourdhui');
          if ((min && d < min) || (max && d > max)) b.disabled = true;
          b.addEventListener('click', function () {
            choisie = d;
            champ.value = iso(d);
            champ.dispatchEvent(new Event('change'));
            afficher();
            fermer();
            ouvrir.focus();
          });
          grille.appendChild(b);
        })(new Date(vue.getFullYear(), vue.getMonth(), n));
      }

      panneau.appendChild(entete);
      panneau.appendChild(grille);
    }

    function ouvre() {
      if (panneau) { fermer(); return; }
      if (choisie) vue = new Date(choisie.getFullYear(), choisie.getMonth(), 1);
      panneau = el('div', 'dp-panneau');
      panneau.setAttribute('role', 'dialog');
      panneau.setAttribute('aria-label', 'Choisir une date');
      dp.appendChild(panneau);
      ouvrir.setAttribute('aria-expanded', 'true');
      dessiner();
    }

    ouvrir.addEventListener('click', ouvre);
    document.addEventListener('mousedown', function (e) { if (panneau && !dp.contains(e.target)) fermer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panneau) { fermer(); ouvrir.focus(); } });
    afficher();
  });
})();
