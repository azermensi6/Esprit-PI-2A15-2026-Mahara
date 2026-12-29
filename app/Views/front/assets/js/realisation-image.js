/* Image d'une réalisation : réduite dans le navigateur (retire aussi la position GPS), avec aperçu avant l'envoi. */
(function () {
  'use strict';
  var champ = document.getElementById('image');
  if (!champ) return;
  var statut = document.querySelector('[data-erreur="image"]');
  var apercu = document.getElementById('image-apercu');
  var accueil = document.getElementById('visible_accueil');
  var COTE_MAX = 1600;

  function refuser(message) {
    champ.value = '';
    statut.textContent = message;
  }

  champ.addEventListener('change', function () {
    var fichier = champ.files[0];
    statut.textContent = '';
    if (!fichier) return;
    if (!/^image\/(jpeg|png|webp)$/.test(fichier.type)) { refuser('Choisissez une image JPG, PNG ou WEBP.'); return; }
    if (!window.createImageBitmap || !window.DataTransfer) return;      // vieux navigateur : le serveur vérifie
    createImageBitmap(fichier).then(function (image) {
      if (image.width < 400 || image.height < 300) { refuser('L\'image est trop petite : au moins 400 × 300 pixels.'); return; }
      var echelle = Math.min(1, COTE_MAX / Math.max(image.width, image.height));
      var toile = document.createElement('canvas');
      toile.width = Math.round(image.width * echelle);
      toile.height = Math.round(image.height * echelle);
      var ctx = toile.getContext('2d');
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, toile.width, toile.height);
      ctx.drawImage(image, 0, 0, toile.width, toile.height);
      toile.toBlob(function (blob) {
        var envoi = new DataTransfer();
        envoi.items.add(new File([blob], 'realisation.jpg', { type: 'image/jpeg' }));
        champ.files = envoi.files;
        apercu.src = toile.toDataURL('image/jpeg', 0.7);
        apercu.hidden = false;
        if (accueil) accueil.disabled = false;
      }, 'image/jpeg', 0.86);
    }).catch(function () { refuser('Cette image est illisible : essayez un autre fichier.'); });
  });
})();
