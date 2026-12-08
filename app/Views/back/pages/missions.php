<?php
/**
 * Vue : missions publiées par les clients (P2).
 * Reçoit : $missions, $statuts, $statut (filtre), $flash, $csrfToken
 */
$badges = ['ouverte' => '', 'en_cours' => 'warning-btn', 'terminee' => 'success-btn', 'annulee' => 'danger-btn'];
?>
      <!-- ========== section start ========== -->
      <section class="section">
        <div class="container-fluid">
          <div class="title-wrapper pt-30 mb-30">
            <div class="row">
              <div>
                <h2>Missions</h2>
                <p>P2 · Missions · <?= count($missions) ?> mission(s)<?= isset($statuts[$statut]) ? ' « ' . e($statuts[$statut]) . ' »' : '' ?></p>
              </div>
              <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php?page=dashboard">Tableau de bord</a></li><li class="breadcrumb-item active" aria-current="page">Missions</li></ol></nav>
            </div>
          </div>

<?php require __DIR__ . '/../partials/flash.php'; ?>

          <div class="tables-wrapper">
            <div class="card-style mb-30">
              <div class="left" style="margin-bottom:16px">
                <a href="index.php?page=admin-categories" class="main-btn btn-sm light-btn">Catégories</a>
                <a href="index.php?page=admin-missions" class="main-btn btn-sm primary-btn">Missions</a>
              </div>
              <div class="table-toolbar">
                <form class="left" action="index.php" method="get">
                  <input type="hidden" name="page" value="admin-missions">
                  <label for="recherche-table" style="position:absolute;left:-9999px">Rechercher</label>
                  <input id="recherche-table" type="search" class="form-control js-filtre-table" placeholder="Rechercher une mission ou un client" style="width:280px;max-width:100%" />
                  <label for="t-statut" style="position:absolute;left:-9999px">Statut</label>
                  <select id="t-statut" name="statut" class="form-control js-autosubmit" style="width:auto">
                    <option value="">Tous les statuts</option>
<?php foreach ($statuts as $k => $libelle): ?>
                    <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
                  </select>
                </form>
                <a href="index.php?page=admin-mission-form" class="main-btn orange-btn"><svg class="icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg> Ajouter une mission</a>
              </div>
              <div class="table-wrapper">
                <table class="table">
                  <thead>
                    <tr><th>#</th><th>Titre</th><th>Catégorie</th><th>Client</th><th>Budget</th><th>Ville</th><th>Candidatures</th><th>Statut</th><th style="text-align:right">Actions</th></tr>
                  </thead>
                  <tbody>
<?php if ($missions === []): ?>
                    <tr><td colspan="9" class="text-muted">Aucune mission.</td></tr>
<?php endif; ?>
<?php foreach ($missions as $m): ?>
                    <tr data-filtre>
                      <td class="text-muted"><?= (int) $m['id_mission'] ?></td>
                      <td class="min-width"><strong><?= e($m['titre']) ?></strong><br><small class="text-muted">Publiée le <?= dateFr($m['date_publication']) ?> · <?= (int) $m['delai_jours'] ?> j</small></td>
                      <td><?= e($m['categorie']) ?></td>
                      <td><?= e($m['client']) ?></td>
                      <td class="nowrap"><strong><?= e(0 + $m['budget']) ?> TND</strong></td>
                      <td><?= e($m['ville'] ?: 'À distance') ?></td>
                      <td><?= (int) $m['nb_candidatures'] ?></td>
                      <td><span class="status-btn <?= $badges[$m['statut']] ?? '' ?>"><?= e($statuts[$m['statut']] ?? $m['statut']) ?></span></td>
                      <td>
                        <div class="action">
                          <a href="index.php?page=admin-mission-form&amp;id=<?= (int) $m['id_mission'] ?>" class="main-btn light-btn btn-sm">Modifier</a>
                          <form method="post" action="index.php?page=admin-missions" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int) $m['id_mission'] ?>">
                            <button type="submit" class="main-btn danger-btn-outline btn-sm" data-confirm="Supprimer cette mission et ses candidatures ?">Supprimer</button>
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
