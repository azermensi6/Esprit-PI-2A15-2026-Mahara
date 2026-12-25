<?php
/**
 * Vue : ajout / modification d'une compétence (P1) ou d'une catégorie de mission (P2).
 * Reçoit : $r (configuration), $id, $old, $errors, $csrfToken
 */
$modif  = $id > 0;
$action = 'index.php?page=' . $r['form'] . ($modif ? '&id=' . $id : '');
$titre  = ($modif ? 'Modifier' : 'Ajouter') . ' une ' . $r['singulier'];
$err    = fn(string $champ) => '<small class="field-error" data-erreur="' . $champ . '" style="color:#d62828">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2><?= e($titre) ?></h2>
                <p><?= e($r['module']) ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=<?= $r['liste'] ?>"><?= e($r['titre']) ?></a></li><li class="breadcrumb-item active" aria-current="page"><?= e($titre) ?></li></ol></nav>
            </div>
          </div>

          <div class="form-elements-wrapper">
            <form id="form-referentiel" class="card-style mb-30" action="<?= e($action) ?>" method="post" novalidate data-max="<?= (int) $r['max'] ?>">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <div class="form-grid">
                <div class="input-style full">
                  <label for="nom">Nom</label>
                  <input id="nom" name="nom" type="text" placeholder="<?= e($r['exemple']) ?>" maxlength="<?= (int) $r['max'] ?>" value="<?= e($old['nom']) ?>" />
                  <?= $err('nom') ?>
                </div>
                <div class="input-style full">
                  <label for="description">Description</label>
                  <textarea id="description" name="description" maxlength="255"><?= e($old['description']) ?></textarea>
                  <small>255 caractères maximum.</small>
                  <?= $err('description') ?>
                </div>
              </div>
              <div class="form-actions">
                <button type="submit" class="main-btn orange-btn">Enregistrer</button>
                <a href="index.php?page=<?= $r['liste'] ?>" class="main-btn light-btn">Annuler</a>
              </div>
            </form>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
