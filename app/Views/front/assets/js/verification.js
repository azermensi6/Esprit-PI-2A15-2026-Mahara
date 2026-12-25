/* =====================================================================
   MAHARA · Vérification de la carte étudiante (OCR avec Tesseract.js)
   ---------------------------------------------------------------------
   1. l'étudiant choisit (ou glisse) la photo de sa carte -> aperçu
   2. Tesseract.js lit le texte dans le navigateur (fichiers hébergés dans assets/lib/tesseract)
   3. on affiche les éléments reconnus (mêmes règles que VerificationController::analyser)
   4. le texte lu est envoyé avec la photo ; le SERVEUR refait l'analyse et décide.
   Le worker est chargé par son URL (workerBlobURL: false) pour respecter la Content-Security-Policy.
   ===================================================================== */
(function () {
  'use strict';

  var form = document.getElementById('form-verification');
  if (!form) return;

  var input     = form.querySelector('#carte');
  var zone      = form.querySelector('.drop-zone');
  var apercu    = form.querySelector('.drop-preview');
  var vide      = form.querySelector('.drop-empty');
  var statut    = form.querySelector('.ocr-status');
  var barre     = form.querySelector('.ocr-bar span');
  var message   = form.querySelector('.ocr-message');
  var checks    = form.querySelector('.ocr-checks');
  var details   = form.querySelector('.ocr-texte');
  var texte     = form.querySelector('textarea[name="texte_ocr"]');
  var bouton    = form.querySelector('button[type="submit"]');
  var lib       = form.dataset.lib;
  var enCours   = false;

  var TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  var ETABLISSEMENTS = ['universite', 'university', 'faculte', 'institut', 'ecole', 'esprit', 'iset', 'enit', 'insat', 'isg', 'ihec',
    'fst', 'fseg', 'ensi', 'supcom', 'isi', 'enis', 'enig', 'issat', 'isamm', 'polytech', 'tekup', 'superieur'];

  /* ---------- Analyse (copie des règles PHP, pour l'affichage seulement) ---------- */
  function normaliser(t) {
    return t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
  }
  function levenshtein(a, b) {
    var m = [], i, j;
    for (i = 0; i <= b.length; i++) m[i] = [i];
    for (j = 0; j <= a.length; j++) m[0][j] = j;
    for (i = 1; i <= b.length; i++) {
      for (j = 1; j <= a.length; j++) {
        m[i][j] = b[i - 1] === a[j - 1] ? m[i - 1][j - 1] : Math.min(m[i - 1][j - 1], m[i][j - 1], m[i - 1][j]) + 1;
      }
    }
    return m[b.length][a.length];
  }
  function nomPresent(nom, mots) {
    var parties = normaliser(nom).split(' ').filter(function (p) { return p.length >= 2; });
    if (!parties.length) return false;
    return parties.every(function (partie) {
      return mots.some(function (mot) {
        return mot === partie || (partie.length >= 5 && Math.abs(mot.length - partie.length) <= 1 && levenshtein(mot, partie) <= 1);
      });
    });
  }
  function analyser(brut) {
    var t = normaliser(brut), mots = t ? t.split(' ') : [];
    var c = {
      prenom: [30, nomPresent(form.dataset.prenom, mots)],
      nom: [30, nomPresent(form.dataset.nom, mots)],
      etablissement: [20, ETABLISSEMENTS.some(function (e) { return mots.indexOf(e) !== -1; })],
      etudiant: [10, /\b(etudiant|etudiante|student|carte)\b/.test(t)],
      annee: [10, /\b20\d{2}\s+20\d{2}\b|\bannee universitaire\b/.test(t)]
    };
    var score = 0;
    Object.keys(c).forEach(function (k) { if (c[k][1]) score += c[k][0]; });
    return { score: score, criteres: c };
  }

  /* ---------- Affichage ---------- */
  function progression(p, txt) {
    statut.hidden = false;
    barre.style.width = Math.round(p * 100) + '%';
    if (txt) message.textContent = txt;
  }
  function afficherResultat(brut) {
    var r = analyser(brut);
    checks.hidden = false;
    Object.keys(r.criteres).forEach(function (k) {
      var li = checks.querySelector('[data-critere="' + k + '"]');
      if (li) li.className = r.criteres[k][1] ? 'ok' : 'ko';
    });
    var seuil = parseInt(form.dataset.seuil, 10) || 80;
    var auto = r.score >= seuil && r.criteres.prenom[1] && r.criteres.nom[1];
    statut.className = 'ocr-status ' + (auto ? 'is-ok' : 'is-warn');
    progression(1, 'Score ' + r.score + '/100 · ' + (auto
      ? 'votre carte sera validée automatiquement à l\'envoi.'
      : 'un administrateur vérifiera votre carte après l\'envoi. Une photo plus nette peut améliorer le score.'));
  }

  /* ---------- OCR ---------- */
  function lire(fichier) {
    if (typeof Tesseract === 'undefined') {
      progression(1, 'Lecture automatique indisponible : votre carte sera vérifiée par un administrateur.');
      return;
    }
    enCours = true;
    bouton.disabled = true;
    zone.classList.add('scanning');
    statut.className = 'ocr-status';
    checks.hidden = true;
    progression(0.02, 'Chargement du moteur de lecture…');

    var worker;
    Tesseract.createWorker('fra', 1, {
      workerPath: lib + 'worker.min.js',
      corePath: lib + 'core',
      langPath: lib + 'lang',
      workerBlobURL: false,
      logger: function (m) {
        if (m.status === 'recognizing text') progression(0.3 + m.progress * 0.7, 'Lecture du texte… ' + Math.round(m.progress * 100) + ' %');
        else if (m.status && typeof m.progress === 'number') progression(0.05 + m.progress * 0.25, 'Préparation : ' + m.status);
      }
    }).then(function (w) {
      worker = w;
      return w.recognize(fichier);
    }).then(function (res) {
      var brut = (res && res.data && res.data.text) ? res.data.text.trim() : '';
      texte.value = brut.slice(0, 5000);
      details.hidden = brut === '';
      afficherResultat(brut);
    }).catch(function () {
      texte.value = '';
      statut.className = 'ocr-status is-warn';
      progression(1, 'La lecture automatique a échoué : vous pouvez quand même envoyer votre carte, un administrateur la vérifiera.');
    }).then(function () {
      enCours = false;
      bouton.disabled = false;
      zone.classList.remove('scanning');
      if (worker) worker.terminate();
    });
  }

  /* ---------- Choix du fichier ---------- */
  function choisir(fichier) {
    if (!fichier) return;
    if (TYPES.indexOf(fichier.type) === -1) { window.maharaToast('Formats acceptés : JPG, PNG ou WEBP.'); input.value = ''; return; }
    if (fichier.size > 4 * 1024 * 1024) { window.maharaToast('La photo ne doit pas dépasser 4 Mo.'); input.value = ''; return; }

    // Aperçu en data: (la CSP autorise img-src data:, pas blob:)
    var lecteur = new FileReader();
    lecteur.onload = function () {
      apercu.src = lecteur.result;
      apercu.hidden = false;
      vide.hidden = true;
    };
    lecteur.readAsDataURL(fichier);
    lire(fichier);
  }

  input.addEventListener('change', function () { choisir(input.files[0]); });

  ['dragenter', 'dragover'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('dragover'); });
  });
  zone.addEventListener('drop', function (e) {
    var fichier = e.dataTransfer.files[0];
    if (!fichier) return;
    var dt = new DataTransfer();            // met le fichier glissé dans le champ du formulaire
    dt.items.add(fichier);
    input.files = dt.files;
    choisir(fichier);
  });

  form.addEventListener('submit', function (e) {
    if (enCours) { e.preventDefault(); window.maharaToast('Patientez : la lecture de la carte est en cours.'); return; }
    if (!input.files.length) { e.preventDefault(); window.maharaToast('Choisissez d\'abord la photo de votre carte.'); }
  });
})();
