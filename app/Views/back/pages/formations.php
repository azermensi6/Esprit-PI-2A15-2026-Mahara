<?php
/**
 * Vue : liste des formations (back office).
 * Reçoit : $formations (Formation[]), $categories (CategorieFormation[]), $categorie (filtre : CategorieFormation ou null),
 *          $niveaux, $modes, $flash, $csrfToken
 */
$badgesNiveau = ['debutant' => 'success-btn', 'intermediaire' => 'warning-btn', 'avance' => 'danger-btn'];
$idFiltre = $categorie !== null ? $categorie->getId() : 0;
$prix = fn(float $p) => $p == 0 ? 'Gratuite' : rtrim(rtrim(number_format($p, 2, '.', ''), '0'), '.') . ' TND';
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Formations</h2>
                <p>P5 · Formations · <?= count($formations) ?> formation(s)<?= $categorie !== null ? ' en « ' . e($categorie->getNom()) . ' »' : ' proposées aux étudiants' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Formations</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-categories-formation" class="main-btn btn-sm light-btn">Catégories</a>
                <a href="index.php?page=admin-formations" class="main-btn btn-sm primary-btn">Formations</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-formations">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une formation" style="width:260px;max-width:100%" />
                  <label for="filtre-categorie" style="position:absolute;left:-9999px">Filtrer par catégorie</label>
                  <select id="filtre-categorie" name="categorie" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $c): ?>
                      <option value="<?= $c->getId() ?>"<?= $idFiltre === $c->getId() ? ' selected' : '' ?>><?= e($c->getNom()) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ($idFiltre > 0): ?>
                    <a href="index.php?page=admin-formations" class="main-btn light-btn btn-sm">Effacer</a>
                  <?php endif; ?>
                </form>
                <a href="index.php?page=admin-formation-form" class="main-btn orange-btn"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Ajouter une formation</a>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Formation</th><th>Catégorie</th><th>Niveau</th><th>Durée</th><th>Mode</th><th>Prix</th><th>Début</th><th style="text-align:right">Actions</th></tr>
                  </thead>
                  <tbody>
                    <?php if ($formations === []): ?>
                      <tr><td colspan="9" class="text-muted"><?= $idFiltre > 0 ? 'Aucune formation dans cette catégorie.' : 'Aucune formation pour le moment.' ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($formations as $f): /** @var App\Models\Formation $f */ ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= $f->getId() ?></td>
                      <td class="min-width"><strong><?= e($f->getTitre()) ?></strong></td>
                      <td><a href="index.php?page=admin-formations&amp;categorie=<?= $f->getIdCategorieFormation() ?>" class="status-btn" title="Toutes les formations de cette catégorie"><?= e($f->getCategorie()) ?></a></td>
                      <td><span class="status-btn <?= $badgesNiveau[$f->getNiveau()] ?? '' ?>"><?= e($niveaux[$f->getNiveau()] ?? $f->getNiveau()) ?></span></td>
                      <td class="nowrap"><?= $f->getDureeHeures() ?> h</td>
                      <td><?= e($modes[$f->getMode()] ?? $f->getMode()) ?></td>
                      <td class="nowrap"><strong><?= e($prix($f->getPrix())) ?></strong></td>
                      <td class="nowrap"><?= e(dateFr($f->getDateDebut())) ?></td>
                      <td>
                        <div class="action">
                          <a href="index.php?page=admin-formation-form&amp;id=<?= $f->getId() ?>" class="main-btn light-btn btn-sm">Modifier</a>
                          <form method="post" action="index.php?page=admin-formations<?= $idFiltre > 0 ? '&amp;categorie=' . $idFiltre : '' ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="delete_id" value="<?= $f->getId() ?>">
                            <button type="submit" class="main-btn danger-btn-outline btn-sm" data-confirm="Supprimer cette formation ?">Supprimer</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </section>
      <!-- ========== section end ========== -->
