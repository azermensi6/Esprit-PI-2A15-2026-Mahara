/* =====================================================================
 * Paramètres d'affichage — commun au front office et au back office
 *   1. Applique les réglages AVANT l'affichage (fichier chargé dans <head>,
 *      après theme-sombre.js) : attributs data-* sur la balise <html>.
 *   2. Page « Paramètres » (formulaire #form-parametres) : chaque choix est
 *      appliqué et enregistré tout de suite, sans recharger la page.
 *   4. Devise d'affichage : les prix écrits par prix() (app/helpers.php),
 *      <span data-prix-tnd="150.00">150 TND</span>, sont convertis en € ou en $.
 * Les choix restent dans le navigateur (localStorage), comme le mode sombre :
 * le thème garde sa clé « mahara-theme », donc le bouton soleil / lune et
 * cette page restent toujours d'accord.
 * Valeurs identiques à ParametresController (THEMES, TAILLES, OPTIONS).
 * Fichier séparé, aucun script dans les pages : respect de la Content-Security-Policy.
 * ===================================================================== */
(function () {
  'use strict';

  var racine = document.documentElement;

  /* ---------- Réglages : nom => clé du localStorage, valeurs autorisées (la première = par défaut) ---------- */
  var CLES = {
    theme: 'mahara-theme',
    texte: 'mahara-texte',
    contraste: 'mahara-contraste',
    animations: 'mahara-animations',
    liens: 'mahara-liens',
    lecture: 'mahara-lecture',
    densite: 'mahara-densite',
    devise: 'mahara-devise'
  };
  var VALEURS = {
    theme: ['clair', 'sombre', 'auto'],
    texte: ['normal', 'grand', 'tres-grand'],
    contraste: ['normal', 'eleve'],
    animations: ['normales', 'reduites'],
    liens: ['normaux', 'soulignes'],
    lecture: ['normale', 'facile'],
    densite: ['normale', 'compacte'],
    devise: ['TND', 'EUR', 'USD']
  };

  // Devise : taux indicatifs (1 EUR = 3,40 TND ; 1 USD = 3,10 TND), à mettre à jour ici si besoin
  var TAUX = { TND: 1, EUR: 3.40, USD: 3.10 };
  var SYMBOLE = { TND: 'TND', EUR: '€', USD: '$' };

  var lire = function (cle) { try { return window.localStorage.getItem(cle); } catch (e) { return null; } };
  var ecrire = function (cle, valeur) { try { window.localStorage.setItem(cle, valeur); } catch (e) { /* stockage bloqué */ } };
  var effacer = function (cle) { try { window.localStorage.removeItem(cle); } catch (e) { /* stockage bloqué */ } };

  /** Valeur enregistrée si elle est autorisée, sinon la valeur par défaut */
  function valeur(nom) {
    var v = lire(CLES[nom]);
    return VALEURS[nom].indexOf(v) !== -1 ? v : VALEURS[nom][0];
  }

  /* ---------- 1. Appliquer les réglages sur <html> ---------- */
  var systemeSombre = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function appliquer() {
    var theme = valeur('theme');
    var sombre = theme === 'sombre' || (theme === 'auto' && systemeSombre !== null && systemeSombre.matches);
    if (sombre) { racine.setAttribute('data-theme', 'sombre'); } else { racine.removeAttribute('data-theme'); }
    racine.classList.toggle('theme-sombre', sombre);   // mêmes couleurs sombres pour les styles de metiers.css (cloche, badges, messagerie…)

    Object.keys(VALEURS).forEach(function (nom) {
      if (nom === 'theme') { return; }
      var v = valeur(nom);
      // valeur par défaut : pas d'attribut (la page garde son style normal)
      if (v === VALEURS[nom][0]) { racine.removeAttribute('data-' + nom); } else { racine.setAttribute('data-' + nom, v); }
    });
  }
  appliquer();

  /* ---------- 4. Devise : convertir les prix [data-prix-tnd] de la page ---------- */
  function convertirPrix() {
    var devise = valeur('devise');
    document.querySelectorAll('[data-prix-tnd]').forEach(function (el) {
      if (!el.hasAttribute('data-prix-original')) { el.setAttribute('data-prix-original', el.textContent); }
      if (devise === 'TND') {
        el.textContent = el.getAttribute('data-prix-original');
        el.removeAttribute('title');
        return;
      }
      var montant = (parseFloat(el.getAttribute('data-prix-tnd')) || 0) / TAUX[devise];
      var bloc = el.closest('[lang]');
      var format = bloc && bloc.getAttribute('lang') === 'en' ? 'en-US' : 'fr-FR';
      el.textContent = '≈ ' + montant.toLocaleString(format, { maximumFractionDigits: montant < 100 ? 2 : 0 }) + ' ' + SYMBOLE[devise];
      el.title = el.getAttribute('data-prix-original') + ' (taux indicatif)';
    });
  }
  document.addEventListener('DOMContentLoaded', convertirPrix);

  // Thème « Automatique » : suit l'appareil s'il passe en clair / sombre pendant la visite
  if (systemeSombre !== null) {
    var suivreAppareil = function () { if (valeur('theme') === 'auto') { appliquer(); } };
    if (systemeSombre.addEventListener) { systemeSombre.addEventListener('change', suivreAppareil); }
    else if (systemeSombre.addListener) { systemeSombre.addListener(suivreAppareil); }
  }

  /* ---------- 2. Page « Paramètres » ---------- */
  var rafraichirPage = function () { /* remplacée par remplir() sur la page « Paramètres » */ };

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('form-parametres');
    if (!form) { return; }
    var statut = document.getElementById('parametres-statut');
    var minuterie = null;
    // Messages traduits fournis par la page (data-msg-…), en français par défaut (back office)
    var message = function (nom, defaut) { return form.getAttribute('data-msg-' + nom) || defaut; };

    /** Coche les choix enregistrés */
    function remplir() {
      Object.keys(VALEURS).forEach(function (nom) {
        var v = valeur(nom);
        form.querySelectorAll('[name="' + nom + '"]').forEach(function (champ) {
          champ.checked = v === champ.value;     // bouton radio ou case à cocher
        });
      });
      var theme = form.querySelector('[data-theme-actuel]');
      if (theme) {
        theme.textContent = valeur('theme') === 'auto'
          ? (racine.getAttribute('data-theme') === 'sombre'
            ? message('sombre', 'Votre appareil est en mode sombre.')
            : message('clair', 'Votre appareil est en mode clair.'))
          : '';
      }
    }

    /** Message lu par les lecteurs d'écran (zone role="status"), effacé après 3 secondes */
    function annoncer(message) {
      if (!statut) { return; }
      statut.textContent = message;
      clearTimeout(minuterie);
      minuterie = setTimeout(function () { statut.textContent = ''; }, 3000);
    }

    form.addEventListener('change', function (e) {
      var champ = e.target;
      if (!champ.name || !CLES[champ.name]) { return; }
      // case décochée : retour à la valeur par défaut
      var v = champ.type === 'checkbox' ? (champ.checked ? champ.value : VALEURS[champ.name][0]) : champ.value;
      if (VALEURS[champ.name].indexOf(v) === -1) { return; }
      ecrire(CLES[champ.name], v);
      appliquer();
      remplir();
      convertirPrix();
      annoncer(message('enregistre', 'Paramètre enregistré.'));
    });

    // Rien n'est envoyé au serveur : tout est enregistré dans le navigateur
    form.addEventListener('submit', function (e) { e.preventDefault(); });

    var reinitialiser = form.querySelector('[data-reinitialiser]');
    if (reinitialiser) {
      reinitialiser.addEventListener('click', function () {
        Object.keys(CLES).forEach(function (nom) { effacer(CLES[nom]); });
        appliquer();
        remplir();
        convertirPrix();
        annoncer(message('defaut', 'Paramètres par défaut rétablis.'));
      });
    }

    // Le bouton soleil / lune de l'en-tête change aussi le thème : la page suit
    new MutationObserver(remplir).observe(racine, { attributes: true, attributeFilter: ['data-theme'] });

    rafraichirPage = remplir;
    remplir();
  });

  /* ---------- 3. Accès à la page « Paramètres » ----------
   * Icône engrenage dans la barre de navigation, sur toutes les pages (includes/navbar.php) :
   * rien à ajouter ici en JavaScript. Le bouton « Copier la clé » est géré par metiers.js. */

  /* ---------- Autre onglet du site : mêmes réglages partout ---------- */
  window.addEventListener('storage', function (e) {
    if (e.key === null || Object.keys(CLES).some(function (nom) { return CLES[nom] === e.key; })) {
      appliquer();
      rafraichirPage();
      convertirPrix();
    }
  });
})();
