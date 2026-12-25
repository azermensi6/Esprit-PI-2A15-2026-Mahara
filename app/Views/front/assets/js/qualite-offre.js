/* =====================================================================
 * Module P3 · Recrutement — métier avancé : score de qualité en direct
 * Formulaire « Publier une offre » (recruteur) : le score sur 100 et les
 * conseils se mettent à jour pendant la saisie.
 * Les règles viennent du serveur (OffreController::reglesQualite, attribut
 * data-regles) : même calcul que le score affiché dans le back office.
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * ===================================================================== */
(function () {
  'use strict';

  var zone = document.getElementById('qualite-live');
  var form = document.getElementById('form-offre');
  if (!zone || !form) { return; }

  var regles;
  try { regles = JSON.parse(zone.getAttribute('data-regles')); } catch (e) { return; }

  var scoreTexte = zone.querySelector('[data-score]');
  var niveauTexte = zone.querySelector('[data-niveau]');
  var pastille = zone.querySelector('[data-score-pastille]');
  var jauge = zone.querySelector('[data-jauge]');
  var conseils = zone.querySelector('[data-conseils]');
  var annonce = zone.querySelector('[data-annonce]');

  /** Critères qui dépendent de la fiche de l'entreprise (modifiables dans « Mon entreprise ») */
  var CRITERES_ENTREPRISE = ['logo', 'secteur', 'site_web'];

  function valeur(nom) {
    var champ = form.elements[nom];
    return champ ? String(champ.value || '').trim() : '';
  }

  /** Nombre de jours entre aujourd'hui et la date limite (-1 si la date est vide ou invalide) */
  function joursRestants(texte) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(texte)) { return -1; }
    var limite = new Date(texte + 'T00:00:00');
    var aujourdhui = new Date();
    aujourdhui.setHours(0, 0, 0, 0);
    return Math.floor((limite - aujourdhui) / 86400000);
  }

  function calculer() {
    var c = regles.criteres;
    var longueur = Array.from(valeur('description')).length;
    var mots = valeur('titre').split(/\s+/).filter(Boolean).length;
    var accessible = form.elements.accessible && form.elements.accessible.checked;

    var points = {
      description: longueur >= regles.descriptionComplete ? c.description.max
        : (longueur >= regles.descriptionMoyenne ? Math.floor(c.description.max / 2) : 0),
      salaire: valeur('salaire') !== '' ? c.salaire.max : 0,
      ville: valeur('ville') !== '' ? c.ville.max : 0,
      titre: mots >= 2 ? c.titre.max : 0,
      delai: joursRestants(valeur('date_limite')) >= regles.delaiMin ? c.delai.max : 0,
      accessible: accessible ? c.accessible.max : 0,
      logo: regles.entreprise.logo ? c.logo.max : 0,
      secteur: regles.entreprise.secteur ? c.secteur.max : 0,
      site_web: regles.entreprise.site_web ? c.site_web.max : 0
    };

    var score = 0;
    Object.keys(points).forEach(function (cle) { score += points[cle]; });

    var niveau = 'faible';
    Object.keys(regles.niveaux).some(function (cle) {
      if (score >= regles.niveaux[cle].minimum) { niveau = cle; return true; }
      return false;
    });
    return { score: score, niveau: niveau, points: points };
  }

  function afficher(annoncer) {
    var r = calculer();
    var libelle = regles.niveaux[r.niveau].libelle;

    scoreTexte.textContent = r.score;
    niveauTexte.textContent = libelle;
    pastille.className = 'qualite-live-score qualite-live-' + r.niveau;
    jauge.style.width = r.score + '%';
    jauge.className = 'qualite-live-' + r.niveau;

    // Conseils : seulement les critères qui ne sont pas remplis
    conseils.textContent = '';
    Object.keys(regles.criteres).forEach(function (cle) {
      var critere = regles.criteres[cle];
      if (r.points[cle] === critere.max) { return; }
      var li = document.createElement('li');
      var titre = document.createElement('strong');
      titre.textContent = critere.libelle + ' (+' + (critere.max - r.points[cle]) + ')';
      li.appendChild(titre);
      li.appendChild(document.createTextNode(' ' + critere.conseil + ' '));
      if (CRITERES_ENTREPRISE.indexOf(cle) !== -1) {
        var lien = document.createElement('a');
        lien.href = 'index.php?page=mon-entreprise';
        lien.textContent = 'Compléter la fiche';
        li.appendChild(lien);
      }
      conseils.appendChild(li);
    });
    if (!conseils.firstChild) {
      var bravo = document.createElement('li');
      bravo.className = 'qualite-live-complet';
      bravo.textContent = 'Votre offre remplit tous les critères.';
      conseils.appendChild(bravo);
    }

    // Lecteurs d'écran : le score est annoncé quand un champ est quitté, pas à chaque touche
    if (annoncer && annonce) { annonce.textContent = 'Qualité de votre offre : ' + r.score + ' sur 100, ' + libelle + '.'; }
  }

  form.addEventListener('input', function () { afficher(false); });
  form.addEventListener('change', function () { afficher(true); });

  zone.hidden = false;      // sans JavaScript, le cadre reste caché
  afficher(false);
})();
