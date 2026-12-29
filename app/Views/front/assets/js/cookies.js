/* =====================================================================
   MAHARA · Choix sur les cookies
   mahara_cookies = « v1-necessaires » ou « v1-cartes », gardé 6 mois puis redemandé.
   Changer VERSION redemande le choix à tout le monde (à faire si un nouveau service est ajouté).
     MaharaCookies.autorise('cartes')  -> true si le visiteur accepte Google Maps
     évènement « mahara:cookies »      -> envoyé à chaque changement (detail.cartes)
   ===================================================================== */
(function () {
  'use strict';

  var NOM = 'mahara_cookies', VERSION = 'v1', JOURS = 180;
  var bandeau = document.querySelector('[data-cookies-bandeau]');
  var fenetre = document.querySelector('[data-cookies-fenetre]');

  function lire() {
    var m = document.cookie.match(new RegExp('(?:^|; )' + NOM + '=' + VERSION + '-(necessaires|cartes)(?:;|$)'));
    return m ? m[1] : null;
  }
  function afficherBandeau(oui) {
    if (!bandeau) return;
    bandeau.hidden = !oui;
    document.documentElement.classList.toggle('cookies-ouvert', oui);
  }
  function enregistrer(choix) {
    document.cookie = NOM + '=' + VERSION + '-' + choix + '; path=/; max-age=' + JOURS * 86400 + '; samesite=lax' +
      (location.protocol === 'https:' ? '; secure' : '');
    afficherBandeau(false);
    document.dispatchEvent(new CustomEvent('mahara:cookies', { detail: { cartes: choix === 'cartes' } }));
    if (window.maharaToast && fenetre) window.maharaToast(fenetre.getAttribute('data-message'));
  }

  window.MaharaCookies = {
    autorise: function (service) { return service === 'cartes' && lire() === 'cartes'; },
    enregistrer: enregistrer
  };

  // Fenêtre de réglages affichée dans une iframe : la page principale pose déjà la question
  if (window.top === window.self && lire() === null) afficherBandeau(true);

  document.addEventListener('click', function (e) {
    var choix = e.target.closest('[data-cookies]');
    if (choix) { enregistrer(choix.getAttribute('data-cookies')); return; }
    if (!fenetre) return;
    if (e.target.closest('[data-cookies-ouvrir]')) {
      e.preventDefault();
      fenetre.querySelector('#cookies-cartes').checked = lire() === 'cartes';
      fenetre.showModal();
    } else if (e.target.closest('[data-cookies-fermer]') || e.target === fenetre) {
      fenetre.close();
    }
  });
  if (fenetre) {
    fenetre.querySelector('form').addEventListener('submit', function () {
      enregistrer(fenetre.querySelector('#cookies-cartes').checked ? 'cartes' : 'necessaires');
    });
  }
})();
