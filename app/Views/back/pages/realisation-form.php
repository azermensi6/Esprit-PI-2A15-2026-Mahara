<?php
/**
 * Vue : modification d'une réalisation par l'administrateur (P1).
 * Reçoit : $id, $old, $errors, $competences, $etudiant, $csrfToken
 */
$err = fn(string $champ) => '<small class="field-error" data-erreur="' . $champ . '" style="color:#d62828">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Modifier une réalisation</h2>
                <p>P1 · Portfolio · réalisation de <?= e($etudiant) ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-realisations">Réalisations</a></li><li class="breadcrumb-item active" aria-current="page">Modifier</li></ol></nav>
            </div>
          </div>

          <div class="form-elements-wrapper">
            <form id="form-realisation-admin" class="card-style mb-30" action="index.php?page=admin-realisation-form&amp;id=<?= (int) $id ?>" method="post" novalidate>
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <div class="form-grid">
                <div class="input-style full">
                  <label for="titre">Titre</label>
                  <input id="titre" name="titre" type="text" maxlength="120" value="<?= e($old['titre']) ?>" />
                  <?= $err('titre') ?>
                </div>
                <div class="input-style">
                  <label for="etudiant">Étudiant</label>
                  <input id="etudiant" type="text" value="<?= e($etudiant) ?>" disabled />
                </div>
                <div class="input-style">
                  <label for="competence">Compétence</label>
                  <select id="competence" name="id_competence">
                    <option value="">Choisir…</option>
<?php foreach ($competences as $c): ?>
                    <option value="<?= (int) $c['id_competence'] ?>" <?= (string) $c['id_competence'] === $old['id_competence'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                  </select>
                  <?= $err('id_competence') ?>
                </div>
                <div class="input-style">
                  <label for="date">Date de réalisation</label>
                  <input id="date" name="date_realisation" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($old['date_realisation']) ?>" />
                  <?= $err('date_realisation') ?>
                </div>
                <div class="input-style">
                  <label for="lien">Lien</label>
                  <input id="lien" name="lien" type="url" maxlength="255" placeholder="https://" value="<?= e($old['lien']) ?>" />
                  <?= $err('lien') ?>
                </div>
                <div class="input-style full">
                  <label for="description">Description</label>
                  <textarea id="description" name="description" maxlength="2000"><?= e($old['description']) ?></textarea>
                  <?= $err('description') ?>
                </div>
              </div>
              <div class="form-actions">
                <button type="submit" class="main-btn orange-btn">Enregistrer</button>
                <a href="index.php?page=admin-realisations" class="main-btn light-btn">Annuler</a>
              </div>
            </form>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
