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
    // P4 · Remboursement : le paiement et le motif sont obligatoires
    var remb = val('type_probleme') === 'remboursement';
    erreur('id_element', remb && val('id_element') === '' ? 'Choisissez le paiement à rembourser.' : '');
    erreur('motif', remb && val('motif') === '' ? 'Choisissez le motif du remboursement.' : '');
    // Pièce jointe facultative : PDF ou image, taille maximale (vérifié aussi en PHP : FichierPrive::recevoir)
    var champ = document.getElementById('piece_jointe');
    var f = !remb && champ && champ.files ? champ.files[0] : null;
    var max = champ ? Number(champ.dataset.tailleMax || 5242880) : 5242880;
    erreur('piece_jointe', !f ? ''
      : !/\.(pdf|jpe?g|png|webp)$/i.test(f.name) ? 'Formats acceptés : PDF, JPG, PNG ou WEBP.'
      : f.size > max ? 'Le fichier ne doit pas dépasser ' + Math.round(max / 1048576) + ' Mo.'
      : '');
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

  /* ---------- P2 · Publier une mission (client) ---------- */
  valider('form-mission', function (val, brut, erreur) {
    erreur('titre', longueur(val('titre'), 5, 120) ? '' : 'Le titre doit contenir entre 5 et 120 caractères.');
    erreur('id_categorie', val('id_categorie') !== '' ? '' : 'Choisissez une catégorie.');
    var ville = val('ville');
    erreur('ville', ville === '' || /^[\p{L} '-]{2,60}$/u.test(ville) ? '' : 'La ville ne doit contenir que des lettres (2 à 60).');
    var citoyenne = document.getElementById('type-citoyenne');
    var budget = val('budget');
    erreur('budget', (citoyenne && citoyenne.checked) || (budget !== '' && !isNaN(budget) && +budget >= 10 && +budget <= 100000) ? '' : 'Le budget doit être compris entre 10 et 100 000 TND.');
    var delai = val('delai_jours');
    erreur('delai_jours', /^\d+$/.test(delai) && +delai >= 1 && +delai <= 365 ? '' : 'Le délai doit être un nombre de jours entre 1 et 365.');
    var urgente = document.querySelector('#form-mission [name="urgente"]');
    erreur('urgente', !urgente || !urgente.checked || +delai <= 3 ? '' : 'Une mission urgente doit avoir un délai de 3 jours au plus.');
    erreur('description', val('description').length >= 20 ? '' : 'Décrivez votre besoin en au moins 20 caractères.');
  });

  /* ---------- P1 · Ajouter une réalisation (étudiant) ---------- */
  valider('form-realisation', function (val, brut, erreur) {
    erreur('titre', longueur(val('titre'), 3, 120) ? '' : 'Le titre doit contenir entre 3 et 120 caractères.');
    erreur('id_competence', val('id_competence') !== '' ? '' : 'Choisissez une compétence.');
    var lien = val('lien');
    erreur('lien', lien === '' || /^https?:\/\/\S+\.\S+/.test(lien) ? '' : 'Le lien doit commencer par http:// ou https://.');
    var date = val('date_realisation'), aujourdhui = new Date().toISOString().slice(0, 10);
    erreur('date_realisation', date === '' || date <= aujourdhui ? '' : 'La date ne peut pas être dans le futur.');
    erreur('description', val('description').length <= 2000 ? '' : 'La description ne doit pas dépasser 2000 caractères.');
  });

  /* ---------- P4 · Formulaires répétés sur une page (un par candidature ou par paiement) ---------- */
  // Même principe que valider(), mais pour tous les formulaires qui portent la classe donnée.
  function validerTous(selecteur, regles) {
    document.querySelectorAll(selecteur).forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        var ok = true;
        function val(nom) { var el = form.elements[nom]; return el ? el.value.trim() : ''; }
        function erreur(nom, message) {
          var zone = form.querySelector('[data-erreur="' + nom + '"]');
          if (zone) zone.textContent = message;
          if (message) ok = false;
        }
        regles(val, erreur, form);
        if (!ok) ev.preventDefault();
      });
    });
  }

  // « J'ai livré » : description obligatoire, fichier facultatif (PDF, image ou ZIP, 5 Mo maximum) — vérifié aussi en PHP
  validerTous('.js-form-livraison', function (val, erreur, form) {
    erreur('description_livraison', longueur(val('description_livraison'), 10, 1000) ? '' : 'Décrivez ce que vous avez livré en 10 à 1000 caractères.');
    var champ = form.elements.fichier_livraison;
    var f = champ && champ.files ? champ.files[0] : null;
    var max = champ ? Number(champ.dataset.tailleMax || 5242880) : 5242880;
    erreur('fichier_livraison', !f ? ''
      : !/\.(pdf|jpe?g|png|webp|zip)$/i.test(f.name) ? 'Formats acceptés : PDF, JPG, PNG, WEBP ou ZIP.'
      : f.size > max ? 'Le fichier ne doit pas dépasser 5 Mo.'
      : '');
  });

  // Refus d'une candidature : motif facultatif, 500 caractères au plus
  validerTous('.js-form-refus', function (val, erreur) {
    erreur('motif', val('motif').length <= 500 ? '' : 'Le motif ne doit pas dépasser 500 caractères.');
  });

  // Demande de remboursement : motif choisi + explication de 20 à 2000 caractères
  validerTous('.js-form-remboursement', function (val, erreur) {
    erreur('motif', val('motif') !== '' ? '' : 'Choisissez le motif de votre demande.');
    erreur('explication', longueur(val('explication'), 20, 2000) ? '' : 'Expliquez votre demande en 20 à 2000 caractères.');
  });

  /* ---------- P4 · Paiement sécurisé : code OTP à 6 chiffres (vérifié aussi en PHP : PaiementOtp::verifier) ---------- */
  valider('form-paiement', function (val, brut, erreur) {
    erreur('code_otp', /^\d{6}$/.test(val('code_otp')) ? '' : 'Saisissez le code à 6 chiffres reçu par email.');
  });
  // Le mode de paiement choisi est conservé quand on demande un code (deuxième formulaire de la page)
  var envoiCode = document.getElementById('form-envoi-code');
  if (envoiCode && envoiCode.elements.mode_paiement) {
    document.querySelectorAll('#form-paiement input[name="mode_paiement"]').forEach(function (radio) {
      radio.addEventListener('change', function () { envoiCode.elements.mode_paiement.value = radio.value; });
    });
  }

  // P4 · Litige (séquestre) : motif choisi + explication de 20 à 2000 caractères
  validerTous('.js-form-litige', function (val, erreur) {
    erreur('motif_litige', val('motif_litige') !== '' ? '' : 'Choisissez le motif du litige.');
    erreur('description_litige', longueur(val('description_litige'), 20, 2000) ? '' : 'Expliquez le problème en 20 à 2000 caractères.');
  });

  // P4 · Comparaison des candidats : poids entiers de 0 à 100, au moins un critère
  valider('form-poids', function (val, brut, erreur, form) {
    var total = 0, ok = true;
    ['adequation', 'confiance', 'prix', 'experience'].forEach(function (c) {
      var v = val('poids_' + c);
      if (!/^\d{1,3}$/.test(v) || +v > 100) ok = false; else total += +v;
    });
    erreur('poids', !ok ? 'Chaque poids doit être un nombre entier entre 0 et 100.' : total === 0 ? 'Donnez un poids à au moins un critère.' : '');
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
