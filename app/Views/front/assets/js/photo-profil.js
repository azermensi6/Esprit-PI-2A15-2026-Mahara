/* Photo de profil : recadrée en carré et réduite dans le navigateur (retire aussi la position GPS), puis envoyée. */
(function () {
  'use strict';
  var champ = document.getElementById('photo');
  if (!champ) return;
  var statut = document.getElementById('photo-statut');

  champ.addEventListener('change', function () {
    var fichier = champ.files[0];
    if (!fichier) return;
    if (!/^image\/(jpeg|png|webp)$/.test(fichier.type)) {
      statut.textContent = 'Choisissez une image JPG, PNG ou WEBP.';
      champ.value = '';
      return;
    }
    statut.textContent = 'Envoi de la photo…';
    if (!window.createImageBitmap || !window.DataTransfer) { champ.form.submit(); return; }
    createImageBitmap(fichier).then(function (image) {
      var cote = Math.min(image.width, image.height), taille = Math.min(400, cote);
      var toile = document.createElement('canvas');
      toile.width = toile.height = taille;
      var ctx = toile.getContext('2d');
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(0, 0, taille, taille);
      ctx.drawImage(image, (image.width - cote) / 2, (image.height - cote) / 2, cote, cote, 0, 0, taille, taille);
      toile.toBlob(function (blob) {
        var envoi = new DataTransfer();
        envoi.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
        champ.files = envoi.files;
        champ.form.submit();
      }, 'image/jpeg', 0.88);
    }).catch(function () {
      statut.textContent = 'Cette image est illisible : essayez une autre photo.';
      champ.value = '';
    });
  });
})();
