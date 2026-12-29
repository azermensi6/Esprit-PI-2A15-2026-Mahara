/* ==========================================================
   Mahara · Face ID par caméra (sans Windows Hello)
   Utilise face-api (réseau de neurones exécuté DANS le navigateur) :
     - la vidéo ne quitte jamais l'ordinateur ; Mahara reçoit seulement 128 nombres qui résument le visage ;
     - vérification rapide : deux captures de face, prises à quelques dixièmes de seconde d'intervalle.
   Points d'entrée (attributs dans les pages) :
     [data-visage-activer]               Paramètres : enregistrer son visage
     [data-visage-connexion]             Connexion  : se connecter avec son visage
     form[data-biometrie-mode="visage"]  Paiement   : confirmer avec son visage avant l'envoi
   ========================================================== */
(function () {
  'use strict';

  var CDN = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15';
  var MODELES = CDN + '/model';
  // Empreinte du fichier : le navigateur refuse de l'exécuter s'il a été modifié sur le CDN (Subresource Integrity)
  var INTEGRITE = 'sha384-M5nePoB6/w/a9JhtegEibSLGiJy/+QMZZMfvcxjWVCQW/HPwrQ7i21V/Px/8AyVA';
  var modelesPrets = null;

  function envoyer(page, corps) {
    return fetch('index.php?page=' + page, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(corps)
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, erreur: 'Réponse inattendue du serveur.' }; });
    });
  }

  function disponible() {
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return 'La caméra n\'est accessible qu\'en HTTPS ou sur localhost.';
    }
    return '';
  }

  // La bibliothèque (1,3 Mo) n'est chargée qu'au premier clic, pas à chaque affichage de la page
  function chargerBibliotheque() {
    if (window.faceapi) return Promise.resolve();
    return new Promise(function (ok, ko) {
      var s = document.createElement('script');
      s.src = CDN + '/dist/face-api.js';
      s.integrity = INTEGRITE;
      s.crossOrigin = 'anonymous';
      s.onload = function () { ok(); };
      s.onerror = function () { ko(new Error('Impossible de charger la reconnaissance faciale (connexion Internet nécessaire).')); };
      document.head.appendChild(s);
    });
  }

  function chargerModeles() {
    if (!modelesPrets) {
      modelesPrets = chargerBibliotheque().then(function () { return Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODELES),
        faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODELES),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODELES)
      ]); }).catch(function (e) { modelesPrets = null; throw e; });
    }
    return modelesPrets;
  }

  /* ---------- Fenêtre caméra ---------- */
  function Fenetre(titre) {
    var div = document.createElement('div');
    div.className = 'visage-fenetre';
    div.setAttribute('role', 'dialog');
    div.setAttribute('aria-modal', 'true');
    div.setAttribute('aria-label', titre);
    div.innerHTML =
      '<div class="visage-boite">' +
        '<h3>' + titre + '</h3>' +
        '<div class="visage-video"><video playsinline muted></video><span class="visage-ovale" aria-hidden="true"></span></div>' +
        '<p class="visage-consigne" aria-live="polite">Chargement…</p>' +
        '<div class="visage-barre" aria-hidden="true"><span></span></div>' +
        '<p class="visage-note">🔒 La vidéo reste sur votre ordinateur : Mahara ne reçoit aucune image.</p>' +
        '<button type="button" class="btn btn-outline btn-sm">Annuler</button>' +
      '</div>';
    document.body.appendChild(div);
    this.div = div;
    this.video = div.querySelector('video');
    this.consigneEl = div.querySelector('.visage-consigne');
    this.barre = div.querySelector('.visage-barre span');
    this.annule = false;
    var self = this;
    div.querySelector('button').addEventListener('click', function () { self.fermer(); });
    this.echap = function (e) { if (e.key === 'Escape') self.fermer(); };
    document.addEventListener('keydown', this.echap);
    div.querySelector('button').focus();
  }
  Fenetre.prototype.consigne = function (texte, etat) {
    this.consigneEl.textContent = texte;
    this.div.setAttribute('data-etat', etat || '');
  };
  Fenetre.prototype.progres = function (p) { this.barre.style.width = Math.round(p * 100) + '%'; };
  Fenetre.prototype.demarrer = function () {
    var self = this;
    return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })
      .then(function (flux) {
        self.flux = flux;
        if (self.annule) { self.fermer(); throw new Error('annule'); }
        self.video.srcObject = flux;
        return self.video.play();
      });
  };
  Fenetre.prototype.fermer = function () {
    this.annule = true;
    if (this.flux) this.flux.getTracks().forEach(function (t) { t.stop(); });
    document.removeEventListener('keydown', this.echap);
    if (this.div.parentNode) this.div.parentNode.removeChild(this.div);
  };

  /* ---------- Analyse d'une image de la vidéo ---------- */
  function moyenne(points) {
    var x = 0, y = 0;
    points.forEach(function (p) { x += p.x; y += p.y; });
    return { x: x / points.length, y: y / points.length };
  }
  // Rotation de la tête : écart du bout du nez par rapport au milieu des yeux (≈ 0 de face)
  function rotation(landmarks) {
    var p = landmarks.positions;
    var g = moyenne(p.slice(36, 42)), d = moyenne(p.slice(42, 48)), nez = p[30];
    var ecart = Math.abs(d.x - g.x) || 1;
    return (nez.x - (g.x + d.x) / 2) / ecart;
  }
  function analyser(video) {
    // inputSize 224 : détection environ 2 fois plus rapide qu'en 320, suffisant pour un visage proche de la webcam
    var options = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });
    return faceapi.detectAllFaces(video, options).withFaceLandmarks(true).withFaceDescriptors().then(function (res) {
      if (res.length === 0) return { erreur: 'Placez votre visage dans l\'ovale.' };
      if (res.length > 1) return { erreur: 'Une seule personne devant la caméra, s\'il vous plaît.' };
      var r = res[0];
      if (r.detection.box.width < video.videoWidth * 0.22) return { erreur: 'Approchez-vous un peu de la caméra.' };
      return { descripteur: Array.from(r.descriptor, function (v) { return Math.round(v * 1e6) / 1e6; }), rotation: rotation(r.landmarks) };
    });
  }
  function distance(a, b) {
    var s = 0;
    for (var i = 0; i < a.length; i++) s += (a[i] - b[i]) * (a[i] - b[i]);
    return Math.sqrt(s);
  }
  function attendre(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  function preparer(fenetre) {
    var probleme = disponible();
    if (probleme) return Promise.reject(new Error(probleme));
    fenetre.consigne('Chargement de la reconnaissance faciale (une seule fois, quelques secondes)…');
    return chargerModeles().then(function () {
      fenetre.consigne('Autorisez l\'accès à la caméra…');
      return fenetre.demarrer();
    });
  }

  /**
   * Boucle d'analyse : appelle etape(resultat) à chaque image jusqu'à ce qu'elle renvoie true.
   * Abandon au bout de 45 secondes.
   */
  function boucle(fenetre, etape) {
    var debut = Date.now();
    function suivant() {
      if (fenetre.annule) return Promise.reject(new Error('annule'));
      if (Date.now() - debut > 45000) return Promise.reject(new Error('Temps dépassé : vérifiez la lumière et recommencez.'));
      return analyser(fenetre.video).then(function (r) {
        if (fenetre.annule) throw new Error('annule');
        if (r.erreur) { fenetre.consigne(r.erreur, 'attention'); return attendre(60).then(suivant); }
        return etape(r) ? null : attendre(60).then(suivant);
      });
    }
    return suivant();
  }

  /* Enregistrement : 5 captures de face, espacées */
  function capturerPourEnregistrement(fenetre) {
    var captures = [], dernier = 0;
    return boucle(fenetre, function (r) {
      if (Math.abs(r.rotation) > 0.15) { fenetre.consigne('Regardez bien la caméra, de face.', 'attention'); return false; }
      if (Date.now() - dernier < 400) return false;           // captures un peu espacées : empreinte moyenne plus fiable
      dernier = Date.now();
      captures.push(r.descripteur);
      fenetre.progres(captures.length / 4);
      fenetre.consigne('Ne bouge pas… ' + captures.length + ' / 4', 'ok');
      return captures.length >= 4;
    }).then(function () { return captures; });
  }

  /* Vérification : deux captures de face, à au moins 250 ms d'intervalle (quelques dixièmes de seconde) */
  function capturerPourVerification(fenetre) {
    var premiere = null, derniere = null, temps = 0;
    fenetre.consigne('Regardez la caméra, de face.', 'ok');
    return boucle(fenetre, function (r) {
      if (Math.abs(r.rotation) > 0.15) { fenetre.consigne('Regardez la caméra, de face.', 'attention'); return false; }
      if (premiere === null) {
        premiere = r.descripteur; temps = Date.now();
        fenetre.consigne('Ne bouge pas…', 'ok'); fenetre.progres(0.5);
        return false;
      }
      if (distance(r.descripteur, premiere) > 0.6) {          // quelqu'un d'autre est passé devant la caméra
        premiere = null; fenetre.progres(0);
        return false;
      }
      if (Date.now() - temps < 250) return false;
      fenetre.progres(1);
      derniere = r.descripteur;
      return true;
    }).then(function () { return [premiere, derniere]; });
  }

  function messageErreur(e) {
    if (!e) return 'Erreur inconnue.';
    if (e.name === 'NotAllowedError') return 'Accès à la caméra refusé : autorisez-le dans la barre d\'adresse du navigateur.';
    if (e.name === 'NotFoundError') return 'Aucune caméra détectée sur cet appareil.';
    if (e.name === 'NotReadableError') return 'La caméra est utilisée par une autre application.';
    return e.message || 'Erreur inconnue.';
  }

  /** Vérifie le visage pour « but » (connexion ou paiement-12) ; renvoie la réponse du serveur */
  function verifier(csrf, but, extra) {
    var fenetre = new Fenetre(but === 'connexion' ? 'Connexion avec votre visage' : 'Confirmez avec votre visage');
    var nonce;
    // Demande du jeton et chargement de la caméra en même temps (plus rapide)
    return Promise.all([
      envoyer('visage-defi', Object.assign({ csrf_token: csrf, but: but }, extra.defi || {})),
      preparer(fenetre)
    ])
      .then(function (res) {
        if (!res[0].ok) throw new Error(res[0].erreur);
        nonce = res[0].nonce;
      })
      .then(function () { return capturerPourVerification(fenetre); })
      .then(function (captures) {
        fenetre.consigne('Vérification…', 'ok');
        return envoyer('visage-verifier', Object.assign({ csrf_token: csrf, nonce: nonce, captures: captures }, extra.verif || {}));
      })
      .then(function (rep) {
        if (!rep.ok) throw new Error(rep.erreur);
        fenetre.consigne('Visage reconnu ✓', 'ok');
        return attendre(250).then(function () { fenetre.fermer(); return rep; });
      })
      .catch(function (e) { fenetre.fermer(); throw e; });
  }

  document.addEventListener('DOMContentLoaded', function () {

    // Préchargement : la bibliothèque et les modèles se téléchargent en arrière-plan dès l'affichage d'une page
    // qui propose Face ID ; au clic, la caméra démarre presque tout de suite.
    if (!disponible() && document.querySelector('[data-visage-activer], [data-visage-connexion], form[data-biometrie-mode="visage"]')) {
      var precharger = function () { chargerModeles().catch(function () { /* nouvel essai au clic */ }); };
      if (window.requestIdleCallback) requestIdleCallback(precharger, { timeout: 1500 }); else setTimeout(precharger, 300);
    }

    // --- Paramètres : enregistrer son visage
    Array.prototype.forEach.call(document.querySelectorAll('[data-visage-activer]'), function (bouton) {
      var statut = document.querySelector('[data-visage-statut]');
      var dire = function (t) { if (statut) statut.textContent = t; };
      var probleme = disponible();
      if (probleme) { dire(probleme); }
      bouton.addEventListener('click', function () {
        var mdp = document.getElementById('visage-mdp');
        var accord = document.getElementById('visage-consentement');
        if (accord && !accord.checked) { dire('Cochez d\'abord la case de consentement.'); return; }
        if (mdp && mdp.value === '') { dire('Saisissez votre mot de passe actuel.'); mdp.focus(); return; }
        var fenetre = new Fenetre('Enregistrez votre visage');
        bouton.disabled = true;
        preparer(fenetre)
          .then(function () { return capturerPourEnregistrement(fenetre); })
          .then(function (captures) {
            fenetre.consigne('Enregistrement…', 'ok');
            return envoyer('visage-enregistrer', {
              csrf_token: bouton.getAttribute('data-csrf'), mot_de_passe: mdp ? mdp.value : '',
              consentement: !!(accord && accord.checked), captures: captures
            });
          })
          .then(function (rep) {
            fenetre.fermer();
            if (!rep.ok) throw new Error(rep.erreur);
            dire('Face ID activé ✓');
            setTimeout(function () { location.reload(); }, 700);
          })
          .catch(function (e) {
            fenetre.fermer();
            bouton.disabled = false;
            if (e.message !== 'annule') dire(messageErreur(e));
          });
      });
    });

    // --- Connexion : se connecter avec son visage
    Array.prototype.forEach.call(document.querySelectorAll('[data-visage-connexion]'), function (bouton) {
      var form = bouton.form || document.getElementById('form-connexion');
      var statut = document.querySelector('[data-visage-statut]');
      var dire = function (t) { if (statut) statut.textContent = t; };
      bouton.addEventListener('click', function () {
        var email = form.querySelector('[name="email"]');
        if (!email.value.trim() || !email.checkValidity()) { dire('Saisissez d\'abord votre email, puis cliquez ici.'); email.focus(); return; }
        var probleme = disponible();
        if (probleme) { dire(probleme); return; }
        var retour = {};
        Array.prototype.forEach.call(form.querySelectorAll('input[name^="retour["]'), function (i) {
          retour[i.name.slice(7, -1)] = i.value;
        });
        var redirect = form.querySelector('[name="redirect"]');
        dire('');
        bouton.disabled = true;
        verifier(bouton.getAttribute('data-csrf'), 'connexion', {
          defi: { email: email.value.trim() },
          verif: { redirect: redirect ? redirect.value : 'accueil', retour: retour }
        }).then(function (rep) {
          location.href = rep.redirection;
        }).catch(function (e) {
          bouton.disabled = false;
          if (e.message !== 'annule') dire(messageErreur(e));
        });
      });
    });

    // --- Paiement : confirmation par le visage avant l'envoi du formulaire
    Array.prototype.forEach.call(document.querySelectorAll('form[data-biometrie-mode="visage"]'), function (form) {
      var statut = form.querySelector('[data-biometrie-statut]');
      var confirme = false;
      form.addEventListener('submit', function (e) {
        if (confirme || e.defaultPrevented) return;   // P4 : formulaire invalide (ex : code OTP manquant) -> pas de biométrie
        e.preventDefault();
        verifier(form.getAttribute('data-csrf'), form.getAttribute('data-biometrie'), {})
          .then(function () { confirme = true; if (statut) statut.textContent = 'Identité confirmée ✓'; form.submit(); })
          .catch(function (err) { if (statut && err.message !== 'annule') statut.textContent = messageErreur(err); });
      });
    });
  });
})();
