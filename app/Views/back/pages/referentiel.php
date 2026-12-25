<?php
/**
 * Vue : liste d'un référentiel nom + description (P1 compétences, P2 catégories de mission).
 * Reçoit : $r (configuration, voir AdminController::REFERENTIELS), $lignes (id, nom, description, nb), $flash, $csrfToken
 */
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2><?= e($r['titre']) ?></h2>
                <p><?= e($r['module']) ?> · <?= count($lignes) ?> élément(s)</p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($r['titre']) ?></li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
<?php foreach ($r['onglets'] as $page => $libelle): ?>
                <a href="index.php?page=<?= $page ?>" class="main-btn btn-sm <?= $page === $r['liste'] ? 'primary-btn' : 'light-btn' ?>"><?= e($libelle) ?></a>
<?php endforeach; ?>
              </div>
              <div class="table-toolbar">
                <div class="left">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une <?= e($r['singulier']) ?>" style="width:260px;max-width:100%" />
                </div>
                <a href="index.php?page=<?= $r['form'] ?>" class="main-btn orange-btn"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Ajouter une <?= e($r['singulier']) ?></a>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th><?= e(ucfirst($r['singulier'])) ?></th><th>Description</th><th><?= e($r['enfants']) ?></th><th style="text-align:right">Actions</th></tr>
                  </thead>
                  <tbody>
<?php if ($lignes === []): ?>
                    <tr><td colspan="5" class="text-muted">Aucun élément pour le moment.</td></tr>
<?php endif; ?>
<?php foreach ($lignes as $l): ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= (int) $l['id'] ?></td>
                      <td class="min-width"><strong><?= e($l['nom']) ?></strong></td>
                      <td><?= e($l['description'] ?? '') ?></td>
                      <td>
<?php if ($l['nb'] > 0): ?>
                        <a href="index.php?page=<?= $r['page_enfants'] ?>&amp;<?= $r['filtre'] ?>=<?= (int) $l['id'] ?>" title="Voir les <?= e(mb_strtolower($r['enfants'])) ?> de « <?= e($l['nom']) ?> »"><strong><?= (int) $l['nb'] ?></strong> · voir</a>
<?php else: ?>
                        <span class="text-muted">0</span>
<?php endif; ?>
                      </td>
                      <td>
                        <div class="action">
                          <a href="index.php?page=<?= $r['form'] ?>&amp;id=<?= (int) $l['id'] ?>" class="main-btn light-btn btn-sm">Modifier</a>
                          <form method="post" action="index.php?page=<?= $r['liste'] ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int) $l['id'] ?>">
                            <button type="submit" class="main-btn danger-btn-outline btn-sm" data-confirm="Supprimer « <?= e($l['nom']) ?> » ?"<?= $l['nb'] > 0 ? ' disabled title="Encore utilisée"' : '' ?>>Supprimer</button>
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
