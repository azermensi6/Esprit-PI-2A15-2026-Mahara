<?php
/**
 * Vue : ajout / modification d'une mission par l'administrateur (P2).
 * Reçoit : $id, $old, $errors, $categories, $clients, $statuts, $csrfToken
 */
$modif  = $id > 0;
$titre  = ($modif ? 'Modifier' : 'Ajouter') . ' une mission';
$err    = fn(string $champ) => '<small class="field-error" data-erreur="' . $champ . '" style="color:#d62828">'
    . (isset($errors[$champ]) ? e($errors[$champ]) : '') . '</small>';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2><?= $titre ?></h2>
                <p>P2 · Missions</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item"><a href="index.php?page=admin-missions">Missions</a></li><li class="breadcrumb-item active" aria-current="page"><?= $titre ?></li></ol></nav>
            </div>
          </div>

          <div class="form-elements-wrapper">
            <form id="form-mission-admin" class="card-style mb-30" action="index.php?page=admin-mission-form<?= $modif ? '&amp;id=' . (int) $id : '' ?>" method="post" novalidate>
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <div class="form-grid">
                <div class="input-style full">
                  <label for="titre">Titre</label>
                  <input id="titre" name="titre" type="text" maxlength="120" placeholder="Ex. Créer la page Facebook d'une pâtisserie" value="<?= e($old['titre']) ?>" />
                  <?= $err('titre') ?>
                </div>
                <div class="input-style">
                  <label for="categorie">Catégorie</label>
                  <select id="categorie" name="id_categorie">
                    <option value="">Choisir…</option>
<?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id_categorie'] ?>" <?= (string) $c['id_categorie'] === $old['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
<?php endforeach; ?>
                  </select>
                  <?= $err('id_categorie') ?>
                </div>
                <div class="input-style">
                  <label for="client">Client</label>
                  <select id="client" name="id_client">
                    <option value="">Choisir…</option>
<?php foreach ($clients as $c): ?>
                    <option value="<?= (int) $c['id_utilisateur'] ?>" <?= (string) $c['id_utilisateur'] === $old['id_client'] ? 'selected' : '' ?>><?= e($c['nom']) ?> · <?= e($c['email']) ?></option>
<?php endforeach; ?>
                  </select>
                  <?= $err('id_client') ?>
                </div>
                <div class="input-style">
                  <label for="budget">Budget (TND)</label>
                  <input id="budget" name="budget" type="number" min="10" step="0.5" value="<?= e($old['budget']) ?>" />
                  <?= $err('budget') ?>
                </div>
                <div class="input-style">
                  <label for="delai">Délai (jours)</label>
                  <input id="delai" name="delai_jours" type="number" min="1" max="365" value="<?= e($old['delai_jours']) ?>" />
                  <?= $err('delai_jours') ?>
                </div>
                <div class="input-style">
                  <label for="ville">Ville <small>(vide = à distance)</small></label>
                  <input id="ville" name="ville" type="text" maxlength="60" value="<?= e($old['ville']) ?>" />
                  <?= $err('ville') ?>
                </div>
                <div class="input-style">
                  <label for="statut">Statut</label>
                  <select id="statut" name="statut">
<?php foreach ($statuts as $k => $libelle): ?>
                    <option value="<?= $k ?>" <?= $old['statut'] === $k ? 'selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                  <?= $err('statut') ?>
                </div>
                <div class="input-style full">
                  <label for="description">Description</label>
                  <textarea id="description" name="description"><?= e($old['description']) ?></textarea>
                  <?= $err('description') ?>
                </div>
              </div>
              <div class="form-actions">
                <button type="submit" class="main-btn orange-btn">Enregistrer</button>
                <a href="index.php?page=admin-missions" class="main-btn light-btn">Annuler</a>
              </div>
            </form>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
