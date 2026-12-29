/* ==========================================================
   Mahara · Face ID / empreinte / Windows Hello (WebAuthn)
   - Paramètres : bouton [data-webauthn-ajouter] -> crée une clé d'accès sur cet appareil
   - Paiement   : formulaire [data-biometrie="paiement-12"] -> Face ID demandé avant l'envoi
   Le visage / l'empreinte ne quittent jamais l'appareil : le serveur reçoit une signature.
   ========================================================== */
(function () {
  'use strict';

  function versBuffer(b64) {
    var s = atob(b64.replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((b64.length + 3) % 4));
    var t = new Uint8Array(s.length);
    for (var i = 0; i < s.length; i++) t[i] = s.charCodeAt(i);
    return t.buffer;
  }
  function versB64(buffer) {
    var octets = new Uint8Array(buffer), s = '';
    for (var i = 0; i < octets.length; i++) s += String.fromCharCode(octets[i]);
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function envoyer(page, corps) {
    return fetch('index.php?page=' + page, {
      method: corps ? 'POST' : 'GET',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      credentials: 'same-origin',
      body: corps ? JSON.stringify(corps) : undefined
    }).then(function (r) { return r.json(); });
  }
  function disponible() {
    return !!(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);
  }
  function messageErreur(e) {
    if (e && e.name === 'NotAllowedError') return 'Opération annulée ou délai dépassé.';
    if (e && e.name === 'InvalidStateError') return 'Cet appareil est déjà enregistré.';
    return (e && e.message) || 'Erreur inconnue.';
  }

  // Enregistrer une clé sur cet appareil
  function enregistrer(csrf, nom) {
    return envoyer('cle-acces-options').then(function (rep) {
      if (!rep.ok) throw new Error(rep.erreur);
      var o = rep.options;
      o.challenge = versBuffer(o.challenge);
      o.user.id = versBuffer(o.user.id);
      o.excludeCredentials = (o.excludeCredentials || []).map(function (c) { return { type: c.type, id: versBuffer(c.id) }; });
      return navigator.credentials.create({ publicKey: o });
    }).then(function (cred) {
      return envoyer('cle-acces-enregistrer', {
        csrf_token: csrf, nom: nom, id: versB64(cred.rawId),
        clientDataJSON: versB64(cred.response.clientDataJSON),
        attestationObject: versB64(cred.response.attestationObject)
      });
    }).then(function (rep) { if (!rep.ok) throw new Error(rep.erreur); });
  }

  // Confirmer une action (motif) avec Face ID / empreinte
  function confirmer(csrf, motif) {
    return envoyer('biometrie-options', { csrf_token: csrf, motif: motif }).then(function (rep) {
      if (!rep.ok) throw new Error(rep.erreur);
      var o = rep.options;
      o.challenge = versBuffer(o.challenge);
      o.allowCredentials = o.allowCredentials.map(function (c) { return { type: c.type, id: versBuffer(c.id) }; });
      return navigator.credentials.get({ publicKey: o });
    }).then(function (a) {
      return envoyer('biometrie-verifier', {
        csrf_token: csrf, id: versB64(a.rawId),
        clientDataJSON: versB64(a.response.clientDataJSON),
        authenticatorData: versB64(a.response.authenticatorData),
        signature: versB64(a.response.signature)
      });
    }).then(function (rep) { if (!rep.ok) throw new Error(rep.erreur); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    // --- Paramètres : ajouter une clé
    Array.prototype.forEach.call(document.querySelectorAll('[data-webauthn-ajouter]'), function (bouton) {
      var statut = document.querySelector('[data-webauthn-statut]');
      if (!disponible()) {
        bouton.disabled = true;
        if (statut) statut.textContent = 'Ce navigateur ou cette adresse ne permet pas Face ID / empreinte (il faut HTTPS ou localhost).';
        return;
      }
      bouton.addEventListener('click', function () {
        var champ = document.getElementById('nom-cle');
        bouton.disabled = true;
        if (statut) statut.textContent = 'Suivez les instructions de votre appareil (visage, empreinte ou code)…';
        enregistrer(bouton.getAttribute('data-csrf'), champ ? champ.value : '')
          .then(function () { if (statut) statut.textContent = 'Clé enregistrée ✓'; setTimeout(function () { location.reload(); }, 800); })
          .catch(function (e) { if (statut) statut.textContent = messageErreur(e); bouton.disabled = false; });
      });
    });

    // --- Paiement : confirmation biométrique avant l'envoi du formulaire
    Array.prototype.forEach.call(document.querySelectorAll('form[data-biometrie]:not([data-biometrie-mode="visage"])'), function (form) {
      var statut = form.querySelector('[data-biometrie-statut]');
      var confirme = false;
      form.addEventListener('submit', function (e) {
        if (confirme || e.defaultPrevented) return;   // P4 : formulaire invalide (ex : code OTP manquant) -> pas de biométrie
        e.preventDefault();
        if (!disponible()) { if (statut) statut.textContent = 'Face ID / empreinte indisponible sur ce navigateur.'; return; }
        if (statut) statut.textContent = 'Confirmez le paiement avec votre visage ou votre empreinte…';
        confirmer(form.getAttribute('data-csrf'), form.getAttribute('data-biometrie'))
          .then(function () { confirme = true; if (statut) statut.textContent = 'Identité confirmée ✓'; form.submit(); })
          .catch(function (err) { if (statut) statut.textContent = messageErreur(err); });
      });
    });
  });
})();
