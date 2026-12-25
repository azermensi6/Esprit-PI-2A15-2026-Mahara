<?php
/**
 * Vue : paramètres d'affichage (back office).
 * Reçoit : $themes, $tailles, $options, $optionsAdmin (ParametresController), $csrfToken
 * Mêmes réglages que la page « Paramètres » du site (localStorage du navigateur) :
 * app/Views/front/assets/js/parametres.js les applique et les enregistre dès qu'ils changent.
 */
$icones = [
    'clair'  => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'sombre' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'auto'   => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>',
];
/** Une option = un interrupteur (case à cocher) */
$interrupteur = function (string $nom, string $valeur, string $libelle, string $description): string {
    return '<label class="param-option" for="param-' . e($nom) . '">'
        . '<span><strong>' . e($libelle) . '</strong><small id="param-' . e($nom) . '-aide">' . e($description) . '</small></span>'
        . '<input id="param-' . e($nom) . '" class="param-interrupteur" type="checkbox" role="switch" name="' . e($nom) . '" value="' . e($valeur) . '" aria-describedby="param-' . e($nom) . '-aide">'
        . '</label>';
};
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Affichage</h2>
                <p>Thème, taille du texte et accessibilité · les mêmes réglages que sur le site</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Affichage</li></ol></nav>
            </div>
          </div>

          <noscript><div role="alert" style="padding:12px 16px;border-radius:8px;margin-bottom:20px;color:#fff;background:#d62828">Activez JavaScript pour enregistrer les paramètres.</div></noscript>

          <div class="param-disposition mb-30">
            <form id="form-parametres" class="card-style" action="index.php?page=admin-affichage" method="post" novalidate>

              <!-- ---------- Apparence ---------- -->
              <div class="param-bloc">
                <h3>Apparence</h3>
                <p>Le thème s'applique au back office et au site.</p>

                <fieldset class="param-groupe">
                  <legend>Thème</legend>
                  <div class="param-tuiles">
                    <?php foreach ($themes as $valeur => [$libelle, $description]): ?>
                      <label class="param-tuile">
                        <input type="radio" name="theme" value="<?= e($valeur) ?>"<?= $valeur === 'clair' ? ' checked' : '' ?>>
                        <span class="param-tuile-corps">
                          <span class="param-mini param-mini-<?= e($valeur) ?>" aria-hidden="true"><span></span><span></span><span></span></span>
                          <span class="param-tuile-titre"><span style="display:flex;align-items:center;gap:6px"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><?= $icones[$valeur] ?></svg><?= e($libelle) ?></span><span class="param-coche" aria-hidden="true">&#10003;</span></span>
                          <span class="param-tuile-desc"><?= e($description) ?></span>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <small class="param-theme-actuel" data-theme-actuel aria-live="polite"></small>
                </fieldset>

                <fieldset class="param-groupe">
                  <legend>Taille du texte</legend>
                  <div class="param-tuiles">
                    <?php foreach ($tailles as $valeur => [$libelle, $pourcentage]): ?>
                      <label class="param-tuile">
                        <input type="radio" name="texte" value="<?= e($valeur) ?>"<?= $valeur === 'normal' ? ' checked' : '' ?>>
                        <span class="param-tuile-corps">
                          <span class="param-taille-exemple param-taille-<?= e($valeur) ?>" aria-hidden="true">Aa</span>
                          <span class="param-tuile-titre"><?= e($libelle) ?><span class="param-coche" aria-hidden="true">&#10003;</span></span>
                          <span class="param-tuile-desc"><?= e($pourcentage) ?></span>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </fieldset>
              </div>

              <!-- ---------- Accessibilité ---------- -->
              <div class="param-bloc">
                <h3>Accessibilité</h3>
                <p>Des réglages pour lire et naviguer plus confortablement.</p>
                <div class="param-options">
                  <?php foreach ($options as $nom => [$valeur, $libelle, $description]): ?>
                    <?= $interrupteur($nom, $valeur, $libelle, $description) ?>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- ---------- Réglages propres au back office ---------- -->
              <div class="param-bloc">
                <h3>Back office</h3>
                <p>Ces réglages ne changent que les pages d'administration.</p>
                <div class="param-options">
                  <?php foreach ($optionsAdmin as $nom => [$valeur, $libelle, $description]): ?>
                    <?= $interrupteur($nom, $valeur, $libelle, $description) ?>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="param-actions">
                <button type="button" class="main-btn light-btn btn-sm" data-reinitialiser>Rétablir les réglages par défaut</button>
                <span id="parametres-statut" class="param-statut" role="status" aria-live="polite"></span>
                <p class="param-note">Enregistré automatiquement dans ce navigateur : rien à valider.</p>
              </div>
            </form>

            <!-- ---------- Aperçu : change en direct avec les réglages ---------- -->
            <aside class="card-style param-apercu" aria-labelledby="titre-apercu">
              <h3 id="titre-apercu">Aperçu</h3>
              <p>Le back office change dès qu'un réglage est modifié.</p>
              <div class="param-apercu-carte">
                <h4>Développeur web junior</h4>
                <p>Agence Digitale Sfax · Sfax · stage de 3 mois. <a href="index.php?page=admin-offres">Voir les offres</a></p>
                <p class="param-apercu-discret">Publiée le 03/12/2026 · 1 200 TND / mois</p>
                <div class="param-apercu-boutons">
                  <span class="status-btn success-btn">Vérifiée</span>
                  <span class="qualite-pill qualite-bonne">82 / 100</span>
                </div>
              </div>
              <div class="table-wrapper" style="margin-top:16px">
                <table class="table">
                  <thead><tr><th>Offre</th><th>Type</th><th>Qualité</th></tr></thead>
                  <tbody>
                    <tr><td>Développeur web junior</td><td>Stage</td><td>82</td></tr>
                    <tr><td>Assistant marketing</td><td>Emploi</td><td>64</td></tr>
                    <tr><td>Comptable</td><td>Emploi</td><td>41</td></tr>
                  </tbody>
                </table>
              </div>
            </aside>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
