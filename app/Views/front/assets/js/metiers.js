/* ==========================================================
   Mahara · Petits comportements communs des métiers avancés
   (chargé sur toutes les pages du front office)
   ========================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    // Détecteur d'humain : bouton « Autre code » du captcha
    Array.prototype.forEach.call(document.querySelectorAll('[data-captcha-nouveau]'), function (bouton) {
      bouton.addEventListener('click', function () {
        var img = bouton.parentNode.querySelector('[data-captcha-image]');
        if (img) img.src = 'index.php?page=captcha&t=' + Date.now();
        var champ = document.getElementById('captcha');
        if (champ) { champ.value = ''; champ.focus(); }
      });
    });

    // Publier une mission : afficher « points » (citoyenne) ou « budget » (rémunérée)
    var radiosType = document.querySelectorAll('[data-type-mission]');
    function majTypeMission() {
      var citoyenne = document.getElementById('type-citoyenne');
      var estCitoyenne = !!(citoyenne && citoyenne.checked);
      Array.prototype.forEach.call(document.querySelectorAll('[data-si-citoyenne]'), function (el) { el.hidden = !estCitoyenne; });
      Array.prototype.forEach.call(document.querySelectorAll('[data-si-standard]'), function (el) { el.hidden = estCitoyenne; });
    }
    Array.prototype.forEach.call(radiosType, function (r) { r.addEventListener('change', majTypeMission); });
    if (radiosType.length) majTypeMission();

    // Postuler : carte et distance entre la ville de l'étudiant et celle de la mission (aucun service extérieur)
    var carte = document.querySelector('[data-carte-candidature]');
    var choixVille = document.querySelector('[data-carte-ville]');
    if (carte && choixVille) {
      var villes = JSON.parse(carte.getAttribute('data-villes'));
      var mission = villes[carte.getAttribute('data-mission')];
      var point = carte.querySelector('[data-pt-etudiant]');
      var trajet = carte.querySelector('[data-trajet]');
      var sortie = carte.querySelector('[data-distance]');
      var rad = function (d) { return d * Math.PI / 180; };
      var majCarte = function () {
        var v = villes[choixVille.value];
        var visible = v ? 'visible' : 'hidden';
        point.setAttribute('visibility', visible);
        trajet.setAttribute('visibility', visible);
        if (!v) { sortie.textContent = '—'; return; }
        point.setAttribute('cx', v.x); point.setAttribute('cy', v.y);
        trajet.setAttribute('x1', v.x); trajet.setAttribute('y1', v.y);
        trajet.setAttribute('x2', mission.x); trajet.setAttribute('y2', mission.y);
        // formule de haversine (même calcul que App\Models\Tunisie::distance côté serveur)
        var dLat = rad(mission.lat - v.lat), dLon = rad(mission.lon - v.lon);
        var h = Math.pow(Math.sin(dLat / 2), 2) + Math.cos(rad(v.lat)) * Math.cos(rad(mission.lat)) * Math.pow(Math.sin(dLon / 2), 2);
        var km = Math.round(2 * 6371 * Math.asin(Math.sqrt(h)));
        sortie.textContent = km === 0 ? 'Même ville 🎉' : km + ' km';
      };
      choixVille.addEventListener('change', majCarte);
      majCarte();
    }

    // Forum d'une formation : rafraîchi toutes les 10 s (sauf si l'utilisateur est en train d'écrire une réponse)
    var forum = document.querySelector('[data-forum]');
    if (forum && window.fetch) {
      setInterval(function () {
        if (document.hidden || forum.contains(document.activeElement)) return;
        var enCours = Array.prototype.some.call(forum.querySelectorAll('input[name="contenu"]'), function (c) { return c.value !== ''; });
        var ouvert = forum.querySelector('details[open]');
        if (enCours || ouvert) return;
        fetch('index.php?page=forum-fragment&id=' + encodeURIComponent(forum.getAttribute('data-id')), { cache: 'no-store' })
          .then(function (r) { return r.ok ? r.text() : null; })
          .then(function (html) { if (html !== null) forum.innerHTML = html; })
          .catch(function () {});
      }, 10000);
    }

    // Animation d'accueil après la connexion : clic ou Échap pour la passer, puis retirée de la page
    var anim = document.querySelector('[data-anim-connexion]');
    if (anim) {
      var passer = function () { anim.classList.add('passee'); };
      anim.addEventListener('click', passer);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') passer(); }, { once: true });
      anim.addEventListener('animationend', function (e) { if (e.target === anim) anim.remove(); });
    }

    // Copier dans le presse-papiers : <button data-copier="#id-element">
    Array.prototype.forEach.call(document.querySelectorAll('[data-copier]'), function (bouton) {
      bouton.addEventListener('click', function () {
        var cible = document.querySelector(bouton.getAttribute('data-copier'));
        if (!cible || !navigator.clipboard) return;
        navigator.clipboard.writeText(cible.textContent.replace(/\s+/g, '')).then(function () {
          var texte = bouton.textContent; bouton.textContent = 'Copié ✓';
          setTimeout(function () { bouton.textContent = texte; }, 1500);
        });
      });
    });
  });
})();
