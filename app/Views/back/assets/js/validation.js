/* =====================================================================
   MAHARA · Validation des formulaires côté navigateur (JavaScript)
   ---------------------------------------------------------------------
   - Mêmes règles que la validation PHP des contrôleurs (le PHP reste
     la vraie protection : le JavaScript peut être désactivé ou contourné).
   - Fichier externe (et non <script> dans la page) : la Content-Security-Policy
     définie dans index.php bloque les scripts écrits directement dans le HTML.
   - Chaque message s'affiche dans l'élément [data-erreur="nom_du_champ"] du formulaire.
   Le même fichier est utilisé par le front office et le back office.
   ===================================================================== */
(function () {
  'use strict';

  var NOM   = /^\p{L}[\p{L}\p{N} '.&-]{1,49}$/u;   // 2 à 50 caractères, commence par une lettre
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var TEL   = /^[0-9]{8}$/;

  /**
   * Branche une validation sur le formulaire #id.
   * regles(val, brut, erreur, form) : val() lit un champ sans les espaces autour,
   * brut() le lit tel quel (mots de passe), erreur(champ, message) affiche le message ('' = pas d'erreur).
   */
  function valider(id, regles) {
    var form = document.getElementById(id);
    if (!form) return;

    form.addEventListener('submit', function (ev) {
      var ok = true;
      function champ(nom) { return form.elements[nom]; }
      function brut(nom) { var el = champ(nom); return el ? el.value : ''; }
      function val(nom) { return brut(nom).trim(); }
      function erreur(nom, message) {
        var zone = form.querySelector('[data-erreur="' + nom + '"]');
        if (zone) zone.textContent = message;
        if (message) ok = false;
      }

      regles(val, brut, erreur, form);

      if (!ok) {
        ev.preventDefault();   // on bloque l'envoi tant qu'il reste des erreurs
        var premiere = form.querySelector('[data-erreur]:not(:empty)');
        if (premiere) premiere.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  function longueur(texte, min, max) { return texte.length >= min && texte.length <= max; }

  /* ---------- Connexion (front et back office) ---------- */
  valider('form-connexion', function (val, brut, erreur) {
    erreur('email', EMAIL.test(val('email')) ? '' : 'Saisissez une adresse email valide.');
    erreur('mot_de_passe', brut('mot_de_passe') !== '' ? '' : 'Saisissez votre mot de passe.');
  });

  /* ---------- Inscription ---------- */
  valider('form-inscription', function (val, brut, erreur, form) {
    var min = parseInt(form.dataset.mdpMin || '8', 10);
    erreur('nom', NOM.test(val('nom')) ? '' : 'Le nom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('prenom', NOM.test(val('prenom')) ? '' : 'Le prénom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('email', EMAIL.test(val('email')) ? '' : 'Adresse email invalide.');
    var tel = val('telephone').replace(/\s/g, '');
    erreur('telephone', tel === '' || TEL.test(tel) ? '' : 'Le téléphone doit contenir exactement 8 chiffres.');
    erreur('mot_de_passe', brut('mot_de_passe').length >= min ? '' : 'Le mot de passe doit contenir au moins ' + min + ' caractères.');
    erreur('confirmation', brut('mot_de_passe') === brut('confirmation') ? '' : 'Les mots de passe ne correspondent pas.');
  });

  /* ---------- Profil (front office) ---------- */
  valider('form-profil', function (val, brut, erreur, form) {
    var min = parseInt(form.dataset.mdpMin || '8', 10);
    erreur('nom', NOM.test(val('nom')) ? '' : 'Le nom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('prenom', NOM.test(val('prenom')) ? '' : 'Le prénom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('email', EMAIL.test(val('email')) ? '' : 'Adresse email invalide.');
    var tel = val('telephone').replace(/\s/g, '');
    erreur('telephone', tel === '' || TEL.test(tel) ? '' : 'Le téléphone doit contenir exactement 8 chiffres.');

    var actuel = brut('mot_de_passe_actuel'), mdp = brut('mot_de_passe');
    var change = actuel !== '' || mdp !== '';
    erreur('mot_de_passe_actuel', change && actuel === '' ? 'Saisissez votre mot de passe actuel.' : '');
    erreur('mot_de_passe', change && mdp.length < min ? 'Le nouveau mot de passe doit contenir au moins ' + min + ' caractères.' : '');
    erreur('confirmation', change && mdp !== brut('confirmation') ? 'Les mots de passe ne correspondent pas.' : '');
  });

  /* ---------- Utilisateur (back office) ---------- */
  valider('form-utilisateur', function (val, brut, erreur, form) {
    var ajout = form.dataset.mode === 'ajout';
    var min = parseInt(form.dataset.mdpMin || '8', 10);
    erreur('nom', NOM.test(val('nom')) ? '' : 'Le nom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('prenom', NOM.test(val('prenom')) ? '' : 'Le prénom doit contenir 2 à 50 caractères et commencer par une lettre.');
    erreur('email', EMAIL.test(val('email')) ? '' : 'Adresse email invalide.');
    var tel = val('telephone').replace(/\s/g, '');
    erreur('telephone', tel === '' || TEL.test(tel) ? '' : 'Le téléphone doit contenir exactement 8 chiffres.');
    if (!form.elements.role.disabled) {
      erreur('role', val('role') !== '' ? '' : 'Choisissez un rôle.');
    }
    var mdp = brut('mot_de_passe');
    erreur('mot_de_passe', ajout && mdp === '' ? 'Le mot de passe est obligatoire.'
                         : (mdp !== '' && mdp.length < min) ? 'Le mot de passe doit contenir au moins ' + min + ' caractères.' : '');
    erreur('confirmation', mdp === brut('confirmation') ? '' : 'Les mots de passe ne correspondent pas.');
  });

  /* ---------- Majuscule automatique : nom et prénom ---------- */
  // Pendant la saisie : « esra » devient « Esra », « ben salah » devient « Ben Salah ».
  // Le PHP applique la même règle à l'enregistrement (majusculeNom() dans app/helpers.php).
  function majusculeNom(texte) {
    return texte.replace(/(^|[\s'’-])(\p{Ll})/gu, function (tout, avant, lettre) {
      return avant + lettre.toLocaleUpperCase('fr');
    });
  }
  ['form-inscription', 'form-profil', 'form-utilisateur'].forEach(function (id) {
    var form = document.getElementById(id);
    if (!form) return;
    ['nom', 'prenom'].forEach(function (nom) {
      var champ = form.elements[nom];
      if (!champ || !champ.addEventListener) return;
      champ.setAttribute('autocapitalize', 'words');   // clavier du téléphone : majuscule proposée
      champ.addEventListener('input', function (ev) {
        if (ev.isComposing) return;                       // saisie en cours (clavier arabe, accents…)
        var nouveau = majusculeNom(champ.value);
        if (nouveau === champ.value) return;
        var debut = champ.selectionStart, fin = champ.selectionEnd;
        champ.value = nouveau;
        if (debut !== null) champ.setSelectionRange(debut, fin);   // le curseur reste à sa place
      });
    });
  });

  /* ---------- Réclamation (front office) ---------- */
  valider('form-reclamation', function (val, brut, erreur) {
    erreur('sujet', longueur(val('sujet'), 5, 150) ? '' : 'Le sujet doit contenir entre 5 et 150 caractères.');
    erreur('type_probleme', val('type_probleme') !== '' ? '' : 'Choisissez le module concerné.');
    erreur('description', longueur(val('description'), 20, 2000) ? '' : 'La description doit contenir entre 20 et 2000 caractères.');
  });

  /* ---------- Traitement d'une réclamation (back office) ---------- */
  valider('form-traitement', function (val, brut, erreur) {
    var cloture = val('statut') === 'resolue' || val('statut') === 'rejetee';
    var reponse = val('reponse');
    erreur('reponse', cloture && reponse.length < 10 ? 'Une réponse d\'au moins 10 caractères est obligatoire pour clôturer la réclamation.'
                    : reponse.length > 2000 ? 'La réponse ne doit pas dépasser 2000 caractères.' : '');
  });

  /* ---------- Entreprise (front office « Mon entreprise » et back office) ---------- */
  var VILLE = /^\p{L}[\p{L} '-]{1,59}$/u;   // 2 à 60 lettres
  var URL   = /^https?:\/\/[^\s.]+\.[^\s]+$/i;

  valider('form-entreprise', function (val, brut, erreur, form) {
    erreur('nom', longueur(val('nom'), 2, 100) ? '' : 'Le nom doit contenir entre 2 et 100 caractères.');
    var secteur = val('secteur');
    erreur('secteur', secteur === '' || longueur(secteur, 2, 60) ? '' : 'Le secteur doit contenir entre 2 et 60 caractères.');
    var ville = val('ville');
    erreur('ville', ville === '' || VILLE.test(ville) ? '' : 'La ville doit contenir entre 2 et 60 lettres.');
    var site = val('site_web');
    erreur('site_web', site === '' || (URL.test(site) && site.length <= 255) ? '' : 'Le site web doit être une adresse valide commençant par http:// ou https://');
    if (form.elements.id_recruteur) {
      erreur('id_recruteur', val('id_recruteur') !== '' ? '' : 'Choisissez un recruteur.');
    }
    // Logo (facultatif) : PNG, JPG ou WEBP, 2 Mo maximum — vérifié aussi en PHP
    var logo = form.elements.logo && form.elements.logo.files ? form.elements.logo.files[0] : null;
    if (form.elements.logo) {
      var max = Number(form.elements.logo.dataset.tailleMax || 2097152);
      erreur('logo', !logo ? ''
        : !/^image\/(png|jpeg|webp)$/.test(logo.type) ? 'Le logo doit être une image PNG, JPG ou WEBP.'
        : logo.size > max ? 'Le logo ne doit pas dépasser 2 Mo.'
        : '');
    }
  });

  /* ---------- Offre d'emploi (front office « Publier une offre » et back office) ---------- */
  valider('form-offre', function (val, brut, erreur, form) {
    erreur('titre', longueur(val('titre'), 5, 120) ? '' : 'L\'intitulé doit contenir entre 5 et 120 caractères.');
    erreur('type_offre', val('type_offre') !== '' ? '' : 'Choisissez le type d\'offre.');
    if (form.elements.id_entreprise) {
      erreur('id_entreprise', val('id_entreprise') !== '' ? '' : 'Choisissez l\'entreprise qui propose l\'offre.');
    }
    var ville = val('ville');
    erreur('ville', ville === '' || VILLE.test(ville) ? '' : 'La ville doit contenir entre 2 et 60 lettres.');
    var salaire = val('salaire');
    erreur('salaire', salaire === '' || (!isNaN(salaire) && Number(salaire) >= 0 && Number(salaire) <= 50000) ? '' : 'Le salaire doit être un nombre entre 0 et 50000 TND (vide si à négocier).');
    // Règle métier : date limite obligatoire, au maximum 90 jours après la publication
    var limite = val('date_limite'), min = form.dataset.minDate || '', max = form.dataset.maxDate || '';
    var fr = function (d) { return d.split('-').reverse().join('/'); };
    erreur('date_limite', limite === '' ? 'Choisissez une date limite.'
      : limite < min ? 'La date limite ne peut pas être avant le ' + fr(min) + '.'
      : (max !== '' && limite > max) ? 'Une offre reste publiée au maximum 90 jours : date limite au plus tard le ' + fr(max) + '.'
      : '');
    erreur('description', longueur(val('description'), 20, 3000) ? '' : 'La description doit contenir entre 20 et 3000 caractères.');
  });

  /* ---------- Compteur de caractères (réclamation, offre d'emploi) ---------- */
  var texte = document.querySelector('[data-compteur]');
  if (texte) {
    var compteur = document.getElementById(texte.dataset.compteur);
    var maj = function () { compteur.textContent = texte.value.trim().length; };
    texte.addEventListener('input', maj);
    maj();
  }

  /* ---------- Catégorie de formation (back office) ---------- */
  valider('form-categorie', function (val, brut, erreur) {
    var nom = val('nom');
    erreur('nom', nom === '' ? 'Le nom est obligatoire.' : longueur(nom, 3, 80) ? '' : 'Le nom doit contenir entre 3 et 80 caractères.');
    erreur('description', val('description').length <= 255 ? '' : 'La description ne doit pas dépasser 255 caractères.');
  });

  /* ---------- P1 compétence / P2 catégorie de mission (back office) ---------- */
  valider('form-referentiel', function (val, brut, erreur, form) {
    var max = parseInt(form.dataset.max || '60', 10);
    erreur('nom', longueur(val('nom'), 2, max) ? '' : 'Le nom doit contenir entre 2 et ' + max + ' caractères.');
    erreur('description', val('description').length <= 255 ? '' : 'La description ne doit pas dépasser 255 caractères.');
  });

  /* ---------- P1 réalisation (back office) ---------- */
  valider('form-realisation-admin', function (val, brut, erreur) {
    erreur('titre', longueur(val('titre'), 3, 120) ? '' : 'Le titre doit contenir entre 3 et 120 caractères.');
    erreur('id_competence', val('id_competence') !== '' ? '' : 'Choisissez une compétence.');
    var lien = val('lien');
    erreur('lien', lien === '' || /^https?:\/\/\S+\.\S+/.test(lien) ? '' : 'Le lien doit commencer par http:// ou https://.');
    var date = val('date_realisation'), aujourdhui = new Date().toISOString().slice(0, 10);
    erreur('date_realisation', date === '' || date <= aujourdhui ? '' : 'La date ne peut pas être dans le futur.');
    erreur('description', val('description').length <= 2000 ? '' : 'La description ne doit pas dépasser 2000 caractères.');
  });

  /* ---------- P2 mission (back office) ---------- */
  valider('form-mission-admin', function (val, brut, erreur) {
    erreur('titre', longueur(val('titre'), 5, 120) ? '' : 'Le titre doit contenir entre 5 et 120 caractères.');
    erreur('id_categorie', val('id_categorie') !== '' ? '' : 'Choisissez une catégorie.');
    erreur('id_client', val('id_client') !== '' ? '' : 'Choisissez un client.');
    var budget = val('budget');
    erreur('budget', budget !== '' && !isNaN(budget) && +budget >= 10 && +budget <= 100000 ? '' : 'Le budget doit être compris entre 10 et 100 000 TND.');
    var delai = val('delai_jours');
    erreur('delai_jours', /^\d+$/.test(delai) && +delai >= 1 && +delai <= 365 ? '' : 'Le délai doit être compris entre 1 et 365 jours.');
    var ville = val('ville');
    erreur('ville', ville === '' || /^[\p{L} '-]{2,60}$/u.test(ville) ? '' : 'La ville ne doit contenir que des lettres (2 à 60).');
    erreur('description', val('description').length >= 20 ? '' : 'La description doit contenir au moins 20 caractères.');
  });

  /* ---------- Formation (back office) ---------- */
  valider('form-formation', function (val, brut, erreur, form) {
    var titre = val('titre');
    erreur('titre', titre === '' ? 'Le titre est obligatoire.' : longueur(titre, 3, 150) ? '' : 'Le titre doit contenir entre 3 et 150 caractères.');
    erreur('id_categorie_formation', val('id_categorie_formation') !== '' ? '' : 'Choisissez une catégorie.');
    var duree = val('duree_heures');
    erreur('duree_heures', /^\d+$/.test(duree) && +duree >= 1 && +duree <= 500 ? '' : 'La durée doit être un nombre entier entre 1 et 500 heures.');
    var prix = val('prix');
    erreur('prix', prix !== '' && !isNaN(prix) && +prix >= 0 ? '' : 'Le prix doit être un nombre positif ou nul.');
    var debut = val('date_debut'), aujourdhui = new Date().toISOString().slice(0, 10);
    erreur('date_debut', form.dataset.mode === 'ajout' && debut !== '' && debut < aujourdhui ? 'La date de début ne peut pas être dans le passé.' : '');
    erreur('description', val('description').length <= 2000 ? '' : 'La description ne doit pas dépasser 2000 caractères.');
  });

  /* ---------- P4 · Décision sur une demande de remboursement (un formulaire par demande) ---------- */
  document.querySelectorAll('.js-form-decision-remboursement').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var reponse = form.elements.reponse_admin ? form.elements.reponse_admin.value.trim() : '';
      var zone = form.querySelector('[data-erreur="reponse_admin"]');
      var message = longueur(reponse, 10, 1000) ? '' : 'La réponse au client doit contenir entre 10 et 1000 caractères.';
      if (zone) zone.textContent = message;
      if (message) ev.preventDefault();
    });
  });

  /* ---------- P4 · Décision sur un litige du séquestre : explication de 10 à 1000 caractères ---------- */
  document.querySelectorAll('.js-form-decision-litige').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var texte = form.elements.explication ? form.elements.explication.value.trim() : '';
      var zone = form.querySelector('[data-erreur="explication"]');
      var message = longueur(texte, 10, 1000) ? '' : 'Expliquez votre décision en 10 à 1000 caractères.';
      if (zone) zone.textContent = message;
      if (message) ev.preventDefault();
    });
  });

  /* ---------- Listes déroulantes de filtre : envoi automatique du formulaire ---------- */
  document.querySelectorAll('.js-autosubmit').forEach(function (select) {
    select.addEventListener('change', function () { select.form.submit(); });
  });

  /* ---------- Recherche instantanée dans un tableau (+ filtre par catégorie) ---------- */
  var recherche = document.querySelector('.js-filtre-table');
  var filtreCategorie = document.querySelector('.js-filtre-categorie');
  function filtrerTable() {
    var q = recherche ? recherche.value.toLowerCase() : '';
    var cat = filtreCategorie ? filtreCategorie.value : '';
    document.querySelectorAll('tr[data-filtre]').forEach(function (tr) {
      var okTexte = tr.textContent.toLowerCase().indexOf(q) !== -1;
      var okCat = cat === '' || tr.getAttribute('data-categorie') === cat;
      tr.style.display = okTexte && okCat ? '' : 'none';
    });
  }
  if (recherche) recherche.addEventListener('input', filtrerTable);
  if (filtreCategorie) filtreCategorie.addEventListener('change', filtrerTable);
})();
